<?php
/**
 * Settings & Multi-Site Central Connector View
 *
 * @package MaxSafe
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! current_user_can( MaxSafe_Capabilities::CAP_MANAGE_SETTINGS ) && ! current_user_can( 'manage_options' ) ) {
	wp_die( esc_html__( 'Unauthorized: You do not have permission to manage platform settings.', 'maxsafe' ), 403 );
}

$maxsafe_settings           = get_option( 'maxsafe_settings', get_option( 'wpsecureos_settings', array() ) );
$maxsafe_critical_urls_text = ! empty( $maxsafe_settings['critical_urls'] ) ? implode( "\n", (array) $maxsafe_settings['critical_urls'] ) : home_url( '/' ) . "\n" . wp_login_url();
?>

<div class="maxsafe-two-col">

	<!-- Left: Core Plugin Configuration -->
	<div class="maxsafe-panel">
		<div class="maxsafe-panel-header">
			<h2 class="maxsafe-panel-title">
				<span class="dashicons dashicons-admin-generic"></span>
				<?php esc_html_e( 'Platform Configuration & Safety Policies', 'maxsafe' ); ?>
			</h2>
		</div>

		<form method="POST" action="options.php">
			<?php
			settings_fields( 'maxsafe_settings_group' );
			?>

			<!-- Section: Pre-Update Health & Smoke Testing -->
			<h4 style="margin:0 0 12px 0; font-size:14px; color:#0f172a; border-bottom:1px solid #f1f5f9; padding-bottom:6px;">
				<?php esc_html_e( '1. Pre-Update Health & Smoke Test Benchmarks', 'maxsafe' ); ?>
			</h4>

			<div style="margin-bottom:20px;">
				<label style="display:block; font-weight:600; font-size:13px; margin-bottom:4px;">
					<?php esc_html_e( 'Critical Test URLs (One per line)', 'maxsafe' ); ?>
				</label>
				<textarea name="maxsafe_settings[critical_urls]" rows="4" style="width:100%; max-width:550px; font-family:var(--safe-font-mono); font-size:12px;"><?php echo esc_textarea( $maxsafe_critical_urls_text ); ?></textarea>
				<p style="font-size:12px; color:#64748b; margin:4px 0 0 0;">
					<?php esc_html_e( 'Important entrypoints and storefront URLs to benchmark for HTTP 200 availability and error-free responses before and after updates.', 'maxsafe' ); ?>
				</p>
			</div>

			<!-- Section: Backups & Login Protection -->
			<h4 style="margin:24px 0 12px 0; font-size:14px; color:#0f172a; border-bottom:1px solid #f1f5f9; padding-bottom:6px;">
				<?php esc_html_e( '2. Backup Retention & Login Audit Policies', 'maxsafe' ); ?>
			</h4>

			<div style="margin-bottom:16px;">
				<label style="display:block; font-weight:600; font-size:13px; margin-bottom:4px;">
					<?php esc_html_e( 'Backup Archive Retention Count', 'maxsafe' ); ?>
				</label>
				<input type="number" min="1" max="50" name="maxsafe_settings[backup_retention_count]" value="<?php echo esc_attr( $maxsafe_settings['backup_retention_count'] ?? 5 ); ?>" style="width:100px;" />
				<span style="font-size:12px; color:#64748b; margin-left:8px;"><?php esc_html_e( 'Retain the most recent N verified backups.', 'maxsafe' ); ?></span>
			</div>

			<div style="margin-bottom:16px;">
				<label style="display:block; font-weight:600; font-size:13px; margin-bottom:4px;">
					<?php esc_html_e( 'Failed Login Alert Threshold (Attempts)', 'maxsafe' ); ?>
				</label>
				<input type="number" min="3" max="50" name="maxsafe_settings[rate_limit_login_attempts]" value="<?php echo esc_attr( $maxsafe_settings['rate_limit_login_attempts'] ?? 5 ); ?>" style="width:100px;" />
				<span style="font-size:12px; color:#64748b; margin-left:8px;"><?php esc_html_e( 'Consecutive failed login attempts per IP before elevating audit severity to High.', 'maxsafe' ); ?></span>
			</div>

			<!-- Section: Security Posture Toggles -->
			<div style="margin-bottom:20px;">
				<label style="display:flex; align-items:center; gap:8px; font-size:13px; margin-bottom:8px;">
					<input type="checkbox" name="maxsafe_settings[enable_login_audit]" value="1" <?php checked( $maxsafe_settings['enable_login_audit'] ?? 1, 1 ); ?> />
					<?php esc_html_e( 'Enable continuous failed-login audit trail tracking', 'maxsafe' ); ?>
				</label>
				<label style="display:flex; align-items:center; gap:8px; font-size:13px;">
					<input type="checkbox" name="maxsafe_settings[enable_uploads_scanner]" value="1" <?php checked( $maxsafe_settings['enable_uploads_scanner'] ?? 1, 1 ); ?> />
					<?php esc_html_e( 'Scan uploads directory for unexpected executable PHP scripts', 'maxsafe' ); ?>
				</label>
			</div>

			<div style="padding-top:14px; border-top:1px solid #f1f5f9;">
				<button type="submit" class="safe-btn safe-btn-primary">
					<span class="dashicons dashicons-saved"></span>
					<?php esc_html_e( 'Save Platform Settings', 'maxsafe' ); ?>
				</button>
			</div>
		</form>
	</div>

	<!-- Right: Security & Privacy Architecture -->
	<div class="maxsafe-panel">
		<div class="maxsafe-panel-header">
			<h3 class="maxsafe-panel-title">
				<span class="dashicons dashicons-shield-alt"></span>
				<?php esc_html_e( 'Security & Privacy Guarantees', 'maxsafe' ); ?>
			</h3>
		</div>

		<p style="font-size:13px; color:#475569; margin:0 0 16px 0;">
			<?php esc_html_e( 'MaxSafe runs locally within your WordPress instance without external telemetry, tracking scripts, or cloud dependency.', 'maxsafe' ); ?>
		</p>

		<div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:16px; margin-bottom:16px;">
			<h4 style="margin:0 0 8px 0; font-size:13px; color:#0f172a;">
				<?php esc_html_e( 'Local-First Execution', 'maxsafe' ); ?>
			</h4>
			<ul style="margin:0; padding-left:18px; font-size:12px; color:#475569; line-height:1.6;">
				<li><?php esc_html_e( 'CVE checks run offline against the built-in local advisory dataset.', 'maxsafe' ); ?></li>
				<li><?php esc_html_e( 'Core file checksums are verified against official api.wordpress.org signatures.', 'maxsafe' ); ?></li>
				<li><?php esc_html_e( 'Database backups are stored locally inside your protected uploads directory.', 'maxsafe' ); ?></li>
			</ul>
		</div>

		<div style="margin-top:24px; padding-top:16px; border-top:1px solid #f1f5f9;">
			<h4 style="margin:0 0 6px 0; font-size:12px; text-transform:uppercase; color:#64748b;">
				<?php esc_html_e( 'Security Boundary Guarantee', 'maxsafe' ); ?>
			</h4>
			<p style="font-size:11px; color:#64748b; margin:0; line-height:1.5;">
				<?php esc_html_e( 'All updates are executed strictly through native WordPress core upgrader APIs with explicit administrator capability and nonce verification.', 'maxsafe' ); ?>
			</p>
		</div>
	</div>

</div>
