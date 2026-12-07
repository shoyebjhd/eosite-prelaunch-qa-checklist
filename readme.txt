=== LaunchGate ===
Contributors: abdullahalshoyeb
Tags: pre-launch checklist, site audit, launch checklist, qa, technical seo
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.3.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

25-point WordPress pre-launch QA checklist with live HTML/mixed-content & sitemap probes, agency sign-off tracker & printable PDF launch certificate.

== Description ==

**LaunchGate** verifies 25 critical WordPress Technical SEO, Performance, Security, Content, and Server Runtime checks plus a live Homepage HTML & Mixed-Content probe, manual 6-point agency sign-off checklist, and printable client Launch Certificate.

### Key Features

* **Launch Readiness Score Ring & Category Health Bars:** Instant visual overview across SEO, Performance, Security, Content, and Server Runtime.
* **Live Homepage DOM & Mixed-Content Probe:** Inspect live HTTP status, `<meta name="description">`, H1 count, and insecure `http://` assets in one click.
* **25 Deterministic Pre-Launch Checks:** Audits search indexing (`blog_public`), HTTPS canonical URLs, permalinks, `/wp-sitemap.xml`, `/robots.txt`, OPcache, autoload KB weight, `DISALLOW_FILE_EDIT`, `/uploads/.htaccess`, and WP-CLI `wp launchgate`.
* **Client Launch Certificate Export:** Copy Markdown handoff notes or print cleanly to PDF directly inside `wp-admin`.

== Installation ==

1. Upload `launchgate.zip` via **Plugins -> Add New -> Upload Plugin** and activate.
2. Open **Tools -> LaunchGate QA** before launching staging sites to production.

== Changelog ==

= 2.3.1 =
* Localized runtime check messages with translator comments, sanitized manual POST checkboxes cleanly, and added uninstall cleanup.

= 2.3.0 =
* Added 1-click Export Audit JSON button for automated CI/agency launch pipelines.

= 2.2.0 =
* Added WP-Admin mobile & tablet responsiveness (`<= 782px`) across hero, category bars, and manual QA grid.

= 2.1.0 =
* Added Live Homepage DOM & Mixed-Content Probe button inside LaunchGate Flight Deck checking meta descriptions, H1 count, and http:// leaks.

= 2.0.0 =
* Expanded to 25 automated checks with live sitemap/robots probes, visual score ring, manual agency sign-off, and print PDF support.
