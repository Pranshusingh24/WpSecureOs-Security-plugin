<?php
/**
 * Settings and options manager.
 *
 * @package MaxSafe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Maxsafe_Settings {

	/**
	 * Register settings using WordPress Settings API.
	 */
	public static function register_settings() {
		register_setting(
			'maxsafe_settings_group',
			'maxsafe_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => array(),
			)
		);
	}

	/**
	 * Sanitize and validate all incoming settings.
	 *
	 * @param array $input Raw input array.
	 * @return array Clean array.
	 */
	public static function sanitize_settings( $input ) {
		$existing = get_option( 'maxsafe_settings', array() );
		if ( ! is_array( $existing ) ) {
			$existing = array();
		}

		$clean = array();

		// Backup Retention
		$retention = isset( $input['backup_retention_count'] ) ? (int) $input['backup_retention_count'] : 5;
		$clean['backup_retention_count'] = max( 1, min( 50, $retention ) );

		// Normalize legacy backup storage path if previously stored.
		if ( isset( $existing['backup_storage_path'] ) && 'wp-content/uploads/wpsecureos-backups' === $existing['backup_storage_path'] ) {
			$clean['backup_storage_path'] = 'maxsafe-backups';
		}

		// Critical URLs for Health & Smoke Tests
		if ( ! empty( $input['critical_urls'] ) ) {
			if ( is_array( $input['critical_urls'] ) ) {
				$clean['critical_urls'] = array_values( array_filter( array_map( 'esc_url_raw', $input['critical_urls'] ) ) );
			} else {
				$urls = explode( "\n", str_replace( "\r", '', $input['critical_urls'] ) );
				$clean['critical_urls'] = array_values( array_filter( array_map( 'esc_url_raw', array_map( 'trim', $urls ) ) ) );
			}
		} else {
			$clean['critical_urls'] = array( home_url( '/' ), wp_login_url() );
		}

		// Rate Limiting
		$clean['rate_limit_login_attempts']  = isset( $input['rate_limit_login_attempts'] ) ? max( 3, min( 50, (int) $input['rate_limit_login_attempts'] ) ) : 5;
		$clean['rate_limit_lockout_minutes'] = isset( $input['rate_limit_lockout_minutes'] ) ? max( 1, min( 1440, (int) $input['rate_limit_lockout_minutes'] ) ) : ( isset( $existing['rate_limit_lockout_minutes'] ) ? (int) $existing['rate_limit_lockout_minutes'] : 15 );

		// Alert Email
		$clean['alert_email'] = isset( $input['alert_email'] ) ? sanitize_email( $input['alert_email'] ) : ( isset( $existing['alert_email'] ) ? sanitize_email( $existing['alert_email'] ) : get_option( 'admin_email' ) );

		// Checkboxes
		$clean['enable_login_audit']     = ! empty( $input['enable_login_audit'] ) ? 1 : 0;
		$clean['enable_uploads_scanner'] = ! empty( $input['enable_uploads_scanner'] ) ? 1 : 0;

		// Audit Log
		MaxSafe_Event_Logger::log_event(
			'settings_updated',
			'low',
			'Settings',
			'Plugin settings successfully updated by administrator.',
			array( 'keys_updated' => array_keys( $clean ) )
		);

		return $clean;
	}
}
