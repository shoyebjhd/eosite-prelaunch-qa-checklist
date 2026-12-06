=== LaunchGate - 15-Point Pre-Launch QA Checklist ===
Contributors: abdullahalshoyeb
Tags: qa, launch-checklist, core-web-vitals, technical-seo, elementor
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Zero frontend overhead pre-launch QA checklist executing 15 deterministic SEO, CWV, security & Elementor readiness checks inside Tools -> Pre-Launch QA.

== Description ==

**LaunchGate - 15-Point Pre-Launch QA Checklist** brings a 15-vector technical agency go-live checklist into **Tools -> Pre-Launch QA** (with copy-paste Markdown client handoff summary) and WP-CLI (`wp eosite-qa run`).

= Key Checks Included =

1. Search engine indexing visibility (`blog_public`)
2. `WP_DEBUG_DISPLAY` production guard
3. WordPress 6.6+ `wp_options` autoload payload size vs `450 KB` / `800 KB`
4. Canonical `https://` enforcement (`siteurl` & `home`)
5. SEO-friendly permalink structure
6. Default tagline replacement
7. XML-RPC exposure filter check
8. Default `admin` username absence
9. Active external object cache check (`Redis` / `Memcached`)
10. Elementor external CSS print method
11. Missing featured thumbnails across recent pages/posts
12. Named IANA timezone setting
13. PHP 8.1+ runtime verification
14. `wp-content/uploads/.htaccess` PHP execution guard
15. `DISALLOW_FILE_EDIT` theme/plugin editor lock

== Installation ==

1. Upload `eosite-prelaunch-qa-checklist` to `/wp-content/plugins/` or install the `.zip` via **Plugins -> Add New**.
2. Activate and visit **Tools -> Pre-Launch QA**.

== Frequently Asked Questions ==

= Does this plugin add any scripts, styles, or database queries to the public frontend? =
No. All 15 checks run exclusively on demand when opening **Tools -> Pre-Launch QA** or calling `wp eosite-qa run`.

= Can I export QA findings for client handoff? =
Yes. Scroll below the table in **Tools -> Pre-Launch QA** to copy the ready-made Markdown audit summary.

== Changelog ==

= 1.1.1 =
* WordPress.org branding & Plugin Check compliance update.

= 1.1.0 =
* Expanded from 12 to 15 QA checks (PHP 8.1+ runtime, uploads guard, `DISALLOW_FILE_EDIT`), added Markdown handoff export, Plugins list action link, and WordPress.org Plugin Check hardening.

= 1.0.0 =
* Initial release with 12 read-only agency QA checks and WP-CLI `wp eosite-qa run`.

