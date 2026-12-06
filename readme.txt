=== EOSITE Pre-Launch QA & CWV Auditor ===
Contributors: shoyebjhd
Tags: qa, launch-checklist, core-web-vitals, technical-seo, elementor
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Zero frontend overhead pre-launch QA checklist executing 12 deterministic SEO, CWV, security, and Elementor readiness checks inside Tools -> Pre-Launch QA & WP-CLI.

== Description ==

**EOSITE Pre-Launch QA & CWV Auditor** brings a 12-vector technical agency go-live checklist into **Tools -> Pre-Launch QA** and WP-CLI (`wp eosite-qa run`).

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

== Installation ==

1. Upload `eosite-prelaunch-qa-checklist` to `/wp-content/plugins/` or upload the `.zip` via **Plugins -> Add New**.
2. Activate and visit **Tools -> Pre-Launch QA**.

== Changelog ==

= 1.0.0 =
* Initial release with 12 read-only agency QA checks and WP-CLI `wp eosite-qa run`.
