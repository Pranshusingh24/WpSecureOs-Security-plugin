<?php
/**
 * Automated smoke test runner and technical health verification engine.
 *
 * @package MaxSafe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Maxsafe_Smoke_Test_Runner {

	/**
	 * Retrieve cached smoke & health snapshot for passive view rendering.
	 *
	 * @param bool $force_refresh Bypass short-lived cache.
	 * @return array
	 */
	public static function get_latest_smoke_status( $force_refresh = false ) {
		if ( ! $force_refresh ) {
			$cached = get_transient( 'maxsafe_smoke_snapshot' );
			if ( false !== $cached && is_array( $cached ) ) {
				return $cached;
			}
		}
		return self::run_smoke_and_health_suite();
	}

	/**
	 * Run comprehensive smoke test and environmental health suite.
	 *
	 * @param array $urls Optional list of critical URLs to test.
	 * @return array
	 */
	public static function run_smoke_and_health_suite( $urls = array() ) {
		$settings = get_option( 'maxsafe_settings', array() );
		if ( empty( $settings ) ) {
			$settings = get_option( 'wpsecureos_settings', array() );
		}

		if ( empty( $urls ) ) {
			if ( ! empty( $settings['critical_urls'] ) && is_array( $settings['critical_urls'] ) ) {
				$urls = $settings['critical_urls'];
			} else {
				$urls = array(
					home_url( '/' ),
					wp_login_url(),
				);
			}
		}

		$smoke_summary = self::run_smoke_checks();
		$urls_tested   = array();
		$all_urls_pass = true;

		foreach ( $urls as $target_url ) {
			$target_url = trim( $target_url );
			if ( empty( $target_url ) ) {
				continue;
			}

			$check = self::check_url_availability( $target_url );
			$is_pass = ( 200 === $check['status_code'] );

			if ( ! $is_pass ) {
				$all_urls_pass = false;
			}

			$urls_tested[] = array(
				'url'              => $target_url,
				'http_status'      => $check['status_code'],
				'response_time_ms' => $check['time_ms'],
				'error'            => $check['error'],
				'passed'           => $is_pass,
			);
		}

		$overall_pass = $all_urls_pass
			&& ! empty( $smoke_summary['rest_api_functional'] )
			&& ! empty( $smoke_summary['no_php_fatals'] )
			&& ! empty( $smoke_summary['database_responsive'] );

		$result = array(
			'tested_at'     => current_time( 'mysql' ),
			'urls_tested'   => $urls_tested,
			'smoke_tests'   => $smoke_summary,
			'overall_pass'  => $overall_pass,
		);

		set_transient( 'maxsafe_smoke_snapshot', $result, 5 * MINUTE_IN_SECONDS );

		return $result;
	}

	/**
	 * Determine whether SSL verification should be relaxed for local loopback requests.
	 *
	 * @param string $url Target URL.
	 * @return bool
	 */
	private static function should_verify_ssl( $url ) {
		$target_host = wp_parse_url( $url, PHP_URL_HOST );
		$site_host   = wp_parse_url( home_url(), PHP_URL_HOST );

		if ( $target_host && $site_host && 0 === strcasecmp( $target_host, $site_host ) ) {
			return (bool) apply_filters( 'maxsafe_local_ssl_verify', false, $url );
		}

		return true;
	}

	/**
	 * Perform HTTP status check on a critical URL.
	 *
	 * @param string $url URL to test.
	 * @return array
	 */
	public static function check_url_availability( $url ) {
		if ( ! wp_http_validate_url( $url ) ) {
			return array(
				'status_code' => 400,
				'time_ms'     => 0,
				'error'       => __( 'Invalid URL provided for availability check.', 'maxsafe' ),
			);
		}

		$start = microtime( true );
		$resp  = wp_remote_get(
			$url,
			array(
				'timeout'     => 10,
				'sslverify'   => self::should_verify_ssl( $url ),
				'redirection' => 3,
				'user-agent'  => 'MaxSafe-HealthMonitor/' . MAXSAFE_VERSION . '; ' . home_url(),
			)
		);
		$time_ms = round( ( microtime( true ) - $start ) * 1000 );

		if ( is_wp_error( $resp ) ) {
			return array(
				'status_code' => 500,
				'time_ms'     => $time_ms,
				'error'       => $resp->get_error_message(),
			);
		}

		return array(
			'status_code' => wp_remote_retrieve_response_code( $resp ),
			'time_ms'     => $time_ms,
			'error'       => null,
		);
	}

	/**
	 * Technical smoke tests: REST API, PHP error log check, Database responsive check.
	 *
	 * @return array
	 */
	public static function run_smoke_checks() {
		// 1. Check REST API availability
		$rest_url  = rest_url( 'wp/v2/' );
		$start_t   = microtime( true );
		$rest_resp = wp_remote_get(
			$rest_url,
			array(
				'timeout'    => 5,
				'sslverify'  => self::should_verify_ssl( $rest_url ),
				'user-agent' => 'MaxSafe-HealthMonitor/' . MAXSAFE_VERSION,
			)
		);
		$rest_ms   = round( ( microtime( true ) - $start_t ) * 1000 );
		$rest_code = is_wp_error( $rest_resp ) ? 500 : wp_remote_retrieve_response_code( $rest_resp );

		// 2. PHP Error Log check
		$has_fatals     = false;
		$error_log_path = ini_get( 'error_log' );
		$log_status     = 'not_configured';

		if ( $error_log_path && 'syslog' !== $error_log_path && ( false !== strpos( $error_log_path, '/' ) || false !== strpos( $error_log_path, '\\' ) ) && file_exists( $error_log_path ) && is_readable( $error_log_path ) ) {
			$log_status    = 'readable';
			$log_size      = filesize( $error_log_path );
			$offset        = ( false !== $log_size && $log_size > 4096 ) ? ( $log_size - 4096 ) : 0;
			$recent_errors = file_get_contents( $error_log_path, false, null, $offset, 4096 );
			if ( false !== $recent_errors ) {
				if ( false !== stripos( $recent_errors, 'Fatal error' )
					|| false !== stripos( $recent_errors, 'Parse error' )
					|| false !== stripos( $recent_errors, 'Uncaught Error' ) ) {
					$has_fatals = true;
				}
			}
		}

		// 3. Database responsiveness
		global $wpdb;
		$db_start   = microtime( true );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$db_check   = $wpdb->get_var( 'SELECT 1' );
		$db_ms      = round( ( microtime( true ) - $db_start ) * 1000 );
		$db_healthy = ( '1' === (string) $db_check );

		// 4. Admin login page status
		$login_check = self::check_url_availability( wp_login_url() );

		return array(
			'rest_api_functional' => ( 200 === $rest_code ),
			'rest_api_code'       => $rest_code,
			'rest_api_ms'         => $rest_ms,
			'no_php_fatals'       => ! $has_fatals,
			'error_log_status'    => $log_status,
			'database_responsive' => $db_healthy,
			'database_ms'         => $db_ms,
			'admin_login_status'  => $login_check['status_code'],
			'admin_login_ms'      => $login_check['time_ms'],
		);
	}
}

// Backwards compatibility alias.
if ( ! class_exists( 'MaxSafe_Visual_Test_Adapter' ) ) {
	class_alias( 'MaxSafe_Smoke_Test_Runner', 'MaxSafe_Visual_Test_Adapter' );
}

