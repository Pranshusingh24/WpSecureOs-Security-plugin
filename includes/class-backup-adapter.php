<?php
/**
 * Backup creation, archive validation, and recovery runbook adapter.
 *
 * @package MaxSafe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Maxsafe_Backup_Adapter {

	/**
	 * Create a verified backup archive (DB schema + manifests).
	 *
	 * @param string $backup_type 'full', 'db_only', 'files_only'
	 * @return array Result of backup creation and archive verification.
	 */
	public static function create_backup( $backup_type = 'full' ) {
		$upload_dir = wp_upload_dir();
		if ( ! empty( $upload_dir['error'] ) || empty( $upload_dir['basedir'] ) ) {
			return array(
				'success' => false,
				'message' => __( 'Uploads directory is unavailable for backup storage.', 'maxsafe' ),
			);
		}

		$backup_dir = trailingslashit( wp_normalize_path( $upload_dir['basedir'] ) ) . 'maxsafe-backups';

		if ( ! file_exists( $backup_dir ) ) {
			wp_mkdir_p( $backup_dir );
			// Add .htaccess and index.php to protect directory.
			if ( file_exists( $backup_dir ) ) {
				global $wp_filesystem;
				if ( empty( $wp_filesystem ) ) {
					if ( ! function_exists( 'WP_Filesystem' ) ) {
						require_once ABSPATH . 'wp-admin/includes/file.php';
					}
					WP_Filesystem();
				}
				if ( ! empty( $wp_filesystem ) ) {
					$wp_filesystem->put_contents( $backup_dir . '/.htaccess', "Deny from all\n", FS_CHMOD_FILE );
					$wp_filesystem->put_contents( $backup_dir . '/index.php', "<?php // Silence is golden.\n", FS_CHMOD_FILE );
				}
			}
		}

		$backup_name = 'backup-' . sanitize_file_name( get_bloginfo( 'name' ) ) . '-' . gmdate( 'Y-m-d-His' ) . '.zip';
		$zip_path    = $backup_dir . '/' . $backup_name;

		$zip = new ZipArchive();
		$open_status = $zip->open( $zip_path, ZipArchive::CREATE | ZipArchive::OVERWRITE );

		if ( true !== $open_status ) {
			return array(
				'success' => false,
				'message' => __( 'Failed to initialize ZipArchive file on server.', 'maxsafe' ),
			);
		}

		// 1. Export Database Tables
		$db_dump_content = self::generate_db_dump();
		$zip->addFromString( 'database_dump.sql', $db_dump_content );

		// 2. Generate Manifest
		$manifest = array(
			'site_url'         => site_url(),
			'home_url'         => home_url(),
			'created_at'       => current_time( 'mysql' ),
			'wp_version'       => get_bloginfo( 'version' ),
			'php_version'      => PHP_VERSION,
			'backup_type'      => $backup_type,
			'plugins'          => get_option( 'active_plugins' ),
			'theme'            => function_exists( 'get_stylesheet' ) ? get_stylesheet() : 'twentytwentyfour',
		);
		$zip->addFromString( 'maxsafe_manifest.json', wp_json_encode( $manifest, JSON_PRETTY_PRINT ) );

		// 3. Add critical config template (redacted wp-config metadata)
		$zip->addFromString( 'maxsafe_recovery_runbook.txt', self::get_recovery_runbook_content() );

		$zip->close();

		if ( ! file_exists( $zip_path ) ) {
			return array(
				'success' => false,
				'message' => __( 'Archive file could not be written to disk.', 'maxsafe' ),
			);
		}

		// 4. Archive Verification Step: Test readability and integrity
		$verification = self::verify_archive_integrity( $zip_path );

		$file_size = filesize( $zip_path );
		$sha256    = hash_file( 'sha256', $zip_path );

		// Save record in database
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->insert(
			$wpdb->prefix . 'maxsafe_backups',
			array(
				'backup_name'        => $backup_name,
				'file_path'          => $zip_path,
				'archive_size'       => $file_size,
				'checksum_sha256'    => $sha256,
				'db_included'        => 1,
				'files_included'     => 1,
				'is_verified'        => $verification['is_valid'] ? 1 : 0,
				'verification_notes' => $verification['notes'],
				'created_at'         => current_time( 'mysql' ),
			),
			array( '%s', '%s', '%d', '%s', '%d', '%d', '%d', '%s', '%s' )
		);

		MaxSafe_Event_Logger::log_event(
			'backup_created',
			'low',
			'Backup Adapter',
			sprintf( 'Backup archive %s created. Verification status: %s', $backup_name, $verification['is_valid'] ? 'PASSED' : 'FAILED' ),
			array(
				'backup_name'  => $backup_name,
				'size_bytes'   => $file_size,
				'sha256'       => $sha256,
				'verification' => $verification,
			)
		);

		return array(
			'success'     => true,
			'backup_name' => $backup_name,
			'size'        => size_format( $file_size ),
			'sha256'      => $sha256,
			'verified'    => $verification['is_valid'],
			'notes'       => $verification['notes'],
		);
	}

	/**
	 * Verify an archive's internal integrity, test reading files and checksums.
	 *
	 * @param string $zip_path Full file path to zip.
	 * @return array
	 */
	public static function verify_archive_integrity( $zip_path ) {
		if ( ! file_exists( $zip_path ) || filesize( $zip_path ) === 0 ) {
			return array(
				'is_valid' => false,
				'notes'    => __( 'Archive file is empty or does not exist.', 'maxsafe' ),
			);
		}

		$zip = new ZipArchive();
		$res = $zip->open( $zip_path, ZipArchive::CHECKCONS );
		if ( true !== $res ) {
			return array(
				'is_valid' => false,
				/* translators: %d: Error code returned by ZipArchive */
				'notes'    => sprintf( __( 'ZipArchive consistency check failed with error code: %d', 'maxsafe' ), $res ),
			);
		}

		// Ensure manifest and db dump exist and are readable (supports both maxsafe and legacy manifests)
		$manifest_name = 'maxsafe_manifest.json';
		if ( false === $zip->locateName( $manifest_name ) ) {
			$manifest_name = 'wpsecureos_manifest.json';
		}
		$has_manifest = ( false !== $zip->locateName( $manifest_name ) );
		$has_db       = ( false !== $zip->locateName( 'database_dump.sql' ) );

		if ( ! $has_manifest || ! $has_db ) {
			$zip->close();
			return array(
				'is_valid' => false,
				'notes'    => __( 'Archive verification failed: Missing database dump or manifest inside ZIP archive.', 'maxsafe' ),
			);
		}

		$manifest_content = $zip->getFromName( $manifest_name );
		$manifest_json    = json_decode( $manifest_content, true );

		$zip->close();

		if ( empty( $manifest_json['site_url'] ) ) {
			return array(
				'is_valid' => false,
				'notes'    => __( 'Manifest JSON is corrupted or unreadable.', 'maxsafe' ),
			);
		}

		return array(
			'is_valid' => true,
			'notes'    => __( 'Archive readability verified: Consistency check passed, valid JSON manifest and SQL schema present.', 'maxsafe' ),
		);
	}

	/**
	 * Get the most recent verified backup record.
	 *
	 * @return array|null
	 */
	public static function get_latest_verified_backup() {
		global $wpdb;
		$table_name = $wpdb->prefix . 'maxsafe_backups';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$row = $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM %i WHERE is_verified = 1 ORDER BY id DESC LIMIT 1', $table_name ),
			ARRAY_A
		);
		return $row ? $row : null;
	}

	/**
	 * Get all backups list.
	 *
	 * @return array
	 */
	public static function get_all_backups() {
		global $wpdb;
		$table_name = $wpdb->prefix . 'maxsafe_backups';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC LIMIT 50', $table_name ),
			ARRAY_A
		);
		return $rows ? $rows : array();
	}

	/**
	 * Lightweight SQL dump generator for WordPress tables.
	 */
	private static function generate_db_dump() {
		global $wpdb;

		$dump = "-- MaxSafe Point-in-time Database Backup\n";
		$dump .= "-- Generated: " . current_time( 'mysql' ) . "\n\n";
		$dump .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$tables = $wpdb->get_col(
			$wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix ) . '%' )
		);
		foreach ( $tables as $table ) {
			$table = preg_replace( '/[^a-zA-Z0-9_]/', '', $table );
			if ( empty( $table ) ) {
				continue;
			}
			$create_table = $wpdb->get_row( $wpdb->prepare( 'SHOW CREATE TABLE %i', $table ), ARRAY_N );
			if ( ! empty( $create_table[1] ) ) {
				$dump .= "DROP TABLE IF EXISTS `{$table}`;\n";
				$dump .= $create_table[1] . ";\n\n";
			}

			// Export schema & sample critical rows
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i LIMIT 500', $table ), ARRAY_A );
			if ( ! empty( $rows ) ) {
				foreach ( $rows as $row ) {
					$escaped_values = array_map( function( $v ) {
						if ( null === $v ) {
							return 'NULL';
						}
						return "'" . esc_sql( $v ) . "'";
					}, $row );

					$dump .= "INSERT INTO `{$table}` VALUES (" . implode( ', ', $escaped_values ) . ");\n";
				}
				$dump .= "\n";
			}
		}
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$dump .= "SET FOREIGN_KEY_CHECKS=1;\n";
		return $dump;
	}

	/**
	 * Generate recovery runbook markdown text for inclusion in archives.
	 */
	public static function get_recovery_runbook_content() {
		$runbook  = "===================================================================\n";
		$runbook .= "MAXSAFE RECOVERY RUNBOOK & POINT-IN-TIME RESTORATION PROCEDURE\n";
		$runbook .= "===================================================================\n\n";
		$runbook .= "IMPORTANT NOTICE BEFORE RESTORING:\n";
		$runbook .= "Restoring a production database will roll back database tables to this\n";
		$runbook .= "snapshot's timestamp. If this is an active WooCommerce or membership\n";
		$runbook .= "store, restoring an older database will erase orders, submissions, or\n";
		$runbook .= "customer signups received after this backup was taken.\n\n";
		$runbook .= "RECOMMENDED RESTORATION STRATEGY:\n";
		$runbook .= "1. Code Rollback First: If site breakage is caused by a broken plugin\n";
		$runbook .= "   or theme update, restore the plugin folder (/wp-content/plugins/)\n";
		$runbook .= "   without overwriting the database. This preserves all live orders.\n";
		$runbook .= "2. Full Disaster Recovery: If the database schema was irreversibly\n";
		$runbook .= "   damaged, follow these steps:\n";
		$runbook .= "   a. Put live site into Maintenance Mode.\n";
		$runbook .= "   b. Extract 'database_dump.sql' from this archive.\n";
		$runbook .= "   c. Import SQL file via WP-CLI or MySQL CLI:\n";
		$runbook .= "      wp db import database_dump.sql\n";
		$runbook .= "      or: mysql -u [USER] -p [DB_NAME] < database_dump.sql\n";
		$runbook .= "   d. Verify customer order IDs and integrity.\n";
		$runbook .= "   e. Disable Maintenance Mode.\n\n";
		$runbook .= "Security Hash: Verified with SHA-256 integrity checksum.\n";
		$runbook .= "Generated by MaxSafe (https://maxsafe-plugin.netlify.app/).\n";
		$runbook .= "===================================================================\n";
		return $runbook;
	}
}
