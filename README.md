# MaxSafe

<p align="center">
  <img src="assets/images/maxsafe-security-logo.png" alt="MaxSafe Logo" width="120" height="120" />
</p>

<p align="center">
  <strong>Enterprise-Grade WordPress Security, Continuous Validation, Safe Updates & Recovery Platform</strong>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/Version-1.2.1-624cff.svg?style=flat-square" alt="Version 1.2.1" />
  <img src="https://img.shields.io/badge/WordPress-6.2%20--%207.1-0ea5e9.svg?style=flat-square" alt="WordPress 6.2 - 7.1" />
  <img src="https://img.shields.io/badge/PHP-7.4%20|%208.0%20|%208.1%20|%208.2%20|%208.3%20|%208.4-10b981.svg?style=flat-square" alt="PHP 7.4+" />
  <img src="https://img.shields.io/badge/License-GPL--2.0--or--later-purple.svg?style=flat-square" alt="License GPL-2.0-or-later" />
  <img src="https://img.shields.io/badge/Security-Continuous%20Validation-emerald.svg?style=flat-square" alt="Continuous Validation" />
</p>

---

## Overview

**MaxSafe** is an enterprise-grade security operations and safe update orchestration platform designed specifically for WordPress developers, agency engineers, and mission-critical enterprise environments.

Traditional updates rely on blind trust, often breaking production sites, failing silently, or introducing unreviewed vulnerabilities. MaxSafe establishes an explainable, evidence-backed workflow:

$$\text{Assess} \longrightarrow \text{Back up} \longrightarrow \text{Preflight} \longrightarrow \text{Smoke Test} \longrightarrow \text{Approve} \longrightarrow \text{Deploy} \longrightarrow \text{Verify} \longrightarrow \text{Recover}$$

---

## Telemetry Dashboard Preview

![MaxSafe Overview Dashboard](assets/images/screenshot-1.png)

---

## Screenshots & Interface Tour

| # | Preview & Screenshot | Description |
|---|----------------------|-------------|
| **1** | [Overview Dashboard](assets/images/screenshot-1.png) | Unified telemetry displaying real-time security posture, core checksum verification status, pending updates risk signals, and runtime health. |
| **2** | [License & Subscription Telemetry](assets/images/screenshot-2.png) | Optional license activation, site quota telemetry, and free full-feature community access. |
| **3** | [Security & File Integrity](assets/images/screenshot-3.png) | Official WordPress core checksums validation against api.wordpress.org signatures, uploads directory executable script detection, and local core/plugin CVE checks. |
| **4** | [Platform Settings & Integrations](assets/images/screenshot-4.png) | Critical test URL benchmarks, backup retention policies, login rate limiting, and local central control plane pairing settings. |
| **5** | [Pre-Update Health & Smoke Tests](assets/images/screenshot-5.png) | Environmental preflight benchmarks (disk space, PHP memory, latest backup) and automated technical smoke tests (REST API, PHP error log, login endpoint, latency). |
| **6** | [Explainable Update Risk Assessment](assets/images/screenshot-6.png) | Multi-factor risk engine showing Security Urgency, Deployment Confidence, granular risk factors, and guided safe deployment workflows. |

---

## Core Capabilities

### 1. Explainable Update Risk Engine
- Replaces opaque percentages with distinct **Security Urgency** (*Routine*, *Important*, *Critical*) and **Deployment Confidence** (*Low*, *Moderate*, *High*, *Unknown*).
- Formulates risk factors from verifiable signals: vulnerability intelligence databases, semantic version jump severity (Major/Minor/Patch), database migration flags, WooCommerce checkout path involvement, and backup status.

### 2. Continuous Security Validation & File Integrity
- **Core File Checksums:** Real-time cryptographic validation against official WordPress MD5 checksums published by `api.wordpress.org`.
- **Uploads Execution Guard:** Passive inspection for executable scripts (`.php`, `.phtml`, `.cgi`) inside public upload directories without automated destructive deletions.
- **Hardening Checks:** Theme/Plugin editor status, HTTPS enforcement, and debug display leak diagnostics.

### 3. Pre-Update Health & Smoke Test Pipeline
- Environmental preflight validation ensuring adequate disk space (>= 50MB) and PHP execution runtime limits.
- Technical smoke tests verifying core REST API endpoints (`/wp-json/wp/v2/`), administrative login reachability, and database query latency.
- Automated PHP runtime error log inspection detecting unhandled fatal errors or syntax exceptions before applying updates.

### 4. Native WordPress Upgrader Integration
- Safely drives official WordPress core upgraders (`Plugin_Upgrader`, `Theme_Upgrader`, `Core_Upgrader`) with automatic skin error capture and live status verification.
- Enforces an administrator approval safety gate before changes touch the live filesystem.
- Post-deployment automated smoke verification to confirm site availability immediately following updates.

### 5. Verified Backups & Point-in-Time Recovery
- Dual validation: tests zip archive readability and verifies SHA-256 integrity checksums prior to approving an update.
- Actionable disaster recovery runbooks documenting exact restore steps in the event of hardware or host failures.

### 6. Dual Authorization & Access Control
- Dual security gate: all administrative tasks require explicit WordPress capabilities (7 custom capabilities) and CSRF nonce verification.
- Optional license management with a 7-day offline grace period for sites using an optional license key.
- **Security Invariant:** All features, emergency recovery runbooks, and file integrity scans remain 100% free and active.

---

## WordPress.org Plugin Repository Structure

This repository contains the complete structure required by the [WordPress.org Plugin Guidelines](https://developer.wordpress.org/plugins/wordpress-org/):

```
maxsafe/
├── assets/                     # Plugin assets (CSS, JS, images, vendor)
│   ├── css/
│   ├── js/
│   ├── vendor/
│   │   └── datatables/         # DataTables v3.1.6 & Responsive v4.1.1
│   └── images/
│       ├── banner-772x250.png   # WP.org directory standard banner
│       ├── banner-1544x500.png  # WP.org directory retina banner
│       ├── icon-128x128.png     # WP.org directory icon 128px
│       ├── icon-256x256.png     # WP.org directory icon 256px
│       ├── icon.svg             # WP.org directory vector icon
│       ├── logo.svg             # Brand vector logo
│       ├── screenshot-1.png     # Screenshot 1: Overview Dashboard
│       ├── screenshot-2.png     # Screenshot 2: License Telemetry
│       ├── screenshot-3.png     # Screenshot 3: Security & Checksums
│       ├── screenshot-4.png     # Screenshot 4: Platform Settings
│       ├── screenshot-5.png     # Screenshot 5: Health & Smoke Tests
│       └── screenshot-6.png     # Screenshot 6: Risk Assessment
├── includes/                   # Core PHP architecture & classes
├── languages/                  # Translation POT/PO/MO files
├── templates/                  # High-contrast UI view templates
├── composer.json               # Package definitions
├── readme.txt                  # Official WordPress.org validated readme
├── uninstall.php               # Safe uninstallation lifecycle
└── maxsafe.php                 # Main bootstrap & plugin header definitions
```

---

## Submitting to WordPress.org

1. **Upload Form:** Navigate to [WordPress.org Plugin Submission](https://wordpress.org/plugins/developers/add/).
2. **Zip Package:** Upload the generated `maxsafe.zip` (created via `build.php` or `build.ps1`).
3. **SVN Repository Setup:** Once approved, commit the `wporg-assets/` directory to the root `/assets/` folder of your WordPress.org SVN repository, and the plugin code to `/trunk/` and `/tags/1.2.0/`.

---

## License

MaxSafe is open-source software licensed under the [GNU General Public License v2.0 or later](https://www.gnu.org/licenses/gpl-2.0.html).
