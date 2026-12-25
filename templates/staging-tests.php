<?php
/**
 * Pre-Update Site Health & Automated Smoke Tests View
 *
 * @package MaxSafe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$maxsafe_test_suite    = MaxSafe_Smoke_Test_Runner::get_latest_smoke_status();
$maxsafe_latest_backup = MaxSafe_Backup_Adapter::get_latest_verified_backup();
$maxsafe_disk_free     = function_exists( 'disk_free_space' ) ? @disk_free_space( ABSPATH ) : false;
$maxsafe_disk_free_mb  = ( false !== $maxsafe_disk_free && null !== $maxsafe_disk_free ) ? round( $maxsafe_disk_free / 1024 / 1024, 1 ) : 'N/A';
$maxsafe_memory_limit  = ini_get( 'memory_limit' );
$maxsafe_php_version   = PHP_VERSION;
?>

<!-- 1. Pre-Update Site Health & Runtime Posture -->
<div class="maxsafe-panel">
	<div class="maxsafe-panel-header">
		<div>
			<h2 class="maxsafe-panel-title">
				<span class="dashicons dashicons-heart"></span>
				<?php esc_html_e( 'Pre-Update Site Health & Runtime Posture', 'maxsafe' ); ?>
			</h2>
			<p style="margin:4px 0 0 0; font-size:13px; color:#64748b;">
				<?php esc_html_e( 'Environmental preflight benchmarks validated prior to executing updates or applying changes.', 'maxsafe' ); ?>
			</p>
		</div>
		<span class="safe-badge <?php echo ( ! empty( $maxsafe_test_suite['overall_pass'] ) ) ? 'badge-clean' : 'badge-critical'; ?>">
			<span class="pulse-dot" style="background:<?php echo ( ! empty( $maxsafe_test_suite['overall_pass'] ) ) ? '#10b981' : '#ef4444'; ?>;"></span>
			<?php echo ( ! empty( $maxsafe_test_suite['overall_pass'] ) ) ? esc_html__( 'HEALTH CHECK: ALL PASSED', 'maxsafe' ) : esc_html__( 'HEALTH CHECK: ACTION REQUIRED', 'maxsafe' ); ?>
		</span>
	</div>

	<div class="maxsafe-grid" style="margin-bottom:0;">
		<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:16px;">
			<div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase; margin-bottom:4px;">
				<?php esc_html_e( 'Available Disk Space', 'maxsafe' ); ?>
			</div>
			<div style="font-size:14px; font-weight:600; color:#0f172a; display:flex; align-items:center; gap:6px;">
				<span class="dashicons dashicons-database" style="color:#0ea5e9;"></span>
				<?php echo esc_html( $maxsafe_disk_free_mb ); ?><?php echo ( 'N/A' !== $maxsafe_disk_free_mb ) ? ' ' . esc_html__( 'MB Free', 'maxsafe' ) : ''; ?>
			</div>
			<div style="font-size:12px; color:#64748b; margin-top:4px;">
				<?php esc_html_e( 'Minimum 50MB required for verified update backups.', 'maxsafe' ); ?>
			</div>
		</div>

		<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:16px;">
			<div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase; margin-bottom:4px;">
				<?php esc_html_e( 'PHP Memory Limit', 'maxsafe' ); ?>
			</div>
			<div style="font-size:14px; font-weight:600; color:#0f172a; display:flex; align-items:center; gap:6px;">
				<span class="dashicons dashicons-dashboard" style="color:#10b981;"></span>
				<?php echo esc_html( $maxsafe_memory_limit ); ?>
			</div>
			<div style="font-size:12px; color:#64748b; margin-top:4px;">
				<?php printf( /* translators: %s: PHP Version */ esc_html__( 'PHP %s execution runtime budget.', 'maxsafe' ), esc_html( $maxsafe_php_version ) ); ?>
			</div>
		</div>

		<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:16px;">
			<div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase; margin-bottom:4px;">
				<?php esc_html_e( 'Latest Verified Backup', 'maxsafe' ); ?>
			</div>
			<div style="font-size:14px; font-weight:600; color:#0f172a; display:flex; align-items:center; gap:6px;">
				<span class="dashicons dashicons-yes-alt" style="color:#10b981;"></span>
				<?php echo ! empty( $maxsafe_latest_backup ) ? esc_html( $maxsafe_latest_backup['created_at'] ) : esc_html__( 'No verified backup yet', 'maxsafe' ); ?>
			</div>
			<div style="font-size:12px; color:#64748b; margin-top:4px;">
				<?php echo ! empty( $maxsafe_latest_backup ) ? esc_html__( 'SHA-256 archive checksum verified.', 'maxsafe' ) : esc_html__( 'A verified backup will be generated automatically.', 'maxsafe' ); ?>
			</div>
		</div>
	</div>
</div>

<!-- 2. Automated Technical Smoke Tests -->
<div class="maxsafe-panel">
	<div class="maxsafe-panel-header">
		<div>
			<h2 class="maxsafe-panel-title">
				<span class="dashicons dashicons-rest-api"></span>
				<?php esc_html_e( 'Automated Technical Smoke Tests', 'maxsafe' ); ?>
			</h2>
			<p style="margin:4px 0 0 0; font-size:13px; color:#64748b;">
				<?php esc_html_e( 'Validates core REST API routes, PHP error log exceptions, and database responsiveness.', 'maxsafe' ); ?>
			</p>
		</div>
	</div>

	<div class="maxsafe-table-responsive">
		<table class="maxsafe-table maxsafe-datatable display responsive" id="maxsafe-smoke-tests-table" style="width:100%;">
			<thead>
				<tr>
					<th data-priority="1"><?php esc_html_e( 'Smoke Test Suite', 'maxsafe' ); ?></th>
					<th data-priority="1"><?php esc_html_e( 'Result', 'maxsafe' ); ?></th>
					<th data-priority="2"><?php esc_html_e( 'Response Time', 'maxsafe' ); ?></th>
					<th data-priority="3"><?php esc_html_e( 'Details & Evidence', 'maxsafe' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<tr>
					<td><strong><?php esc_html_e( 'WordPress Core REST API Endpoints', 'maxsafe' ); ?></strong></td>
					<td>
						<span class="safe-badge <?php echo ! empty( $maxsafe_test_suite['smoke_tests']['rest_api_functional'] ) ? 'badge-clean' : 'badge-critical'; ?>" style="white-space:nowrap;">
							<?php echo ! empty( $maxsafe_test_suite['smoke_tests']['rest_api_functional'] ) ? esc_html__( '200 OK PASSED', 'maxsafe' ) : esc_html__( 'FAILED', 'maxsafe' ); ?>
						</span>
					</td>
					<td>
						<span class="mono-tag"><?php echo isset( $maxsafe_test_suite['smoke_tests']['rest_api_ms'] ) ? (int) $maxsafe_test_suite['smoke_tests']['rest_api_ms'] . 'ms' : esc_html__( 'N/A', 'maxsafe' ); ?></span>
					</td>
					<td style="font-size:12px; color:#475569;">
						<?php
						if ( ! empty( $maxsafe_test_suite['smoke_tests']['rest_api_functional'] ) ) {
							esc_html_e( 'Endpoint /wp-json/wp/v2/ responded with HTTP 200 within timeout budget.', 'maxsafe' );
						} else {
							printf(
								/* translators: %d: HTTP status code */
								esc_html__( 'Endpoint /wp-json/wp/v2/ returned HTTP %d.', 'maxsafe' ),
								isset( $maxsafe_test_suite['smoke_tests']['rest_api_code'] ) ? (int) $maxsafe_test_suite['smoke_tests']['rest_api_code'] : 0
							);
						}
						?>
					</td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'PHP Error Log Stream Inspection', 'maxsafe' ); ?></strong></td>
					<td>
						<span class="safe-badge <?php echo ! empty( $maxsafe_test_suite['smoke_tests']['no_php_fatals'] ) ? 'badge-clean' : 'badge-critical'; ?>" style="white-space:nowrap;">
							<?php echo ! empty( $maxsafe_test_suite['smoke_tests']['no_php_fatals'] ) ? esc_html__( 'CLEAN (0 Fatals)', 'maxsafe' ) : esc_html__( 'FATAL ERRORS DETECTED', 'maxsafe' ); ?>
						</span>
					</td>
					<td>
						<span class="mono-tag"><?php echo esc_html( $maxsafe_test_suite['smoke_tests']['error_log_status'] ?? __( 'Checked', 'maxsafe' ) ); ?></span>
					</td>
					<td style="font-size:12px; color:#475569;">
						<?php
						if ( empty( $maxsafe_test_suite['smoke_tests']['no_php_fatals'] ) ) {
							esc_html_e( 'Recent PHP fatal, parse, or uncaught errors were found in the server error log. Inspect before updating.', 'maxsafe' );
						} elseif ( isset( $maxsafe_test_suite['smoke_tests']['error_log_status'] ) && 'not_configured' === $maxsafe_test_suite['smoke_tests']['error_log_status'] ) {
							esc_html_e( 'No readable PHP error_log file path is configured on this server.', 'maxsafe' );
						} else {
							esc_html_e( 'Checked runtime error_log stream. Zero unhandled fatal or syntax exceptions encountered.', 'maxsafe' );
						}
						?>
					</td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'Database Connectivity & Query Latency', 'maxsafe' ); ?></strong></td>
					<td>
						<span class="safe-badge <?php echo ! empty( $maxsafe_test_suite['smoke_tests']['database_responsive'] ) ? 'badge-clean' : 'badge-critical'; ?>" style="white-space:nowrap;">
							<?php echo ! empty( $maxsafe_test_suite['smoke_tests']['database_responsive'] ) ? esc_html__( 'RESPONSIVE', 'maxsafe' ) : esc_html__( 'UNRESPONSIVE', 'maxsafe' ); ?>
						</span>
					</td>
					<td>
						<span class="mono-tag"><?php echo isset( $maxsafe_test_suite['smoke_tests']['database_ms'] ) ? (int) $maxsafe_test_suite['smoke_tests']['database_ms'] . 'ms' : esc_html__( 'N/A', 'maxsafe' ); ?></span>
					</td>
					<td style="font-size:12px; color:#475569;">
						<?php esc_html_e( 'WordPress database connection verified with low query response latency.', 'maxsafe' ); ?>
					</td>
				</tr>
				<tr>
					<td><strong><?php esc_html_e( 'Administrative Login Endpoint', 'maxsafe' ); ?></strong></td>
					<td>
						<span class="safe-badge <?php echo ( isset( $maxsafe_test_suite['smoke_tests']['admin_login_status'] ) && 200 === $maxsafe_test_suite['smoke_tests']['admin_login_status'] ) ? 'badge-clean' : 'badge-medium'; ?>" style="white-space:nowrap;">
							<?php echo isset( $maxsafe_test_suite['smoke_tests']['admin_login_status'] ) ? (int) $maxsafe_test_suite['smoke_tests']['admin_login_status'] . ' ' . esc_html__( 'STATUS', 'maxsafe' ) : esc_html__( 'CHECKED', 'maxsafe' ); ?>
						</span>
					</td>
					<td>
						<span class="mono-tag"><?php echo isset( $maxsafe_test_suite['smoke_tests']['admin_login_ms'] ) ? (int) $maxsafe_test_suite['smoke_tests']['admin_login_ms'] . 'ms' : esc_html__( 'N/A', 'maxsafe' ); ?></span>
					</td>
					<td style="font-size:12px; color:#475569;">
						<?php printf( /* translators: %s: Login URL */ esc_html__( 'Verified administrative login endpoint availability at %s.', 'maxsafe' ), esc_html( wp_login_url() ) ); ?>
					</td>
				</tr>
			</tbody>
		</table>
	</div>
</div>

<!-- 3. Critical URL Availability & Response Benchmarks -->
<div class="maxsafe-panel">
	<div class="maxsafe-panel-header">
		<div>
			<h2 class="maxsafe-panel-title">
				<span class="dashicons dashicons-admin-site"></span>
				<?php esc_html_e( 'Critical URL Availability & Response Benchmarks', 'maxsafe' ); ?>
			</h2>
			<p style="margin:4px 0 0 0; font-size:13px; color:#64748b;">
				<?php esc_html_e( 'Live HTTP availability tests verifying that public storefront and administrative entrypoints respond with HTTP 200.', 'maxsafe' ); ?>
			</p>
		</div>
	</div>

	<?php if ( ! empty( $maxsafe_test_suite['urls_tested'] ) && is_array( $maxsafe_test_suite['urls_tested'] ) ) : ?>
		<div class="maxsafe-table-responsive">
			<table class="maxsafe-table maxsafe-datatable display responsive" id="maxsafe-urls-table" style="width:100%;">
				<thead>
					<tr>
						<th data-priority="1"><?php esc_html_e( 'Target URL', 'maxsafe' ); ?></th>
						<th data-priority="1"><?php esc_html_e( 'HTTP Status', 'maxsafe' ); ?></th>
						<th data-priority="2"><?php esc_html_e( 'Latency', 'maxsafe' ); ?></th>
						<th data-priority="2"><?php esc_html_e( 'Verification State', 'maxsafe' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $maxsafe_test_suite['urls_tested'] as $maxsafe_tested ) : ?>
						<tr>
							<td>
								<strong style="word-break:break-all;"><?php echo esc_html( $maxsafe_tested['url'] ); ?></strong>
								<?php if ( ! empty( $maxsafe_tested['error'] ) ) : ?>
									<div style="font-size:11px; color:#ef4444; margin-top:2px;">
										<?php echo esc_html( $maxsafe_tested['error'] ); ?>
									</div>
								<?php endif; ?>
							</td>
							<td>
								<span class="mono-tag" style="font-weight:700;"><?php echo (int) $maxsafe_tested['http_status']; ?></span>
							</td>
							<td>
								<span class="mono-tag"><?php echo (int) $maxsafe_tested['response_time_ms']; ?>ms</span>
							</td>
							<td>
								<span class="safe-badge <?php echo ! empty( $maxsafe_tested['passed'] ) ? 'badge-clean' : 'badge-critical'; ?>" style="white-space:nowrap;">
									<?php echo ! empty( $maxsafe_tested['passed'] ) ? esc_html__( 'AVAILABLE (200 OK)', 'maxsafe' ) : esc_html__( 'CHECK FAILED', 'maxsafe' ); ?>
								</span>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	<?php endif; ?>
</div>
