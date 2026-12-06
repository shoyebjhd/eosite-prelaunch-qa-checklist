=== LaunchGate - Pre-Launch QA Checklist ===
Contributors: abdullahalshoyeb
Tags: checklist, qa, core web vitals, technical seo, elementor
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.1.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Zero frontend overhead 15-point pre-launch QA checklist inspecting SEO visibility, autoload cap, HTTPS, PHP 8.1+, cache & Elementor CSS.

== Description ==

**LaunchGate** brings a battle-tested 15-vector WordPress pre-launch audit directly into **Tools -> LaunchGate QA** and WP-CLI (`wp eosite-qa run`) with one-click Markdown handoff reports.

= 15 Pre-Launch Checks Included =

1. Search engine indexing visibility (`blog_public = 1`)
2. `WP_DEBUG_DISPLAY` production safety
3. WordPress 6.6+ `wp_options` autoload payload size vs `450 KB` / `800 KB`
4. Canonical `https://` enforcement (`siteurl` & `home`)
5. Pretty permalink configuration
6. Default WordPress tagline replacement
7. XML-RPC attack surface check
8. Default `admin` username exposure check
9. Active external persistent object cache (`Redis` / `Memcached`)
10. Elementor external CSS print method
11. Missing featured thumbnails across recent pages/posts
12. Named IANA timezone check
13. PHP 8.1+ modern runtime check
14. `wp-content/uploads/.htaccess` PHP execution guard
15. `DISALLOW_FILE_EDIT` lock

== Installation ==

1. Install and activate `launchgate.zip`.
2. Open **Tools -> LaunchGate QA** to review findings and copy your client handoff Markdown report.

== Frequently Asked Questions ==

= Does LaunchGate slow down the public website? =
No. Zero hooks run on frontend page requests; checks run strictly on demand inside **Tools -> LaunchGate QA** or `wp eosite-qa run`.

== Changelog ==

= 1.1.1 =
* Updated to standalone brand `LaunchGate`, aligned `Contributors: abdullahalshoyeb`, and expanded FAQ copy.

= 1.1.0 =
* Expanded from 12 to 15 QA checks, added Markdown handoff summary box, Plugins action link, and prepared `$wpdb` autoload audit.
