=== MaxSafe ===
Contributors: pranshusingh73baghel
Tags: security, safe updates, updates, backup, vulnerability scanner
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.2.3
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Enterprise-grade WordPress Security, Continuous Validation, Safe Updates, and Recovery Platform.

== Description ==

**MaxSafe** is an enterprise-grade security operations and safe update orchestration platform for WordPress. Built for developers, agencies, and enterprise site owners, MaxSafe assesses update risk with verifiable evidence before touching a live website.

### Core Workflow:
**Assess → Back up → Preflight → Smoke Test → Approve → Deploy → Verify → Recover**

### Key Features:
* **Explainable Update Risk Assessment:** Replaces black-box percentages with distinct Security Urgency (Routine, Important, Critical) and Deployment Confidence (Low, Moderate, High, Unknown) based on verifiable evidence.
* **Continuous Security Validation:** Official WordPress core file checksum verification via api.wordpress.org, unauthorized executable script detection in uploads, and hardening configuration review.
* **Built-In Vulnerability Checks:** Checks WordPress core and installed plugins against a built-in local CVE advisory dataset (offline, without external threat-cloud synchronization).
* **Verified Backups & Rollback Runbook:** Creates database and manifest backup archives, tests archive readability and SHA-256 integrity before declaring a backup verified, and documents exact point-in-time recovery steps.
* **Pre-Update Health & Smoke Test Pipeline:** Automated verification pipeline: preflight environmental checks (disk space >= 50MB, memory limits) → verified pre-update backup → automated technical smoke tests (REST API status, PHP error log inspection, HTTP availability) → admin approval gate → native WordPress upgrader execution → post-deploy verification.
* **Native WordPress Upgrader Integration:** Safely triggers core `Plugin_Upgrader`, `Theme_Upgrader`, and `Core_Upgrader` with automatic skin error capture and live status verification.
* **Hosting-Honest PHP Runtime Advisor:** Identifies PHP lifecycle status (PHP 8.0, 8.1, 8.2, 8.3, 8.4) and provides hosting-specific execution runbooks for cPanel / WHM, Cloudways, Kinsta, and WP Engine.
* **Dual Authorization Architecture:** Every privileged action requires both explicit WordPress capabilities (7 custom capabilities) and CSRF nonce protection.
* **Zero External Fonts or Tracking:** 100% native system font stacks (`-apple-system`, `BlinkMacSystemFont`, `Segoe UI`, `ui-monospace`) with zero external CDNs, Google Fonts, or tracking scripts for strict privacy and GDPR compliance.

== External Services ==

MaxSafe communicates with external or configured URLs only in the specific cases documented below:

1. WordPress.org Core Checksums API
* **Service URL:** `https://api.wordpress.org/core/checksums/1.0/`
* **Purpose:** Verifies that official WordPress core files have not been modified, corrupted, or injected with unauthorized scripts.
* **Data Transmitted:** Current WordPress version number, site locale, and site URL (`home_url`) in the `User-Agent` header. No personal user data or credentials are transmitted.
* **When Transmitted:** Triggered when an administrator views the Overview or Security & Integrity screens, or triggers a Security Scan, and the 24-hour checksums transient cache (`maxsafe_core_checksums`) is empty or expired.
* **Terms & Privacy Policy:** [WordPress.org Privacy Policy](https://wordpress.org/about/privacy/)

2. MaxSafe Licensing API (Optional)
* **Service URL:** `https://api.maxsafe.io` (or custom endpoint configured via `MAXSAFE_LICENSING_SERVER_URL` or `maxsafe_licensing_server_url`)
* **Purpose:** Optional license key activation, validation, and deactivation. All MaxSafe features are 100% unlocked and free without entering a license key. This service is not used for vulnerability threat-feed synchronization or update checks.
* **Data Transmitted:** Site domain, site URL (`home_url`), active plugin version, administrator-supplied license key, and (when validating or deactivating) the stored activation token.
* **When Transmitted:** Only when an administrator explicitly submits a license key action (Activate Key, Sync Status, or Deactivate) on the License screen or via authenticated REST API (`/license/activate`, `/license/deactivate`).
* **Service Homepage:** [MaxSafe Plugin Website](https://maxsafe-plugin.netlify.app/) — This is an optional endpoint; no data is transmitted unless an administrator explicitly enters and submits a license key or configures a custom self-hosted endpoint.

3. Site Health & Critical URL Smoke Checks
* **Service URLs:** Your site's own WordPress REST API (`wp/v2/`), login URL (`wp_login_url()`), and any administrator-configured Critical Test URLs in MaxSafe Settings (defaulting to your site homepage and login page).
* **Purpose:** Verifies HTTP response status and latency before and after updates.
* **Data Transmitted:** Standard HTTP GET requests (`User-Agent: MaxSafe-HealthMonitor/{version}; {home_url}`). No credentials or personal data are transmitted.
* **When Transmitted:** When an administrator opens the Health & Smoke Tests screen or runs the Safe Update Pipeline.

== Installation ==

1. Upload the `maxsafe` folder to your `/wp-content/plugins/` directory.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Access the **MaxSafe** menu in the WordPress dashboard.
4. Run your initial system inventory and integrity scan.

== Frequently Asked Questions ==

= Does MaxSafe guarantee an update is 100% safe? =
No tool can honestly guarantee an update is safe. MaxSafe provides explainable risk signals, automated pre-update smoke tests, verified backups, and approval gates so you make confident, informed decisions.

= Does MaxSafe automatically upgrade PHP on my server? =
No. A WordPress plugin running inside PHP cannot safely recompile or patch the host runtime. MaxSafe detects PHP versions, tests compatibility, and provides guided runbooks for your hosting provider.

= Will suspicious files in my uploads directory be deleted automatically? =
No. MaxSafe treats unexpected PHP files in upload folders as security signals for human review, never deleting them automatically to prevent false-positive data loss.

= Where are screenshots and visual assets located? =
Plugin screenshots are stored in the WordPress.org Subversion `/assets/` directory.

== Screenshots ==

1. Overview Dashboard — Unified telemetry displaying real-time security posture, core checksum verification status, pending updates risk signals, and runtime health.
2. License & Subscription Telemetry — Optional license key management and feature access telemetry.
3. Security & File Integrity — Official WordPress core checksums validation against api.wordpress.org signatures, uploads directory executable script detection, and local core/plugin CVE checks.
4. Platform Settings & Integrations — Critical test URL benchmarks, backup retention policies, login rate-limit configuration, and local central control plane pairing settings.
5. Pre-Update Health & Automated Smoke Tests — Environmental preflight benchmarks (disk space, PHP memory, latest backup) and automated technical smoke tests (REST API, PHP error log, login endpoint, latency).
6. Explainable Update Risk Assessment — Multi-factor risk engine showing Security Urgency, Deployment Confidence, granular risk factors, and guided safe deployment workflows.

== Changelog ==

= 1.2.3 =
* Plugin Check Compliance & Full-Plugin Audit Fixes:
  * Set WordPress compatibility to `Tested up to: 7.2`, suppressed read-only `SHOW CREATE TABLE` schema sniff for SQL backup export, and prefixed local loopback SSL filter as `maxsafe_local_ssl_verify`.
  * Fixed Safe Update Pipeline modal so failed pre-update smoke checks block approval button instead of appearing ready for deployment, added AJAX failure handlers, cleared animation timers, and preserved button icons.
  * Fixed `disk_free_space()` returning `false` on restricted hosts (previously treated as `< 50MB`, aborting all pipelines and showing `0 MB Free`).
  * Hardened `Core_Upgrader` / `Plugin_Upgrader` / `Theme_Upgrader` output buffering with `try/finally`, validated job payloads, guarded core offer version comparisons, and persisted post-deploy `result_json`.
  * Deduplicated `maxsafe_integrity` rows on each scan and recorded both `modified` and `missing` core files.
  * Added the `#php-lifecycle` PHP Runtime Lifecycle & Hosting Upgrade Runbooks panel on the Security & Integrity screen.
  * Updated Health & Smoke Tests descriptions to reflect actual REST API HTTP codes and PHP error log status.
  * Handled empty site names and SQL VIEWs cleanly during database backup archive generation.
  * Cleared all output buffer levels and checked read errors during backup ZIP downloads; added deactivation/uninstall cleanup for snapshot transients.
  * Fixed backup age timezone calculation (`wp_timezone()`), clamped event logger pagination bounds, and sanitized failed-login username metadata.

= 1.2.2 =
* Security, Compliance & Packaging Hardening:
  * Removed remaining legacy UI CSS/JS/HTML class references while preserving database and option migration fallbacks.
  * Eliminated unnecessary `wp_user_roles` option writes on `admin_init` and cached passive integrity/smoke snapshots on admin GET requests.
  * Hardened database backup generation with chunked full-table export, placeholder escape normalization, randomized archive filenames, Apache 2.4/IIS directory protection, and retention enforcement.
  * Restricted backup downloads to `maxsafe_manage_recovery` / `manage_options` and hardened `WP_Filesystem` checks.
  * Hardened client IP detection (`REMOTE_ADDR` default), REST parameter schemas, emergency override state handling, and core upgrade offer selection.
  * Removed non-functional settings controls, aligned UI/POT translations (`maxsafe.pot`), and built `maxsafe.zip` with POSIX forward-slash paths excluding directory-only SVN assets.

= 1.2.1 =
* WordPress.org Plugin Review & PCP Compliance:
  * Removed remote Google Fonts enqueuing in favor of high-performance native system font stacks.
  * Upgraded bundled DataTables library to official stable DataTables v3.1.6 and Responsive v4.1.1.
  * Refactored update pipeline to execute native WordPress Core Upgrader API (Plugin_Upgrader, Theme_Upgrader, Core_Upgrader) with conditional core includes.
  * Replaced simulated test stubs with genuine Pre-Update Health & Smoke Test Runner (REST API checks, PHP error log auditing, HTTP response latency).
  * Restricted REST API `/license` dashboard-view response to non-sensitive status fields only.
  * Updated uploads directory executable scanner to resolve custom upload directories via `wp_upload_dir()` without hard-coded `wp-content/uploads` assumptions.
  * Added explicit External Services disclosures for WordPress.org Core Checksums API, optional licensing API, and smoke check URLs.
  * Updated contributor profile username to pranshusingh73baghel.
  * Stripped all UTF-8 Byte Order Marks (BOM) and normalized mixed line endings.
  * Resolved direct database query PHPCS sniffs and prefixed all template global variables.
  * Set tested WordPress compatibility to 7.1.

= 1.2.0 =
* WordPress.org Directory Compliance: Rebranded plugin to MaxSafe with unique slug maxsafe.
* Architecture Refactor: Updated all classes to MaxSafe namespace and database tables to maxsafe prefix.
* Zero-downtime automatic legacy database migration from wpsecureos to maxsafe.
* Clean WordPress.org directory compliant assets and package structure.

= 1.1.0 =
* Production Release: Pricing, Subscription, and License Management System.
* Support for Free, Pro, Agency, and Business tier entitlements.
* Core security preservation invariant: emergency recovery runbooks and file integrity scans remain permanently active upon expiry.
* Cryptographic Ed25519 and HMAC-SHA256 license signature verification.
* Authenticated plugin update delivery engine hooked into WordPress update transients.
* Customer license management screen with interactive pricing matrix and telemetry cards.
* 7-day offline grace period for uninterrupted operation during network outages.
* Brand identity enhancements with SVG vector logos, security favicons, and updated metadata.

= 1.1.0-beta =
* Beta Release.
* Full responsive design across all viewports: mobile phones, tablets, laptops, and desktop displays.
* Isolated WordPress admin notices with standard screen-reader heading and wp-header-end anchor.
* Responsive horizontal touch-scrolling wrappers for all security and update data tables.
* Clean tab wrapping and adaptive 2-column mobile grid navigation.
* Responsive filter forms, modal viewports, and audit trails.

= 1.0.0 =
* Initial enterprise release.
* Core file integrity monitoring via WordPress checksums API.
* Explainable risk assessment engine.
* Safe update pipeline with approval gates.
* Automated smoke test runner.
* Verified backups and recovery runbook.
* Modern dark telemetry console and interactive pipeline runner.

== Upgrade Notice ==

= 1.2.3 =
Bug-fix, Plugin Check compliance (WordPress 7.2), and full-plugin audit release: fixes pipeline failure gating, restricted `disk_free_space()` handling, integrity table deduplication, PHP lifecycle runbook display, backup SQL view export, and backup age timezone accuracy. Recommended for all installations.

= 1.2.2 =
Security, performance, and WordPress.org compliance update: hardened backup archives and retention enforcement, eliminated unnecessary admin DB writes, updated REST validation, and cleaned legacy UI classes. Recommended for all installations.
