=== LaunchGate ===
Contributors: abdullahalshoyeb
Tags: checklist, pre-launch, qa, site health, seo audit
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Visual 25-point WordPress pre-launch QA flight deck with live HTTP probes, fix guidance, manual agency sign-off & printable Launch Certificate.

== Description ==

**LaunchGate** verifies 25 critical WordPress SEO, Performance, Security, Content, and Server Runtime checks plus a persistent 6-point manual sign-off list and printable client Launch Certificate.

= Key Features =

* **Launch Readiness Score Ring & Category Bars:** Instant visual readiness overview across SEO, Performance, Security, Content, and Server Runtime.
* **25 Deterministic Checks + Live HTTP Probes:** Verifies `blog_public`, HTTPS, permalinks, Privacy Policy, `/wp-sitemap.xml`, `/robots.txt`, autoload KB, OPcache, `WP_MEMORY_LIMIT`, `DISALLOW_FILE_EDIT`, `WP_DEBUG_DISPLAY`, uploads `.htaccess`, XML-RPC, default `admin` user, table prefix, and more.
* **Expandable Fix Guidance & Client Launch Certificate:** Copy clean Markdown or print/save a formatted PDF handoff certificate directly from `wp-admin`.

== Installation ==

1. Upload `launchgate.zip` via **Plugins -> Add New -> Upload Plugin** and activate.
2. Open **Tools -> LaunchGate QA** before going live.

== Changelog ==

= 2.0.0 =
* Expanded from 15 to 25 automated checks with live HTTP sitemap/robots probes, visual score ring, category health bars, manual agency sign-off checklist, and print PDF support.
* Fixed text-domain alignment and header compliance for WordPress 7.1.
