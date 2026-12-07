<?php
/**
 * Plugin Name:       LaunchGate
 * Plugin URI:        https://eosite.com/open-source/
 * Description:       Visual 25-point pre-launch production flight deck across Technical SEO, Performance, Security, Content & Server Runtime — plus live robots.txt/sitemap HTTP probes, expandable fix guidance, persistent 6-point manual agency QA sign-off, Printable PDF/Markdown Launch Certificate, and WP-CLI runner.
 * Version:           2.3.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Abdullah Al Shoyeb
 * Author URI:        https://eosite.com/about/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       launchgate
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'EOSITE_PRELAUNCH_QA_VER', '2.3.1' );
define( 'LGATE_URL', plugin_dir_url( __FILE__ ) );
define( 'LGATE_MANUAL_OPT', 'lgate_manual_qa_signoff' );

/**
 * Add direct QA Runner link in Plugins screen.
 *
 * @param array<int, string> $links Plugin action links.
 * @return array<int, string>
 */
function eosite_prelaunch_qa_action_links( $links ) {
	array_unshift(
		$links,
		sprintf(
			'<a href="%s">%s</a>',
			esc_url( admin_url( 'tools.php?page=eosite-prelaunch-qa' ) ),
			esc_html__( 'LaunchGate Flight Deck', 'launchgate' )
		)
	);
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'eosite_prelaunch_qa_action_links' );

/**
 * Evaluate 25 deterministic WordPress pre-launch QA vectors across 5 categories.
 *
 * @return array<int, array<string, string>>
 */
function eosite_prelaunch_qa_run_checks() {
	global $wpdb;
	$checks = array();

	// 1. Search Engine Visibility
	$pub      = (string) get_option( 'blog_public', '1' );
	$checks[] = array(
		'id'     => '01',
		'cat'    => 'SEO',
		'label'  => __( 'Search Engine Indexing (blog_public)', 'launchgate' ),
		'status' => '1' === $pub ? 'PASS' : 'FAIL',
		'detail' => '1' === $pub ? __( 'Visible to search crawlers (blog_public = 1).', 'launchgate' ) : __( 'BLOCKED: "Discourage search engines" is checked!', 'launchgate' ),
		'fix'    => __( 'Go to Settings -> Reading and uncheck "Discourage search engines from indexing this site".', 'launchgate' ),
	);

	// 2. HTTPS Canonical URLs
	$siteurl  = (string) get_option( 'siteurl', '' );
	$home     = (string) get_option( 'home', '' );
	$https_ok = 0 === stripos( $siteurl, 'https://' ) && 0 === stripos( $home, 'https://' );
	$checks[] = array(
		'id'     => '02',
		'cat'    => 'Security',
		'label'  => __( 'HTTPS Canonical URLs', 'launchgate' ),
		'status' => $https_ok ? 'PASS' : 'FAIL',
		'detail' => $https_ok ? __( 'Both siteurl and home enforce HTTPS.', 'launchgate' ) : __( 'Mixed or plain HTTP canonical URL detected.', 'launchgate' ),
		'fix'    => __( 'Update WordPress Address & Site Address in Settings -> General to https://.', 'launchgate' ),
	);

	// 3. Pretty Permalinks
	$perma    = (string) get_option( 'permalink_structure', '' );
	$checks[] = array(
		'id'     => '03',
		'cat'    => 'SEO',
		'label'  => __( 'SEO-Friendly Permalinks', 'launchgate' ),
		'status' => '' !== $perma ? 'PASS' : 'FAIL',
		'detail' => '' !== $perma ? __( 'Structure: ', 'launchgate' ) . $perma : __( 'Plain ?p=123 permalinks active.', 'launchgate' ),
		'fix'    => __( 'Select Post name (/%postname%/) inside Settings -> Permalinks.', 'launchgate' ),
	);

	// 4. Privacy Policy Page Published
	$priv_id  = (int) get_option( 'wp_page_for_privacy_policy', 0 );
	$priv_ok  = $priv_id > 0 && 'publish' === get_post_status( $priv_id );
	$checks[] = array(
		'id'     => '04',
		'cat'    => 'SEO',
		'label'  => __( 'Published Privacy Policy Page', 'launchgate' ),
		'status' => $priv_ok ? 'PASS' : 'WARN',
		'detail' => $priv_ok ? __( 'Privacy Policy page is assigned and published.', 'launchgate' ) : __( 'No published Privacy Policy assigned under Settings -> Privacy.', 'launchgate' ),
		'fix'    => __( 'Assign and publish a GDPR Privacy Policy page in Settings -> Privacy.', 'launchgate' ),
	);

	// 5. XML Sitemap Reachability
	$sitemap_url = home_url( '/wp-sitemap.xml' );
	$sm_res      = wp_remote_head( $sitemap_url, array( 'timeout' => 5 ) );
	$sm_code     = is_wp_error( $sm_res ) ? 0 : (int) wp_remote_retrieve_response_code( $sm_res );
	$checks[]    = array(
		'id'     => '05',
		'cat'    => 'SEO',
		'label'  => __( 'XML Sitemap Endpoint Accessible', 'launchgate' ),
		'status' => ( $sm_code >= 200 && $sm_code < 400 ) ? 'PASS' : 'WARN',
		'detail' => sprintf( 'GET /wp-sitemap.xml -> HTTP %d', $sm_code ),
		'fix'    => __( 'Verify permalink flush or SEOPress/Yoast XML sitemap rewrite rules.', 'launchgate' ),
	);

	// 6. robots.txt Reachability
	$rb_res   = wp_remote_get( home_url( '/robots.txt' ), array( 'timeout' => 5 ) );
	$rb_code  = is_wp_error( $rb_res ) ? 0 : (int) wp_remote_retrieve_response_code( $rb_res );
	$rb_body  = is_wp_error( $rb_res ) ? '' : (string) wp_remote_retrieve_body( $rb_res );
	$rb_block = false !== stripos( $rb_body, "Disallow: /\n" ) || preg_match( '/Disallow:\s*\/\s*$/m', $rb_body );
	$checks[] = array(
		'id'     => '06',
		'cat'    => 'SEO',
		'label'  => __( 'robots.txt Crawlability Check', 'launchgate' ),
		'status' => ( 200 === $rb_code && ! $rb_block ) ? 'PASS' : 'WARN',
		'detail' => ( 200 === $rb_code && ! $rb_block ) ? __( 'robots.txt responds HTTP 200 without global Disallow: /.', 'launchgate' ) : __( 'Verify robots.txt status or remove root Disallow rule.', 'launchgate' ),
		'fix'    => __( 'Inspect /robots.txt to ensure public assets and posts are crawlable.', 'launchgate' ),
	);

	// 7. Default Tagline Replaced
	$tagline            = (string) get_option( 'blogdescription', '' );
	$is_default_tagline = false !== stripos( $tagline, 'Just another WordPress site' );
	$checks[]           = array(
		'id'     => '07',
		'cat'    => 'SEO',
		'label'  => __( 'Default WordPress Tagline Cleared', 'launchgate' ),
		'status' => ! $is_default_tagline ? 'PASS' : 'WARN',
		'detail' => ! $is_default_tagline ? __( 'Custom brand tagline set.', 'launchgate' ) : __( 'Still contains default "Just another WordPress site".', 'launchgate' ),
		'fix'    => __( 'Replace default tagline inside Settings -> General.', 'launchgate' ),
	);

	// 8. wp_options Autoload Budget
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$autoload_bytes = (int) $wpdb->get_var( "SELECT COALESCE(SUM(LENGTH(option_value)), 0) FROM {$wpdb->options} WHERE autoload IN ('yes', 'on', 'auto', 'auto-on')" );
	$autoload_kb    = round( $autoload_bytes / 1024, 1 );
	$checks[]       = array(
		'id'     => '08',
		'cat'    => 'Performance',
		'label'  => __( 'wp_options Autoload Size', 'launchgate' ),
		'status' => $autoload_kb <= 450 ? 'PASS' : ( $autoload_kb <= 800 ? 'WARN' : 'FAIL' ),
		/* translators: %s: Total autoload option size in kilobytes. */
		'detail' => sprintf( __( '%s KB loaded globally (ideal < 450 KB; WP cap 800 KB).', 'launchgate' ), $autoload_kb ),
		'fix'    => __( 'Use Autoload Sentinel to inspect top bloated keys and set non-critical options to off.', 'launchgate' ),
	);

	// 9. Persistent Object Cache
	$has_obj_cache = wp_using_ext_object_cache();
	$checks[]      = array(
		'id'     => '09',
		'cat'    => 'Performance',
		'label'  => __( 'Persistent Object Cache (Redis/Memcached)', 'launchgate' ),
		'status' => $has_obj_cache ? 'PASS' : 'WARN',
		'detail' => $has_obj_cache ? __( 'External object cache active.', 'launchgate' ) : __( 'Uncached SQL option lookups on every request.', 'launchgate' ),
		'fix'    => __( 'Enable Redis Object Cache or LiteSpeed Memcached on your host.', 'launchgate' ),
	);

	// 10. PHP 8.1+ Runtime
	$php_ok   = version_compare( PHP_VERSION, '8.1.0', '>=' );
	$checks[] = array(
		'id'     => '10',
		'cat'    => 'Runtime',
		'label'  => __( 'PHP 8.1+ Production Runtime', 'launchgate' ),
		'status' => $php_ok ? 'PASS' : 'WARN',
		'detail' => 'PHP ' . PHP_VERSION,
		'fix'    => __( 'Switch PHP to 8.2 or 8.3 in your hosting panel for 20-35% faster TTFB.', 'launchgate' ),
	);

	// 11. PHP OPcache Enabled
	$opcache  = function_exists( 'opcache_get_status' ) && is_array( @opcache_get_status( false ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	$checks[] = array(
		'id'     => '11',
		'cat'    => 'Runtime',
		'label'  => __( 'PHP OPcache Active', 'launchgate' ),
		'status' => $opcache ? 'PASS' : 'WARN',
		'detail' => $opcache ? __( 'OPcache bytecode caching enabled.', 'launchgate' ) : __( 'OPcache not reported active via PHP API.', 'launchgate' ),
		'fix'    => __( 'Enable opcache.enable=1 in php.ini for zero-recompile PHP speed.', 'launchgate' ),
	);

	// 12. WP Memory Limit >= 256M
	$mem_bytes = wp_convert_hr_to_bytes( WP_MEMORY_LIMIT );
	$mem_ok    = $mem_bytes >= 268435456;
	$checks[]  = array(
		'id'     => '12',
		'cat'    => 'Runtime',
		'label'  => __( 'WordPress Memory Limit (>= 256M)', 'launchgate' ),
		'status' => $mem_ok ? 'PASS' : 'WARN',
		'detail' => 'WP_MEMORY_LIMIT: ' . WP_MEMORY_LIMIT,
		'fix'    => __( 'Add define( \'WP_MEMORY_LIMIT\', \'256M\' ); in wp-config.php.', 'launchgate' ),
	);

	// 13. WP_DEBUG_DISPLAY Disabled
	$dbg_disp = defined( 'WP_DEBUG_DISPLAY' ) && WP_DEBUG_DISPLAY;
	$checks[] = array(
		'id'     => '13',
		'cat'    => 'Security',
		'label'  => __( 'WP_DEBUG_DISPLAY Disabled', 'launchgate' ),
		'status' => ! $dbg_disp ? 'PASS' : 'FAIL',
		'detail' => ! $dbg_disp ? __( 'Frontend PHP notices hidden.', 'launchgate' ) : __( 'WP_DEBUG_DISPLAY is true in production!', 'launchgate' ),
		'fix'    => __( 'Set define( \'WP_DEBUG_DISPLAY\', false ); in wp-config.php.', 'launchgate' ),
	);

	// 14. DISALLOW_FILE_EDIT
	$no_file_edit = defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT;
	$checks[]     = array(
		'id'     => '14',
		'cat'    => 'Security',
		'label'  => __( 'Dashboard File Editor Locked', 'launchgate' ),
		'status' => $no_file_edit ? 'PASS' : 'WARN',
		'detail' => $no_file_edit ? __( 'DISALLOW_FILE_EDIT is true.', 'launchgate' ) : __( 'WP Theme/Plugin PHP editor enabled in wp-admin.', 'launchgate' ),
		'fix'    => __( 'Add define( \'DISALLOW_FILE_EDIT\', true ); in wp-config.php.', 'launchgate' ),
	);

	// 15. Database Table Prefix Not Default wp_
	$pfx_ok   = 'wp_' !== $wpdb->prefix;
	$checks[] = array(
		'id'     => '15',
		'cat'    => 'Security',
		'label'  => __( 'Non-Default Database Prefix', 'launchgate' ),
		'status' => $pfx_ok ? 'PASS' : 'WARN',
		'detail' => 'Table prefix: ' . $wpdb->prefix,
		'fix'    => __( 'Consider a custom table prefix on new builds to reduce automated SQL injection predictability.', 'launchgate' ),
	);

	// 16. Default "admin" Login Account Absent
	$admin_user = get_user_by( 'login', 'admin' );
	$checks[]   = array(
		'id'     => '16',
		'cat'    => 'Security',
		'label'  => __( 'Default "admin" Account Absent', 'launchgate' ),
		'status' => ! $admin_user ? 'PASS' : 'WARN',
		'detail' => ! $admin_user ? __( 'No username "admin" found.', 'launchgate' ) : __( 'Legacy username "admin" exists.', 'launchgate' ),
		'fix'    => __( 'Create a unique administrator account and remove legacy "admin".', 'launchgate' ),
	);

	// 17. Uploads Folder .htaccess Lock
	$uploads_dir     = wp_upload_dir();
	$uploads_ht      = trailingslashit( (string) ( $uploads_dir['basedir'] ?? '' ) ) . '.htaccess';
	$uploads_guarded = ( '' !== $uploads_ht && file_exists( $uploads_ht ) );
	$checks[]        = array(
		'id'     => '17',
		'cat'    => 'Security',
		'label'  => __( 'Uploads PHP Execution Guard (.htaccess)', 'launchgate' ),
		'status' => $uploads_guarded ? 'PASS' : 'WARN',
		'detail' => $uploads_guarded ? __( '.htaccess present in uploads.', 'launchgate' ) : __( 'No .htaccess inside wp-content/uploads.', 'launchgate' ),
		'fix'    => __( 'Use Bastion Shield to write the .htaccess PHP execution lock cleanly.', 'launchgate' ),
	);

	// 18. XML-RPC Exposure
	$xmlrpc_enabled = (bool) apply_filters( 'xmlrpc_enabled', true );
	$checks[]       = array(
		'id'     => '18',
		'cat'    => 'Security',
		'label'  => __( 'XML-RPC Attack Surface Blocked', 'launchgate' ),
		'status' => ! $xmlrpc_enabled ? 'PASS' : 'WARN',
		'detail' => ! $xmlrpc_enabled ? __( 'XML-RPC filter disabled.', 'launchgate' ) : __( 'XML-RPC enabled via PHP filter.', 'launchgate' ),
		'fix'    => __( 'Disable XML-RPC in Autoload Sentinel or Bastion Shield.', 'launchgate' ),
	);

	// 19. Elementor External CSS Print Method
	$elem_css    = (string) get_option( 'elementor_css_print_method', 'external' );
	$elem_active = defined( 'ELEMENTOR_VERSION' );
	$checks[]    = array(
		'id'     => '19',
		'cat'    => 'Performance',
		'label'  => __( 'Elementor CSS Print Method', 'launchgate' ),
		'status' => ( ! $elem_active || 'external' === $elem_css ) ? 'PASS' : 'WARN',
		'detail' => ! $elem_active ? __( 'Elementor not active (clean markup).', 'launchgate' ) : ( 'Method: ' . $elem_css ),
		'fix'    => __( 'Set Elementor -> Settings -> Performance -> CSS Print Method to External File.', 'launchgate' ),
	);

	// 20. Site Icon / Favicon Set
	$has_icon = has_site_icon() || '' !== (string) get_option( 'site_icon', '' );
	$checks[] = array(
		'id'     => '20',
		'cat'    => 'Content',
		'label'  => __( 'Site Icon / Favicon Configured', 'launchgate' ),
		'status' => $has_icon ? 'PASS' : 'WARN',
		'detail' => $has_icon ? __( 'Site Icon assigned cleanly.', 'launchgate' ) : __( 'No WordPress Site Icon set (check theme SVG/favicon fallback).', 'launchgate' ),
		'fix'    => __( 'Upload a 512x512 square PNG under Settings -> General -> Site Icon.', 'launchgate' ),
	);

	// 21. Sample "Hello world!" Filler Post Removed
	$hello    = get_page_by_path( 'hello-world', OBJECT, 'post' );
	$hello_ok = ! ( $hello && 'publish' === $hello->post_status );
	$checks[] = array(
		'id'     => '21',
		'cat'    => 'Content',
		'label'  => __( 'Sample "Hello world!" Post Removed', 'launchgate' ),
		'status' => $hello_ok ? 'PASS' : 'WARN',
		'detail' => $hello_ok ? __( 'No published Hello World filler post.', 'launchgate' ) : __( 'Default Hello World post is still published!', 'launchgate' ),
		'fix'    => __( 'Trash or delete the default "Hello world!" post before launch.', 'launchgate' ),
	);

	// 22. Featured Images on Latest 20 Posts
	$missing_thumbs = 0;
	$recent         = get_posts(
		array(
			'post_type'      => array( 'post', 'page' ),
			'post_status'    => 'publish',
			'posts_per_page' => 20,
			'no_found_rows'  => true,
		)
	);
	foreach ( $recent as $item ) {
		if ( ! has_post_thumbnail( $item->ID ) ) {
			$missing_thumbs++;
		}
	}
	$checks[] = array(
		'id'     => '22',
		'cat'    => 'Content',
		'label'  => __( 'Featured Images on Recent Pages/Posts', 'launchgate' ),
		'status' => 0 === $missing_thumbs ? 'PASS' : 'WARN',
		'detail' => 0 === $missing_thumbs ? __( 'All sampled posts/pages declare thumbnails.', 'launchgate' ) : sprintf( '%d of %d lack thumbnails.', $missing_thumbs, count( $recent ) ),
		'fix'    => __( 'Assign 1200x630 featured images for Open Graph & clean cards.', 'launchgate' ),
	);

	// 23. Inactive Themes Bloat (<= 2)
	$themes_count = count( wp_get_themes() );
	$checks[]     = array(
		'id'     => '23',
		'cat'    => 'Runtime',
		'label'  => __( 'Unused Themes Kept Minimal (<= 3)', 'launchgate' ),
		'status' => $themes_count <= 3 ? 'PASS' : 'WARN',
		/* translators: %d: Count of installed WordPress themes. */
		'detail' => sprintf( __( '%d installed themes detected.', 'launchgate' ), $themes_count ),
		'fix'    => __( 'Remove unused third-party themes keeping only active theme + 1 default fallback.', 'launchgate' ),
	);

	// 24. Post Revisions & Auto-Draft Bloat
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	$rev_count = (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'revision'" );
	$checks[]  = array(
		'id'     => '24',
		'cat'    => 'Performance',
		'label'  => __( 'Post Revisions Footprint (< 500)', 'launchgate' ),
		'status' => $rev_count < 500 ? 'PASS' : 'WARN',
		/* translators: %d: Number of stored post revision rows. */
		'detail' => sprintf( __( '%d stored post revisions.', 'launchgate' ), $rev_count ),
		'fix'    => __( 'Limit WP_POST_REVISIONS to 5 in wp-config.php.', 'launchgate' ),
	);

	// 25. Named Timezone & Local WebP/AVIF Codec Support
	$tz       = (string) get_option( 'timezone_string', '' );
	$img_ok   = function_exists( 'imagewebp' ) || class_exists( 'Imagick' );
	$checks[] = array(
		'id'     => '25',
		'cat'    => 'Content',
		'label'  => __( 'Timezone & WebP Image Codec Ready', 'launchgate' ),
		'status' => ( '' !== $tz && $img_ok ) ? 'PASS' : 'WARN',
		'detail' => ( '' !== $tz ? $tz : 'UTC offset' ) . ( $img_ok ? ' | Next-gen WebP/Imagick ready' : ' | No WebP codec' ),
		'fix'    => __( 'Set a named city timezone in Settings -> General (e.g. Europe/Dublin).', 'launchgate' ),
	);

	return $checks;
}

/**
 * Register Tools -> LaunchGate Flight Deck and enqueue CSS/JS cleanly.
 */
add_action(
	'admin_menu',
	static function () {
		add_management_page(
			__( 'LaunchGate Flight Deck', 'launchgate' ),
			__( 'LaunchGate QA', 'launchgate' ),
			'manage_options',
			'eosite-prelaunch-qa',
			'eosite_prelaunch_qa_render_admin'
		);
	}
);

add_action(
	'admin_enqueue_scripts',
	static function ( $hook ) {
		if ( 'tools_page_eosite-prelaunch-qa' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'lgate-admin', LGATE_URL . 'assets/admin.css', array(), EOSITE_PRELAUNCH_QA_VER );
		wp_enqueue_script( 'lgate-admin', LGATE_URL . 'assets/admin.js', array(), EOSITE_PRELAUNCH_QA_VER, true );
		wp_localize_script(
			'lgate-admin',
			'LGATE_DATA',
			array(
				'copied' => __( 'Client Launch Certificate Markdown copied!', 'launchgate' ),
			)
		);
	}
);

/**
 * Render Tools -> LaunchGate Visual Control Tower.
 */
function eosite_prelaunch_qa_render_admin() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$manual_items = array(
		'favicon_og'    => __( 'Social Open Graph (1200x630) & Twitter card previews verified', 'launchgate' ),
		'forms_smtp'    => __( 'All contact, newsletter & checkout transactional emails verified', 'launchgate' ),
		'analytics_gcm' => __( 'GA4 / Tag Manager & GDPR Consent Mode verified cleanly', 'launchgate' ),
		'redirects_404' => __( 'Legacy URL 301 redirect map & custom 404 page tested', 'launchgate' ),
		'mobile_nav'    => __( 'Mobile (390px) responsive header, menu drawer & tap targets verified', 'launchgate' ),
		'offsite_bak'   => __( 'Automated daily off-site backup & staging restore tested', 'launchgate' ),
	);

	$notice_msg = '';
	if ( isset( $_POST['lgate_save_manual'] ) && check_admin_referer( 'lgate_manual_nonce' ) ) {
		$saved_manual = array();
		$posted_man   = ( isset( $_POST['manual_checks'] ) && is_array( $_POST['manual_checks'] ) ) ? wp_unslash( $_POST['manual_checks'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		foreach ( $manual_items as $mkey => $mlabel ) {
			if ( ! empty( $posted_man[ $mkey ] ) ) {
				$saved_manual[ $mkey ] = 1;
			}
		}
		update_option( LGATE_MANUAL_OPT, $saved_manual, false );
		$notice_msg = __( 'Manual agency sign-off items saved to Launch Certificate.', 'launchgate' );
	}

	$dom_probe = null;
	if ( isset( $_POST['lgate_run_dom_probe'] ) && check_admin_referer( 'lgate_dom_probe_nonce' ) ) {
		$rsp = wp_remote_get( home_url( '/' ), array( 'timeout' => 8, 'redirection' => 3 ) );
		if ( ! is_wp_error( $rsp ) ) {
			$html      = (string) wp_remote_retrieve_body( $rsp );
			$code      = (int) wp_remote_retrieve_response_code( $rsp );
			$has_desc  = (bool) preg_match( '/<meta[^>]+name=["\']description["\'][^>]+content=["\'][^"\']+["\']/i', $html );
			$h1_count  = preg_match_all( '/<h1\b/i', $html );
			$mixed_cnt = is_ssl() ? preg_match_all( '/(?:src|href)=["\']http:\/\/(?!localhost)/i', $html ) : 0;
			$dom_probe = array(
				'code'      => $code,
				'has_desc'  => $has_desc,
				'h1_count'  => (int) $h1_count,
				'mixed_cnt' => (int) $mixed_cnt,
			);
			$notice_msg = __( 'Live Homepage DOM & Mixed-Content probe finished.', 'launchgate' );
		}
	}

	$checked_manual = get_option( LGATE_MANUAL_OPT, array() );
	if ( ! is_array( $checked_manual ) ) {
		$checked_manual = array();
	}

	$results    = eosite_prelaunch_qa_run_checks();
	$pass_cnt   = 0;
	$warn_cnt   = 0;
	$fail_cnt   = 0;
	$cat_stats  = array();
	foreach ( $results as $row ) {
		$c = (string) $row['cat'];
		if ( ! isset( $cat_stats[ $c ] ) ) {
			$cat_stats[ $c ] = array( 'pass' => 0, 'total' => 0 );
		}
		$cat_stats[ $c ]['total']++;
		if ( 'PASS' === $row['status'] ) {
			$pass_cnt++;
			$cat_stats[ $c ]['pass']++;
		} elseif ( 'WARN' === $row['status'] ) {
			$warn_cnt++;
		} else {
			$fail_cnt++;
		}
	}

	$score     = (int) round( ( $pass_cnt / max( 1, count( $results ) ) ) * 100 );
	$ring_dash = round( ( $score / 100 ) * 251.3, 1 );
	$tone      = ( 0 === $fail_cnt && $score >= 80 ) ? 'good' : ( $fail_cnt > 0 ? 'crit' : 'warn' );

	$md_lines = array(
		'# LaunchGate Pre-Launch Certificate: ' . home_url( '/' ),
		sprintf( 'Automated Score: %d%% (%d PASS / %d WARN / %d FAIL) — %s UTC', $score, $pass_cnt, $warn_cnt, $fail_cnt, gmdate( 'Y-m-d H:i' ) ),
		'',
		'## Automated 25-Point Checks',
	);
	foreach ( $results as $r ) {
		$md_lines[] = sprintf( '- **[%s]** `%s` (%s) %s: %s', $r['status'], $r['id'], $r['cat'], $r['label'], $r['detail'] );
	}
	$md_lines[] = '';
	$md_lines[] = '## Manual Agency Sign-Off';
	foreach ( $manual_items as $mk => $ml ) {
		$md_lines[] = ( ! empty( $checked_manual[ $mk ] ) ? '- [x] ' : '- [ ] ' ) . $ml;
	}
	$markdown_report = implode( "\n", $md_lines );
	?>
	<div class="wrap lg-studio">
		<div class="lg-toast <?php echo '' !== $notice_msg ? 'is-visible' : ''; ?>" id="lg-toast" role="status"><?php echo esc_html( $notice_msg ); ?></div>

		<div class="lg-hero">
			<div>
				<div class="lg-kicker">
					<span class="lg-dot"></span>
					<?php esc_html_e( 'PRE-LAUNCH QA CONTROL TOWER', 'launchgate' ); ?>
					<span class="lg-ver">v<?php echo esc_html( EOSITE_PRELAUNCH_QA_VER ); ?></span>
				</div>
				<h1><?php esc_html_e( 'LaunchGate 25-Point Flight Deck', 'launchgate' ); ?></h1>
				<p><?php esc_html_e( 'Deterministic SEO, Performance, Security, Content & Server checks plus manual sign-off tracking and print-ready Client Launch Certificates.', 'launchgate' ); ?></p>
			</div>
			<div class="lg-hero-actions">
				<form method="post" action="" style="display:inline;">
					<?php wp_nonce_field( 'lgate_dom_probe_nonce' ); ?>
					<button type="submit" name="lgate_run_dom_probe" class="lg-btn lg-btn-ghost"><?php esc_html_e( 'Probe Live HTML & SSL', 'launchgate' ); ?></button>
				</form>
				<button type="button" id="lg-copy-md" class="lg-btn lg-btn-primary" data-md="<?php echo esc_attr( $markdown_report ); ?>"><?php esc_html_e( 'Copy Certificate Markdown', 'launchgate' ); ?></button>
				<button type="button" id="lg-export-json" class="lg-btn lg-btn-ghost" data-json="<?php echo esc_attr( (string) wp_json_encode( $results, JSON_PRETTY_PRINT ) ); ?>"><?php esc_html_e( 'Export JSON', 'launchgate' ); ?></button>
				<button type="button" id="lg-print-cert" class="lg-btn lg-btn-ghost"><?php esc_html_e( 'Print / Save PDF', 'launchgate' ); ?></button>
			</div>
		</div>

		<?php if ( is_array( $dom_probe ) ) : ?>
			<div class="lg-panel" style="margin-bottom:14px;">
				<h2><?php esc_html_e( 'Live Homepage HTML, Meta & Mixed-Content Probe', 'launchgate' ); ?></h2>
				<p style="margin:6px 0 0;">
					<strong><?php esc_html_e( 'HTTP:', 'launchgate' ); ?></strong> <?php echo esc_html( (string) $dom_probe['code'] ); ?> &bull;
					<strong><?php esc_html_e( 'Meta Description:', 'launchgate' ); ?></strong> <?php echo $dom_probe['has_desc'] ? esc_html__( 'Present', 'launchgate' ) : esc_html__( 'Missing', 'launchgate' ); ?> &bull;
					<strong><?php esc_html_e( 'H1 Count:', 'launchgate' ); ?></strong> <?php echo esc_html( (string) $dom_probe['h1_count'] ); ?> &bull;
					<strong><?php esc_html_e( 'Insecure http:// Assets:', 'launchgate' ); ?></strong> <?php echo esc_html( (string) $dom_probe['mixed_cnt'] ); ?>
				</p>
			</div>
		<?php endif; ?>

		<div class="lg-kpi-grid">
			<div class="lg-card lg-gauge-card lg-tone-<?php echo esc_attr( $tone ); ?>">
				<svg class="lg-ring" viewBox="0 0 100 100" aria-hidden="true">
					<circle class="lg-ring-bg" cx="50" cy="50" r="40"></circle>
					<circle class="lg-ring-fg" cx="50" cy="50" r="40" stroke-dasharray="<?php echo esc_attr( $ring_dash . ' 251.3' ); ?>"></circle>
				</svg>
				<div>
					<div class="lg-kpi-lbl"><?php esc_html_e( 'Launch Readiness', 'launchgate' ); ?></div>
					<div class="lg-kpi-val"><?php echo esc_html( (string) $score ); ?><span>%</span></div>
					<div class="lg-kpi-sub"><?php echo esc_html( $pass_cnt . ' PASS / ' . $warn_cnt . ' WARN / ' . $fail_cnt . ' FAIL' ); ?></div>
				</div>
			</div>

			<div class="lg-card lg-cats-card">
				<div class="lg-kpi-lbl"><?php esc_html_e( 'Category Health Bars', 'launchgate' ); ?></div>
				<?php foreach ( $cat_stats as $cname => $cs ) :
					$pct = (int) round( ( $cs['pass'] / max( 1, $cs['total'] ) ) * 100 );
					?>
					<div class="lg-cat-row">
						<span><?php echo esc_html( $cname ); ?> (<?php echo esc_html( $cs['pass'] . '/' . $cs['total'] ); ?>)</span>
						<div class="lg-bar"><div class="lg-bar-fill" style="width:<?php echo esc_attr( (string) $pct ); ?>%;"></div></div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

		<div class="lg-filters">
			<button type="button" class="lg-filter is-active" data-status="ALL"><?php esc_html_e( 'All 25 Checks', 'launchgate' ); ?></button>
			<button type="button" class="lg-filter" data-status="FAIL"><?php esc_html_e( 'Failures', 'launchgate' ); ?> (<?php echo esc_html( (string) $fail_cnt ); ?>)</button>
			<button type="button" class="lg-filter" data-status="WARN"><?php esc_html_e( 'Warnings', 'launchgate' ); ?> (<?php echo esc_html( (string) $warn_cnt ); ?>)</button>
			<button type="button" class="lg-filter" data-status="PASS"><?php esc_html_e( 'Passed', 'launchgate' ); ?> (<?php echo esc_html( (string) $pass_cnt ); ?>)</button>
		</div>

		<div class="lg-panel">
			<div class="lg-table-wrap">
				<table class="lg-table" id="lg-checks-table">
					<thead><tr><th>#</th><th><?php esc_html_e( 'Category', 'launchgate' ); ?></th><th><?php esc_html_e( 'Flight Check', 'launchgate' ); ?></th><th><?php esc_html_e( 'Status', 'launchgate' ); ?></th><th><?php esc_html_e( 'Result & Remediation', 'launchgate' ); ?></th></tr></thead>
					<tbody>
						<?php foreach ( $results as $row ) : ?>
							<tr data-status="<?php echo esc_attr( $row['status'] ); ?>">
								<td><code><?php echo esc_html( $row['id'] ); ?></code></td>
								<td><span class="lg-pill"><?php echo esc_html( $row['cat'] ); ?></span></td>
								<td><strong><?php echo esc_html( $row['label'] ); ?></strong></td>
								<td><span class="lg-badge lg-st-<?php echo esc_attr( strtolower( $row['status'] ) ); ?>"><?php echo esc_html( $row['status'] ); ?></span></td>
								<td>
									<div><?php echo esc_html( $row['detail'] ); ?></div>
									<?php if ( 'PASS' !== $row['status'] ) : ?>
										<div class="lg-fix-tip"><?php esc_html_e( 'Fix:', 'launchgate' ); ?> <?php echo esc_html( $row['fix'] ); ?></div>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<div class="lg-panel">
			<h2><?php esc_html_e( 'Manual Agency Sign-Off (Saved to Launch Certificate)', 'launchgate' ); ?></h2>
			<form method="post" action="">
				<?php wp_nonce_field( 'lgate_manual_nonce' ); ?>
				<div class="lg-manual-grid">
					<?php foreach ( $manual_items as $mkey => $mlabel ) : ?>
						<label class="lg-manual-item">
							<input type="checkbox" name="manual_checks[<?php echo esc_attr( $mkey ); ?>]" value="1" <?php checked( 1, ! empty( $checked_manual[ $mkey ] ) ? 1 : 0 ); ?>>
							<span><?php echo esc_html( $mlabel ); ?></span>
						</label>
					<?php endforeach; ?>
				</div>
				<p><button type="submit" name="lgate_save_manual" class="lg-btn lg-btn-primary"><?php esc_html_e( 'Save Sign-Off Status', 'launchgate' ); ?></button></p>
			</form>
		</div>
	</div>
	<?php
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'launchgate',
		static function ( $args, $assoc_args ) {
			$rows   = eosite_prelaunch_qa_run_checks();
			$format = $assoc_args['format'] ?? 'table';
			WP_CLI\Utils\format_items( $format, $rows, array( 'id', 'cat', 'label', 'status', 'detail' ) );
		}
	);
}
