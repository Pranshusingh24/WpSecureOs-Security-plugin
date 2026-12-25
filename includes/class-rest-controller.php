<?php
/**
 * REST API Controller for MaxSafe.
 *
 * @package MaxSafe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Maxsafe_Rest_Controller {

	const NAMESPACE = 'maxsafe/v1';

	/**
	 * Register all REST API routes.
	 */
	public static function register_routes() {
		$ns = self::NAMESPACE;

		// 1. GET /status
			register_rest_route(
				$ns,
				'/status',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_status' ),
					'permission_callback' => array( __CLASS__, 'check_view_permission' ),
				)
			);

			// 2. POST /scan
			register_rest_route(
				$ns,
				'/scan',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'run_scan' ),
					'permission_callback' => array( __CLASS__, 'check_scan_permission' ),
				)
			);

			// 3. GET /updates
			register_rest_route(
				$ns,
				'/updates',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_updates' ),
					'permission_callback' => array( __CLASS__, 'check_view_permission' ),
					'args'                => array(
						'force' => array(
							'type'              => 'boolean',
							'default'           => false,
							'sanitize_callback' => 'rest_sanitize_boolean',
						),
					),
				)
			);

			// 4. POST /update/orchestrate
			register_rest_route(
				$ns,
				'/update/orchestrate',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'orchestrate_update' ),
					'permission_callback' => array( __CLASS__, 'check_prepare_permission' ),
					'args'                => array(
						'component_type' => array(
							'type'              => 'string',
							'required'          => true,
							'enum'              => array( 'core', 'plugin', 'theme' ),
							'sanitize_callback' => 'sanitize_text_field',
						),
						'slug'           => array(
							'type'              => 'string',
							'required'          => true,
							'sanitize_callback' => 'sanitize_text_field',
						),
						'new_version'    => array(
							'type'              => 'string',
							'required'          => true,
							'sanitize_callback' => 'sanitize_text_field',
						),
					),
				)
			);

			// 5. POST /update/approve
			register_rest_route(
				$ns,
				'/update/approve',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'approve_update' ),
					'permission_callback' => array( __CLASS__, 'check_approve_permission' ),
					'args'                => array(
						'idempotency_key' => array(
							'type'              => 'string',
							'required'          => true,
							'sanitize_callback' => 'sanitize_text_field',
						),
					),
				)
			);

			// 6. POST /update/emergency-override
			register_rest_route(
				$ns,
				'/update/emergency-override',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'emergency_override' ),
					'permission_callback' => array( __CLASS__, 'check_approve_permission' ),
					'args'                => array(
						'idempotency_key' => array(
							'type'              => 'string',
							'required'          => true,
							'sanitize_callback' => 'sanitize_text_field',
						),
						'reason'          => array(
							'type'              => 'string',
							'required'          => true,
							'sanitize_callback' => 'sanitize_textarea_field',
						),
					),
				)
			);

			// 7. POST /backup/create
			register_rest_route(
				$ns,
				'/backup/create',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'create_backup' ),
					'permission_callback' => array( __CLASS__, 'check_prepare_permission' ),
					'args'                => array(
						'backup_type' => array(
							'type'              => 'string',
							'default'           => 'full',
							'enum'              => array( 'full', 'db_only', 'files_only' ),
							'sanitize_callback' => 'sanitize_text_field',
						),
					),
				)
			);

			// 8. GET /logs
			register_rest_route(
				$ns,
				'/logs',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_logs' ),
					'permission_callback' => array( __CLASS__, 'check_view_security_permission' ),
					'args'                => array(
						'page'     => array(
							'type'              => 'integer',
							'default'           => 1,
							'minimum'           => 1,
							'sanitize_callback' => 'absint',
						),
						'per_page' => array(
							'type'              => 'integer',
							'default'           => 20,
							'minimum'           => 1,
							'maximum'           => 100,
							'sanitize_callback' => 'absint',
						),
						'severity' => array(
							'type'              => 'string',
							'default'           => '',
							'enum'              => array( '', 'low', 'medium', 'high', 'critical' ),
							'sanitize_callback' => 'sanitize_text_field',
						),
						'search'   => array(
							'type'              => 'string',
							'default'           => '',
							'sanitize_callback' => 'sanitize_text_field',
						),
					),
				)
			);

			// 9. GET /license
			register_rest_route(
				$ns,
				'/license',
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( __CLASS__, 'get_license' ),
					'permission_callback' => array( __CLASS__, 'check_manage_settings_permission' ),
				)
			);

			// 10. POST /license/activate
			register_rest_route(
				$ns,
				'/license/activate',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'activate_license' ),
					'permission_callback' => array( __CLASS__, 'check_manage_settings_permission' ),
					'args'                => array(
						'license_key' => array(
							'type'              => 'string',
							'required'          => true,
							'sanitize_callback' => 'sanitize_text_field',
						),
					),
				)
			);

			// 11. POST /license/deactivate
			register_rest_route(
				$ns,
				'/license/deactivate',
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( __CLASS__, 'deactivate_license' ),
					'permission_callback' => array( __CLASS__, 'check_manage_settings_permission' ),
				)
			);
	}

	// Permission Callbacks
	public static function check_manage_settings_permission( $request ) {
		return current_user_can( MaxSafe_Capabilities::CAP_MANAGE_SETTINGS ) || current_user_can( 'manage_options' );
	}

	public static function check_view_permission( $request ) {
		return current_user_can( MaxSafe_Capabilities::CAP_VIEW_DASHBOARD ) || current_user_can( 'manage_options' );
	}

	public static function check_view_security_permission( $request ) {
		return current_user_can( MaxSafe_Capabilities::CAP_VIEW_SECURITY ) || current_user_can( 'manage_options' );
	}

	public static function check_scan_permission( $request ) {
		return current_user_can( MaxSafe_Capabilities::CAP_RUN_SCAN ) || current_user_can( 'manage_options' );
	}

	public static function check_prepare_permission( $request ) {
		return current_user_can( MaxSafe_Capabilities::CAP_PREPARE_UPDATE ) || current_user_can( 'manage_options' );
	}

	public static function check_approve_permission( $request ) {
		return current_user_can( MaxSafe_Capabilities::CAP_APPROVE_PRODUCTION ) || current_user_can( 'manage_options' );
	}

	// Route Callbacks
	public static function get_status( $request ) {
		$inventory     = MaxSafe_Inventory::get_inventory();
		$latest_backup = MaxSafe_Backup_Adapter::get_latest_verified_backup();
		if ( is_array( $latest_backup ) ) {
			unset( $latest_backup['file_path'] );
		}
		$php_info      = MaxSafe_Php_Advisor::analyze_current_runtime();

		return rest_ensure_response(
			array(
				'success'       => true,
				'inventory'     => $inventory,
				'latest_backup' => $latest_backup,
				'php_runtime'   => $php_info,
			)
		);
	}

	public static function run_scan( $request ) {
		$scan_results = MaxSafe_Security_Scanner::run_scan();
		$integrity    = MaxSafe_Integrity_Monitor::run_integrity_check();

		return rest_ensure_response(
			array(
				'success'   => true,
				'security'  => $scan_results,
				'integrity' => $integrity,
			)
		);
	}

	public static function get_updates( $request ) {
		$force   = rest_sanitize_boolean( $request->get_param( 'force' ) );
		$updates = MaxSafe_Update_Provider::get_updates_with_assessment( $force );

		return rest_ensure_response(
			array(
				'success' => true,
				'updates' => $updates,
			)
		);
	}

	public static function orchestrate_update( $request ) {
		$type    = sanitize_text_field( (string) $request->get_param( 'component_type' ) );
		$slug    = sanitize_text_field( (string) $request->get_param( 'slug' ) );
		$version = sanitize_text_field( (string) $request->get_param( 'new_version' ) );

		if ( empty( $type ) || empty( $slug ) || empty( $version ) ) {
			return new WP_Error( 'missing_params', __( 'component_type, slug, and new_version are required.', 'maxsafe' ), array( 'status' => 400 ) );
		}

		if ( ! in_array( $type, array( 'core', 'plugin', 'theme' ), true ) ) {
			return new WP_Error( 'invalid_type', __( 'Invalid component_type. Expected core, plugin, or theme.', 'maxsafe' ), array( 'status' => 400 ) );
		}

		$result = MaxSafe_Test_Runner::start_safe_update_pipeline( $type, $slug, $version );
		return rest_ensure_response( $result );
	}

	public static function approve_update( $request ) {
		$key = sanitize_text_field( (string) $request->get_param( 'idempotency_key' ) );
		if ( empty( $key ) ) {
			return new WP_Error( 'missing_key', __( 'idempotency_key is required.', 'maxsafe' ), array( 'status' => 400 ) );
		}

		$result = MaxSafe_Test_Runner::approve_and_deploy_production( $key );
		return rest_ensure_response( $result );
	}

	public static function emergency_override( $request ) {
		$key    = sanitize_text_field( (string) $request->get_param( 'idempotency_key' ) );
		$reason = sanitize_textarea_field( (string) $request->get_param( 'reason' ) );

		if ( empty( $key ) || empty( $reason ) ) {
			return new WP_Error( 'missing_fields', __( 'idempotency_key and documented reason are required.', 'maxsafe' ), array( 'status' => 400 ) );
		}

		$result = MaxSafe_Test_Runner::execute_emergency_override( $key, $reason );
		return rest_ensure_response( $result );
	}

	public static function create_backup( $request ) {
		$type = sanitize_text_field( (string) $request->get_param( 'backup_type' ) );
		if ( empty( $type ) ) {
			$type = 'full';
		}

		if ( ! in_array( $type, array( 'full', 'db_only', 'files_only' ), true ) ) {
			return new WP_Error( 'invalid_backup_type', __( 'Invalid backup_type specified.', 'maxsafe' ), array( 'status' => 400 ) );
		}

		$result = MaxSafe_Backup_Adapter::create_backup( $type );
		return rest_ensure_response( $result );
	}

	public static function get_logs( $request ) {
		$page     = (int) $request->get_param( 'page' );
		$per_page = (int) $request->get_param( 'per_page' );
		$severity = sanitize_text_field( (string) $request->get_param( 'severity' ) );
		$search   = sanitize_text_field( (string) $request->get_param( 'search' ) );

		if ( $page < 1 ) {
			$page = 1;
		}
		if ( $per_page < 1 || $per_page > 100 ) {
			$per_page = 20;
		}
		if ( ! in_array( $severity, array( '', 'low', 'medium', 'high', 'critical' ), true ) ) {
			$severity = '';
		}

		$logs = MaxSafe_Event_Logger::get_events( $page, $per_page, $severity, $search );
		return rest_ensure_response( $logs );
	}

	public static function get_license( $request ) {
		// Return only non-sensitive license status fields; never expose license_key or activation_token on dashboard view.
		$license = MaxSafe_License_Manager::get_public_license_status();
		return rest_ensure_response(
			array(
				'success' => true,
				'license' => $license,
			)
		);
	}

	public static function activate_license( $request ) {
		$key = sanitize_text_field( (string) $request->get_param( 'license_key' ) );
		if ( empty( $key ) ) {
			return new WP_Error( 'missing_license_key', __( 'license_key is required.', 'maxsafe' ), array( 'status' => 400 ) );
		}

		$result = MaxSafe_License_Manager::activate( $key );
		$status = ! empty( $result['success'] ) ? 200 : 400;
		return new WP_REST_Response( $result, $status );
	}

	public static function deactivate_license( $request ) {
		$result = MaxSafe_License_Manager::deactivate();
		$status = ! empty( $result['success'] ) ? 200 : 400;
		return new WP_REST_Response( $result, $status );
	}
}
