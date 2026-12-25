<?php
/**
 * Core File Integrity Monitor and Suspicious Executable Scanner.
 *
 * @package MaxSafe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Maxsafe_Integrity_Monitor {

	/**
	 * Retrieve cached integrity snapshot for passive views, running a check only when cache is empty.
	 *
	 * @return array
	 */
	public static function get_latest_integrity_status() {
		$cached = get_transient( 'maxsafe_integrity_snapshot' );
		if ( false !== $cached && is_array( $cached ) ) {
			return $cached;
		}
		return self::run_integrity_check();
	}

	/**
	 * Run complete integrity verification.
	 *
	 * @return array
	 */
	public static function run_integrity_check() {
		$settings = get_option( 'maxsafe_settings', array() );
		if ( empty( $settings ) ) {
			$settings = get_option( 'wpsecureos_settings', array() );
		}
		$scan_uploads = ! isset( $settings['enable_uploads_scanner'] ) || ! empty( $settings['enable_uploads_scanner'] );

		$core_check   = self::verify_wordpress_core_checksums();
		$upload_check = $scan_uploads ? self::scan_uploads_for_executables() : array( 'suspicious_files' => array() );

		$summary = array(
			'checked_at'        => current_time( 'mysql' ),
			'core_status'       => $core_check['status'],
			'core_modified'     => $core_check['modified'],
			'core_missing'      => $core_check['missing'],
			'core_total_files'  => $core_check['total_checked'],
			'suspicious_uploads'=> $upload_check['suspicious_files'],
			'is_clean'          => ( 'clean' === $core_check['status'] && empty( $upload_check['suspicious_files'] ) ),
		);

		// Refresh custom integrity table so results always reflect the latest scan without duplicates.
		global $wpdb;
		$table_integrity = $wpdb->prefix . 'maxsafe_integrity';
		$checked_at      = current_time( 'mysql' );
		$wp_ver          = get_bloginfo( 'version' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i', $table_integrity ) );

		foreach ( $core_check['modified'] as $m_file ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->insert(
				$table_integrity,
				array(
					'file_path_relative' => sanitize_text_field( $m_file ),
					'hash_algorithm'     => 'md5',
					'hash_value'         => 'MODIFIED',
					'baseline_version'   => $wp_ver,
					'status'             => 'modified',
					'checked_at'         => $checked_at,
				),
				array( '%s', '%s', '%s', '%s', '%s', '%s' )
			);
		}

		foreach ( $core_check['missing'] as $missing_file ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->insert(
				$table_integrity,
				array(
					'file_path_relative' => sanitize_text_field( $missing_file ),
					'hash_algorithm'     => 'md5',
					'hash_value'         => 'MISSING',
					'baseline_version'   => $wp_ver,
					'status'             => 'missing',
					'checked_at'         => $checked_at,
				),
				array( '%s', '%s', '%s', '%s', '%s', '%s' )
			);
		}

		if ( ! $summary['is_clean'] ) {
			MaxSafe_Event_Logger::log_event(
				'integrity_violation_detected',
				'high',
				'Integrity Monitor',
				sprintf(
					'Integrity check: %d modified core files, %d missing core files, %d suspicious files in uploads.',
					count( $core_check['modified'] ),
					count( $core_check['missing'] ),
					count( $upload_check['suspicious_files'] )
				),
				$summary
			);
		}

		set_transient( 'maxsafe_integrity_snapshot', $summary, 15 * MINUTE_IN_SECONDS );

		return $summary;
	}

	/**
	 * Fetch official WordPress core checksums from api.wordpress.org and verify local files.
	 *
	 * @return array
	 */
	public static function verify_wordpress_core_checksums() {
		global $wp_version, $wp_local_package;

		$locale   = ! empty( $wp_local_package ) ? $wp_local_package : get_locale();
		$api_url  = sprintf( 'https://api.wordpress.org/core/checksums/1.0/?version=%s&locale=%s', rawurlencode( $wp_version ), rawurlencode( $locale ) );

		$checksums = get_transient( 'maxsafe_core_checksums' );
		if ( false === $checksums || ! is_array( $checksums ) ) {
			$checksums = get_transient( 'wpsecureos_core_checksums' );
		}
		if ( false === $checksums || ! is_array( $checksums ) ) {
			$response = wp_remote_get(
				$api_url,
				array(
					'timeout'    => 15,
					'user-agent' => 'MaxSafe/' . ( defined( 'MAXSAFE_VERSION' ) ? MAXSAFE_VERSION : '1.1.0' ) . '; ' . home_url( '/' ),
				)
			);

			if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
				return array(
					'status'        => 'unknown',
					'message'       => __( 'Could not reach official api.wordpress.org checksums service.', 'maxsafe' ),
					'modified'      => array(),
					'missing'       => array(),
					'total_checked' => 0,
				);
			}

			$body = json_decode( wp_remote_retrieve_body( $response ), true );
			if ( empty( $body['checksums'] ) || ! is_array( $body['checksums'] ) ) {
				return array(
					'status'        => 'unknown',
					'message'       => __( 'Invalid checksums payload received from official API.', 'maxsafe' ),
					'modified'      => array(),
					'missing'       => array(),
					'total_checked' => 0,
				);
			}

			$checksums = $body['checksums'];
			set_transient( 'maxsafe_core_checksums', $checksums, DAY_IN_SECONDS );
		}

		$modified = array();
		$missing  = array();
		$checked  = 0;

		$base_dir = trailingslashit( wp_normalize_path( ABSPATH ) );

		foreach ( $checksums as $file => $expected_md5 ) {
			// Skip wp-content files as themes/plugins/languages vary per installation.
			if ( 0 === strpos( $file, 'wp-content/' ) ) {
				continue;
			}

			$checked++;
			$local_path = $base_dir . ltrim( $file, '/' );

			if ( ! file_exists( $local_path ) ) {
				$missing[] = $file;
				continue;
			}

			// Compute md5
			$actual_md5 = md5_file( $local_path );
			if ( $actual_md5 !== $expected_md5 ) {
				$modified[] = $file;
			}
		}

		$status = ( empty( $modified ) && empty( $missing ) ) ? 'clean' : 'warning';

		return array(
			'status'        => $status,
			'modified'      => $modified,
			'missing'       => $missing,
			'total_checked' => $checked,
		);
	}

	/**
	 * Scan uploads directory for unexpected PHP or executable files.
	 * NOTE: Files are flagged as signals ONLY. No automatic file deletion is performed.
	 *
	 * @return array
	 */
	public static function scan_uploads_for_executables() {
		$upload_dir = wp_upload_dir();
		if ( ! empty( $upload_dir['error'] ) || empty( $upload_dir['basedir'] ) ) {
			return array( 'suspicious_files' => array() );
		}

		$base_dir   = $upload_dir['basedir'];
		$suspicious = array();
		if ( ! is_dir( $base_dir ) ) {
			return array( 'suspicious_files' => array() );
		}

		$extensions = array( 'php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'phps', 'cgi', 'pl', 'py', 'sh' );
		$files      = self::scan_dir_recursive( $base_dir, $extensions, 200 ); // scan budget: 200 matches

		$real_abspath   = realpath( ABSPATH );
		$norm_abspath   = trailingslashit( wp_normalize_path( $real_abspath ? $real_abspath : ABSPATH ) );
		$real_basedir   = realpath( $base_dir );
		$upload_basedir = trailingslashit( wp_normalize_path( $real_basedir ? $real_basedir : $base_dir ) );
		$upload_baseurl = ! empty( $upload_dir['baseurl'] ) ? $upload_dir['baseurl'] : '';

		// Derive uploads label from actual configured baseurl path when uploads resides outside ABSPATH.
		$uploads_url_path = $upload_baseurl ? wp_parse_url( $upload_baseurl, PHP_URL_PATH ) : '';
		$uploads_label    = $uploads_url_path ? trim( $uploads_url_path, '/' ) : '';
		if ( '' === $uploads_label ) {
			$uploads_label = basename( untrailingslashit( $upload_basedir ) );
		}

		foreach ( $files as $f ) {
			$real_f = realpath( $f );
			$norm_f = wp_normalize_path( $real_f ? $real_f : $f );

			// Prevent path traversal outside the configured uploads directory.
			if ( 0 !== strpos( $norm_f, $upload_basedir ) ) {
				continue;
			}

			$uploads_relative = ltrim( substr( $norm_f, strlen( $upload_basedir ) ), '/' );
			if ( 0 === strpos( $norm_f, $norm_abspath ) ) {
				$relative = ltrim( substr( $norm_f, strlen( $norm_abspath ) ), '/' );
			} else {
				$relative = trailingslashit( $uploads_label ) . $uploads_relative;
			}

			$suspicious[] = array(
				'path'        => $relative,
				'size'        => filesize( $f ),
				'modified_at' => gmdate( 'Y-m-d H:i:s', filemtime( $f ) ),
				'reason'      => __( 'Executable script located in public uploads directory.', 'maxsafe' ),
			);
		}

		return array( 'suspicious_files' => $suspicious );
	}

	/**
	 * Safe recursive directory traversal with scan budget to prevent memory exhaustion.
	 */
	private static function scan_dir_recursive( $dir, $target_exts, $limit = 200, &$results = array() ) {
		if ( count( $results ) >= $limit || ! is_dir( $dir ) || ! is_readable( $dir ) ) {
			return $results;
		}

		$items = scandir( $dir );
		if ( false === $items ) {
			return $results;
		}

		foreach ( $items as $item ) {
			if ( '.' === $item || '..' === $item ) {
				continue;
			}

			$full_path = $dir . DIRECTORY_SEPARATOR . $item;
			if ( is_link( $full_path ) ) {
				continue; // Prevent symlink escape
			}

			if ( is_dir( $full_path ) ) {
				self::scan_dir_recursive( $full_path, $target_exts, $limit, $results );
			} elseif ( is_file( $full_path ) ) {
				$ext = strtolower( pathinfo( $full_path, PATHINFO_EXTENSION ) );
				if ( in_array( $ext, $target_exts, true ) ) {
					$results[] = $full_path;
					if ( count( $results ) >= $limit ) {
						break;
					}
				}
			}
		}

		return $results;
	}
}
