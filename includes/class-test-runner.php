<?php
/**
 * Safe Update Pipeline & Orchestration Finite State Machine (FSM).
 *
 * @package MaxSafe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Maxsafe_Test_Runner {

	// Pipeline States
	const STATE_IDLE              = 'idle';
	const STATE_QUEUED            = 'queued';
	const STATE_PREFLIGHT         = 'preflight';
	const STATE_BACKUP            = 'backup';
	const STATE_HEALTH_CHECK      = 'health_check';
	const STATE_APPROVAL_REQUIRED = 'approval_required';
	const STATE_PRODUCTION_DEPLOY = 'production_deploy';
	const STATE_POST_VERIFY       = 'post_verify';
	const STATE_COMPLETED         = 'completed';
	const STATE_FAILED            = 'failed';
	const STATE_RECOVERY_REQUIRED = 'recovery_required';

	/**
	 * Start a new safe update orchestration pipeline.
	 *
	 * @param string $component_type 'core', 'plugin', 'theme'
	 * @param string $slug           Component slug
	 * @param string $new_version    Target version to update
	 * @return array Pipeline execution record
	 */
	public static function start_safe_update_pipeline( $component_type, $slug, $new_version ) {
		// Verify authorization
		if ( ! current_user_can( MaxSafe_Capabilities::CAP_PREPARE_UPDATE ) && ! current_user_can( 'manage_options' ) ) {
			return array(
				'success' => false,
				'message' => __( 'Insufficient permissions to initiate safe update pipeline.', 'maxsafe' ),
			);
		}

		$idempotency_key = md5( $component_type . ':' . $slug . ':' . $new_version . ':' . gmdate( 'Ymd' ) );

		global $wpdb;

		// Step 1: Preflight Environmental Checks
		$preflight = self::run_preflight_checks( $component_type, $slug, $new_version );
		if ( ! $preflight['passed'] ) {
			return array(
				'success' => false,
				'state'   => self::STATE_FAILED,
				'message' => $preflight['error'],
			);
		}

		// Step 2: Backup Creation & Archive Verification Gate
		$backup_result = MaxSafe_Backup_Adapter::create_backup( 'full' );
		if ( ! $backup_result['success'] || empty( $backup_result['verified'] ) ) {
			return array(
				'success' => false,
				'state'   => self::STATE_FAILED,
				'message' => __( 'Pipeline aborted: Pre-update verified backup creation failed.', 'maxsafe' ),
			);
		}

		// Step 3: Run Pre-Update Smoke & Site Health Test Suite
		$test_results = MaxSafe_Smoke_Test_Runner::run_smoke_and_health_suite();

		// Step 4: Determine Next State
		$next_state = ( ! empty( $test_results['overall_pass'] ) ) ? self::STATE_APPROVAL_REQUIRED : self::STATE_FAILED;

		$job_payload = array(
			'component_type' => $component_type,
			'slug'           => $slug,
			'target_version' => $new_version,
			'preflight'      => $preflight,
			'backup'         => $backup_result,
			'test_results'   => $test_results,
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->replace(
			$wpdb->prefix . 'maxsafe_jobs',
			array(
				'job_type'        => 'safe_update_pipeline',
				'status'          => $next_state,
				'idempotency_key' => $idempotency_key,
				'current_step'    => $next_state,
				'payload_json'    => wp_json_encode( $job_payload ),
				'result_json'     => wp_json_encode( $test_results ),
				'created_at'      => current_time( 'mysql' ),
				'updated_at'      => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);

		MaxSafe_Event_Logger::log_event(
			'pipeline_state_changed',
			( self::STATE_APPROVAL_REQUIRED === $next_state ) ? 'low' : 'high',
			'Update Orchestrator',
			sprintf(
				'Pipeline reached state: %s for %s (%s). Pre-update health checks: %s.',
				$next_state,
				$slug,
				$new_version,
				! empty( $test_results['overall_pass'] ) ? 'PASSED' : 'FAILED'
			),
			$job_payload
		);

		return array(
			'success'         => true,
			'job_id'          => $wpdb->insert_id,
			'idempotency_key' => $idempotency_key,
			'state'           => $next_state,
			'test_results'    => $test_results,
			'backup'          => $backup_result,
			'can_approve'     => ( self::STATE_APPROVAL_REQUIRED === $next_state ),
			'message'         => ( self::STATE_APPROVAL_REQUIRED === $next_state )
				? __( 'Pre-update health checks and backup verified. Ready for administrator approval.', 'maxsafe' )
				: __( 'Pre-update site health checks or availability tests failed. Production update blocked.', 'maxsafe' ),
		);
	}

	/**
	 * Preflight environmental check prior to update orchestration.
	 *
	 * @param string $type        Component type.
	 * @param string $slug        Component slug.
	 * @param string $new_version Target version.
	 * @return array
	 */
	public static function run_preflight_checks( $type, $slug, $new_version ) {
		// Check disk space (disk_free_space returns false when restricted by hosting).
		$disk_free = function_exists( 'disk_free_space' ) ? @disk_free_space( ABSPATH ) : false;
		if ( false !== $disk_free && null !== $disk_free && $disk_free < 50 * 1024 * 1024 ) { // 50MB minimum
			return array(
				'passed' => false,
				'error'  => __( 'Preflight failed: Low server disk space (< 50MB available).', 'maxsafe' ),
			);
		}

		// Check memory limit
		$memory = ini_get( 'memory_limit' );

		return array(
			'passed'           => true,
			'disk_space_bytes' => ( false !== $disk_free ) ? $disk_free : null,
			'memory'           => $memory,
		);
	}

	/**
	 * Administrator approval for production deployment.
	 *
	 * @param string $idempotency_key Job token.
	 * @param bool   $allow_override  Whether emergency override allows deploying a failed pre-check job.
	 * @return array
	 */
	public static function approve_and_deploy_production( $idempotency_key, $allow_override = false ) {
		if ( ! current_user_can( MaxSafe_Capabilities::CAP_APPROVE_PRODUCTION ) && ! current_user_can( 'manage_options' ) ) {
			return array(
				'success' => false,
				'message' => __( 'Unauthorized: You lack maxsafe_approve_production capability.', 'maxsafe' ),
			);
		}

		global $wpdb;
		$table_jobs = $wpdb->prefix . 'maxsafe_jobs';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$job = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM %i WHERE idempotency_key = %s', $table_jobs, $idempotency_key ),
			ARRAY_A
		);

		if ( ! $job ) {
			return array(
				'success' => false,
				'message' => __( 'Update job not found.', 'maxsafe' ),
			);
		}

		$allowed_states = $allow_override
			? array( self::STATE_APPROVAL_REQUIRED, self::STATE_FAILED )
			: array( self::STATE_APPROVAL_REQUIRED );

		if ( ! in_array( $job['status'], $allowed_states, true ) ) {
			return array(
				'success' => false,
				/* translators: %s: Pipeline job state */
				'message' => sprintf( __( 'Cannot deploy job in current state: %s. Pre-update checks and backup must pass first.', 'maxsafe' ), $job['status'] ),
			);
		}

		// Execute production rollout using WordPress official update upgrader
		$payload = json_decode( $job['payload_json'], true );
		if ( ! is_array( $payload ) || empty( $payload['component_type'] ) || empty( $payload['slug'] ) ) {
			return array(
				'success' => false,
				'message' => __( 'Update job payload is invalid or corrupted.', 'maxsafe' ),
			);
		}
		$deploy_status = self::execute_wordpress_update( $payload['component_type'], $payload['slug'] );

		// Run post-deploy verification
		$post_verify = MaxSafe_Smoke_Test_Runner::run_smoke_checks();

		$final_state = ( ! empty( $deploy_status['success'] ) && ! empty( $post_verify['rest_api_functional'] ) && ! empty( $post_verify['no_php_fatals'] ) )
			? self::STATE_COMPLETED
			: self::STATE_RECOVERY_REQUIRED;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$wpdb->prefix . 'maxsafe_jobs',
			array(
				'status'       => $final_state,
				'current_step' => $final_state,
				'result_json'  => wp_json_encode(
					array(
						'deploy_status' => $deploy_status,
						'post_verify'   => $post_verify,
					)
				),
				'updated_at'   => current_time( 'mysql' ),
			),
			array( 'idempotency_key' => $idempotency_key ),
			array( '%s', '%s', '%s', '%s' ),
			array( '%s' )
		);

		MaxSafe_Event_Logger::log_event(
			'production_update_deployed',
			( self::STATE_COMPLETED === $final_state ) ? 'low' : 'critical',
			'Update Orchestrator',
			sprintf( 'Production update for %s deployed. Post-deploy status: %s.', $payload['slug'], $final_state ),
			array(
				'deploy_status' => $deploy_status,
				'post_verify'   => $post_verify,
			)
		);

		return array(
			'success'     => ( self::STATE_COMPLETED === $final_state ),
			'state'       => $final_state,
			'message'     => ( self::STATE_COMPLETED === $final_state )
				? __( 'Production update successfully deployed and verified live via WordPress Core Upgrader.', 'maxsafe' )
				: __( 'Post-deployment verification detected issues! Consult Recovery Runbook immediately.', 'maxsafe' ),
			'post_verify' => $post_verify,
			'deploy'      => $deploy_status,
		);
	}

	/**
	 * Emergency override deployment for zero-day critical patches.
	 *
	 * @param string $idempotency_key Job token.
	 * @param string $reason          Operational rationale.
	 * @return array
	 */
	public static function execute_emergency_override( $idempotency_key, $reason ) {
		if ( ! current_user_can( MaxSafe_Capabilities::CAP_APPROVE_PRODUCTION ) && ! current_user_can( 'manage_options' ) ) {
			return array(
				'success' => false,
				'message' => __( 'Unauthorized: Emergency override requires maxsafe_approve_production capability.', 'maxsafe' ),
			);
		}

		if ( empty( trim( $reason ) ) ) {
			return array(
				'success' => false,
				'message' => __( 'A documented operational rationale is mandatory for emergency overrides.', 'maxsafe' ),
			);
		}

		MaxSafe_Event_Logger::log_event(
			'emergency_override_executed',
			'critical',
			'Update Orchestrator',
			sprintf( 'EMERGENCY OVERRIDE BY USER #%d: %s', get_current_user_id(), sanitize_text_field( $reason ) ),
			array(
				'reason'  => $reason,
				'job_key' => $idempotency_key,
			)
		);

		return self::approve_and_deploy_production( $idempotency_key, true );
	}

	/**
	 * Perform actual component upgrade using standard WordPress Upgrader API.
	 *
	 * @param string $type Component type ('plugin', 'theme', 'core').
	 * @param string $slug Component identifier.
	 * @return array
	 */
	private static function execute_wordpress_update( $type, $slug ) {
		// Conditionally include Core Upgrader API only when running outside wp-admin upgrader context (e.g. REST/AJAX).
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( ! class_exists( 'WP_Upgrader' ) ) {
			require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		}

		$skin = new Automatic_Upgrader_Skin();

		// Buffer any stray output from third-party upgrader hooks so JSON responses stay valid.
		$ob_level = ob_get_level();
		ob_start();
		$result = false;

		try {
			switch ( $type ) {
				case 'plugin':
					if ( ! function_exists( 'get_plugins' ) ) {
						require_once ABSPATH . 'wp-admin/includes/plugin.php';
					}
					$plugin_target = $slug;
					$all_plugins   = get_plugins();
					if ( ! isset( $all_plugins[ $plugin_target ] ) ) {
						foreach ( array_keys( $all_plugins ) as $plugin_file ) {
							if ( dirname( $plugin_file ) === $slug || sanitize_title( $all_plugins[ $plugin_file ]['Name'] ) === $slug ) {
								$plugin_target = $plugin_file;
								break;
							}
						}
					}
					$upgrader = new Plugin_Upgrader( $skin );
					$result   = $upgrader->upgrade( $plugin_target );
					break;

				case 'theme':
					$upgrader = new Theme_Upgrader( $skin );
					$result   = $upgrader->upgrade( $slug );
					break;

				case 'core':
					if ( ! function_exists( 'get_core_updates' ) ) {
						require_once ABSPATH . 'wp-admin/includes/update.php';
					}
					global $wp_version;
					$updates = get_core_updates();
					$offer   = false;
					if ( is_array( $updates ) ) {
						foreach ( $updates as $candidate ) {
							if ( isset( $candidate->response, $candidate->current )
								&& 'upgrade' === $candidate->response
								&& version_compare( $candidate->current, $wp_version, '>' ) ) {
								$offer = $candidate;
								break;
							}
						}
					}

					if ( ! $offer ) {
						return array(
							'success' => false,
							'message' => __( 'No WordPress core update offer available.', 'maxsafe' ),
						);
					}

					$upgrader = new Core_Upgrader( $skin );
					$result   = $upgrader->upgrade( $offer );
					break;

				default:
					return array(
						'success' => false,
						'message' => sprintf(
							/* translators: %s: Component type */
							__( 'Unsupported component type for upgrade: %s', 'maxsafe' ),
							esc_html( $type )
						),
					);
			}
		} finally {
			while ( ob_get_level() > $ob_level ) {
				ob_end_clean();
			}
		}

		// Check for upgrader skin errors.
		$skin_errors = $skin->get_errors();
		if ( is_wp_error( $skin_errors ) && $skin_errors->has_errors() ) {
			return array(
				'success' => false,
				'message' => $skin_errors->get_error_message(),
			);
		}

		// Check return value of upgrader.
		if ( is_wp_error( $result ) ) {
			return array(
				'success' => false,
				'message' => $result->get_error_message(),
			);
		}

		if ( false === $result ) {
			return array(
				'success' => false,
				'message' => sprintf(
					/* translators: %s: Component slug */
					__( 'WordPress upgrader could not complete update for %s. Verify server filesystem write permissions.', 'maxsafe' ),
					esc_html( $slug )
				),
			);
		}

		return array(
			'success' => true,
			'message' => sprintf(
				/* translators: %s: Component slug */
				__( 'Component %s successfully updated via WordPress core upgrader.', 'maxsafe' ),
				esc_html( $slug )
			),
			'result'  => $result,
		);
	}
}
