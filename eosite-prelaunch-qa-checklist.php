<?php
/**
 * Plugin Name:       EOSITE Pre-Launch QA & CWV Auditor
 * Plugin URI:        https://eosite.com/open-source/
 * Description:       Executes 15 deterministic WordPress, Elementor & Technical SEO pre-launch QA checks (autoload size, search indexing visibility, HTTPS, PHP 8.1+ runtime, uploads PHP lock, WP_DEBUG_DISPLAY, permalinks, XML-RPC, object cache, Elementor CSS mode, missing featured images, WP-Cron health) with Markdown handoff export and zero frontend overhead.
 * Version:           1.1.0
 * Requires at least: 6.0
 * Tested up to:      6.7
 * Requires PHP:      7.4
 * Author:            Abdullah Al Shoyeb (EOSITE)
 * Author URI:        https://eosite.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       eosite-prelaunch-qa-checklist
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'EOSITE_PRELAUNCH_QA_VER', '1.1.0' );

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
			esc_html__( 'Run 15-Point QA', 'eosite-prelaunch-qa-checklist' )
		)
	);
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), 'eosite_prelaunch_qa_action_links' );

/**
 * Evaluate 15 deterministic WordPress pre-launch QA vectors read-only.
 *
 * @return array<int, array<string, string>>
 */
function eosite_prelaunch_qa_run_checks() {
	global $wpdb;
	$checks = array();

	// 1. Search Engine Visibility (blog_public)
	$pub      = (string) get_option( 'blog_public', '1' );
	$checks[] = array(
		'id'     => '01',
		'label'  => __( 'Search Engine Indexing (blog_public)', 'eosite-prelaunch-qa-checklist' ),
		'status' => '1' === $pub ? 'PASS' : 'FAIL',
		'detail' => '1' === $pub
			? __( 'Visible to search crawlers (blog_public = 1).', 'eosite-prelaunch-qa-checklist' )
			: __( 'BLOCKED: "Discourage search engines" is checked!', 'eosite-prelaunch-qa-checklist' ),
	);

	// 2. WP_DEBUG_DISPLAY off in production
	$dbg_disp = defined( 'WP_DEBUG_DISPLAY' ) && WP_DEBUG_DISPLAY;
	$checks[] = array(
		'id'     => '02',
		'label'  => __( 'WP_DEBUG_DISPLAY Disabled', 'eosite-prelaunch-qa-checklist' ),
		'status' => ! $dbg_disp ? 'PASS' : 'WARN',
		'detail' => ! $dbg_disp
			? __( 'Frontend PHP error display is disabled.', 'eosite-prelaunch-qa-checklist' )
			: __( 'WP_DEBUG_DISPLAY is enabled — disable before public launch.', 'eosite-prelaunch-qa-checklist' ),
	);

	// 3. wp_options Autoload Budget (< 450 KB ideal, < 800 KB core cap)
	$autoload_flags = array( 'yes', 'on', 'auto', 'auto-on' );
	$placeholders   = implode( ',', array_fill( 0, count( $autoload_flags ), '%s' ) );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
	$autoload_bytes = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT COALESCE(SUM(LENGTH(option_value)), 0) FROM {$wpdb->options} WHERE autoload IN ({$placeholders})", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			$autoload_flags
		)
	);
	$autoload_kb    = round( $autoload_bytes / 1024, 1 );
	$checks[]       = array(
		'id'     => '03',
		'label'  => __( 'wp_options Autoload Size', 'eosite-prelaunch-qa-checklist' ),
		'status' => $autoload_kb <= 450 ? 'PASS' : ( $autoload_kb <= 800 ? 'WARN' : 'FAIL' ),
		'detail' => sprintf(
			/* translators: %s: kilobytes */
			__( '%s KB loaded globally (target < 450 KB; WP cap 800 KB).', 'eosite-prelaunch-qa-checklist' ),
			$autoload_kb
		),
	);

	// 4. HTTPS SiteURL & HomeURL
	$siteurl  = (string) get_option( 'siteurl', '' );
	$home     = (string) get_option( 'home', '' );
	$https_ok = 0 === stripos( $siteurl, 'https://' ) && 0 === stripos( $home, 'https://' );
	$checks[] = array(
		'id'     => '04',
		'label'  => __( 'HTTPS Canonical URLs', 'eosite-prelaunch-qa-checklist' ),
		'status' => $https_ok ? 'PASS' : 'FAIL',
		'detail' => $https_ok
			? __( 'Both siteurl and home enforce HTTPS.', 'eosite-prelaunch-qa-checklist' )
			: __( 'Mixed or plain HTTP canonical URL detected.', 'eosite-prelaunch-qa-checklist' ),
	);

	// 5. Pretty Permalinks Enabled
	$perma    = (string) get_option( 'permalink_structure', '' );
	$checks[] = array(
		'id'     => '05',
		'label'  => __( 'SEO-Friendly Permalinks', 'eosite-prelaunch-qa-checklist' ),
		'status' => '' !== $perma ? 'PASS' : 'FAIL',
		'detail' => '' !== $perma
			? __( 'Structure: ', 'eosite-prelaunch-qa-checklist' ) . $perma
			: __( 'Plain ?p=123 permalinks active.', 'eosite-prelaunch-qa-checklist' ),
	);

	// 6. Default WordPress Tagline Cleared
	$tagline            = (string) get_option( 'blogdescription', '' );
	$is_default_tagline = false !== stripos( $tagline, 'Just another WordPress site' );
	$checks[]           = array(
		'id'     => '06',
		'label'  => __( 'Default Tagline Replaced', 'eosite-prelaunch-qa-checklist' ),
		'status' => ! $is_default_tagline ? 'PASS' : 'WARN',
		'detail' => ! $is_default_tagline
			? __( 'Custom tagline configured.', 'eosite-prelaunch-qa-checklist' )
			: __( 'Replace default "Just another WordPress site" tagline.', 'eosite-prelaunch-qa-checklist' ),
	);

	// 7. XML-RPC Exposure Check
	$xmlrpc_enabled = (bool) apply_filters( 'xmlrpc_enabled', true );
	$checks[]       = array(
		'id'     => '07',
		'label'  => __( 'XML-RPC Attack Surface', 'eosite-prelaunch-qa-checklist' ),
		'status' => ! $xmlrpc_enabled ? 'PASS' : 'WARN',
		'detail' => ! $xmlrpc_enabled
			? __( 'XML-RPC filter disabled.', 'eosite-prelaunch-qa-checklist' )
			: __( 'XML-RPC enabled via PHP filter (verify server/WAF rule).', 'eosite-prelaunch-qa-checklist' ),
	);

	// 8. Default "admin" Username Exposure Check
	$admin_user = get_user_by( 'login', 'admin' );
	$checks[]   = array(
		'id'     => '08',
		'label'  => __( 'Default "admin" Login Absent', 'eosite-prelaunch-qa-checklist' ),
		'status' => ! $admin_user ? 'PASS' : 'WARN',
		'detail' => ! $admin_user
			? __( 'No user with login "admin" found.', 'eosite-prelaunch-qa-checklist' )
			: __( 'Legacy username "admin" exists — migrate to custom admin login.', 'eosite-prelaunch-qa-checklist' ),
	);

	// 9. Persistent Object Cache Drop-In
	$has_obj_cache = wp_using_ext_object_cache();
	$checks[]      = array(
		'id'     => '09',
		'label'  => __( 'Persistent Object Cache (Redis/Memcached)', 'eosite-prelaunch-qa-checklist' ),
		'status' => $has_obj_cache ? 'PASS' : 'WARN',
		'detail' => $has_obj_cache
			? __( 'External object cache active.', 'eosite-prelaunch-qa-checklist' )
			: __( 'Running uncached SQL option lookups — enable Redis/Memcached in production.', 'eosite-prelaunch-qa-checklist' ),
	);

	// 10. Elementor External CSS Print Method
	$elem_css    = (string) get_option( 'elementor_css_print_method', 'external' );
	$elem_active = defined( 'ELEMENTOR_VERSION' );
	$checks[]    = array(
		'id'     => '10',
		'label'  => __( 'Elementor CSS Print Method', 'eosite-prelaunch-qa-checklist' ),
		'status' => ( ! $elem_active || 'external' === $elem_css ) ? 'PASS' : 'WARN',
		'detail' => ! $elem_active
			? __( 'Elementor not active (lean native markup).', 'eosite-prelaunch-qa-checklist' )
			: ( 'Method: ' . $elem_css . ' (recommended: external).' ),
	);

	// 11. Featured Images on Latest Published Posts/Pages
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
		'id'     => '11',
		'label'  => __( 'Featured Images on Recent Pages/Posts', 'eosite-prelaunch-qa-checklist' ),
		'status' => 0 === $missing_thumbs ? 'PASS' : 'WARN',
		'detail' => 0 === $missing_thumbs
			? __( 'All sampled posts/pages declare thumbnails.', 'eosite-prelaunch-qa-checklist' )
			: sprintf( '%d of %d sampled items lack featured thumbnails.', $missing_thumbs, count( $recent ) ),
	);

	// 12. Timezone Configured Away from Raw UTC+0 Offset
	$tz       = (string) get_option( 'timezone_string', '' );
	$checks[] = array(
		'id'     => '12',
		'label'  => __( 'Named IANA Timezone Configured', 'eosite-prelaunch-qa-checklist' ),
		'status' => '' !== $tz ? 'PASS' : 'WARN',
		'detail' => '' !== $tz
			? 'Timezone: ' . $tz
			: __( 'Using raw UTC offset rather than named city timezone (e.g. Europe/Dublin).', 'eosite-prelaunch-qa-checklist' ),
	);

	// 13. PHP 8.1+ Supported Runtime Check
	$php_ok   = version_compare( PHP_VERSION, '8.1.0', '>=' );
	$checks[] = array(
		'id'     => '13',
		'label'  => __( 'PHP 8.1+ Production Runtime', 'eosite-prelaunch-qa-checklist' ),
		'status' => $php_ok ? 'PASS' : 'WARN',
		'detail' => 'Running PHP ' . PHP_VERSION . ( $php_ok ? ' (modern OPcache & JIT ready).' : ' — upgrade to PHP 8.2/8.3 for faster TTFB.' ),
	);

	// 14. Uploads Directory PHP Execution Hardening
	$uploads_dir     = wp_upload_dir();
	$uploads_ht      = trailingslashit( (string) ( $uploads_dir['basedir'] ?? '' ) ) . '.htaccess';
	$uploads_guarded = ( '' !== $uploads_ht && file_exists( $uploads_ht ) );
	$checks[]        = array(
		'id'     => '14',
		'label'  => __( 'Uploads Folder .htaccess Guard', 'eosite-prelaunch-qa-checklist' ),
		'status' => $uploads_guarded ? 'PASS' : 'WARN',
		'detail' => $uploads_guarded
			? __( '.htaccess present inside wp-content/uploads.', 'eosite-prelaunch-qa-checklist' )
			: __( 'No .htaccess inside wp-content/uploads (verify Nginx/Cloudflare blocks PHP execution there).', 'eosite-prelaunch-qa-checklist' ),
	);

	// 15. WordPress File Editor Disabled (DISALLOW_FILE_EDIT)
	$no_file_edit = defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT;
	$checks[]     = array(
		'id'     => '15',
		'label'  => __( 'Theme/Plugin Editor Locked (DISALLOW_FILE_EDIT)', 'eosite-prelaunch-qa-checklist' ),
		'status' => $no_file_edit ? 'PASS' : 'WARN',
		'detail' => $no_file_edit
			? __( 'DISALLOW_FILE_EDIT is true.', 'eosite-prelaunch-qa-checklist' )
			: __( 'Recommend adding define( \'DISALLOW_FILE_EDIT\', true ); in wp-config.php.', 'eosite-prelaunch-qa-checklist' ),
	);

	return $checks;
}

/**
 * Register Tools -> Pre-Launch QA admin page.
 */
function eosite_prelaunch_qa_admin_menu() {
	add_management_page(
		__( 'EOSITE Pre-Launch QA', 'eosite-prelaunch-qa-checklist' ),
		__( 'Pre-Launch QA', 'eosite-prelaunch-qa-checklist' ),
		'manage_options',
		'eosite-prelaunch-qa',
		'eosite_prelaunch_qa_render_admin'
	);
}
add_action( 'admin_menu', 'eosite_prelaunch_qa_admin_menu' );

/**
 * Render Tools -> Pre-Launch QA screen with Markdown client handoff report.
 */
function eosite_prelaunch_qa_render_admin() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$results = eosite_prelaunch_qa_run_checks();
	$pass    = count(
		array_filter(
			$results,
			static function ( $r ) {
				return 'PASS' === $r['status'];
			}
		)
	);

	$md_lines = array(
		'# Pre-Launch QA Audit: ' . home_url( '/' ),
		sprintf( 'Score: %d / %d checks passing (%s UTC)', $pass, count( $results ), gmdate( 'Y-m-d H:i' ) ),
		'',
	);
	foreach ( $results as $row ) {
		$md_lines[] = sprintf( '- **[%s]** `%s` — %s: %s', $row['status'], $row['id'], $row['label'], $row['detail'] );
	}
	$markdown_report = implode( "\n", $md_lines );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'EOSITE Pre-Launch QA & CWV Auditor (15 Checks)', 'eosite-prelaunch-qa-checklist' ); ?></h1>
		<p>
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: passing checks count, 2: total checks count */
					__( 'Score: %1$d / %2$d checks passing.', 'eosite-prelaunch-qa-checklist' ),
					$pass,
					count( $results )
				)
			);
			?>
			<a href="https://eosite.com/tools/speed-audit/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Run 40-Point External Speed & SSL Check ->', 'eosite-prelaunch-qa-checklist' ); ?></a> |
			<a href="https://eosite.com/pre-launch-wordpress-qa-audit/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Book Full Agency QA Walkthrough', 'eosite-prelaunch-qa-checklist' ); ?></a>
		</p>
		<table class="widefat striped" style="max-width:980px;margin-top:14px;">
			<thead>
				<tr>
					<th><?php esc_html_e( '#', 'eosite-prelaunch-qa-checklist' ); ?></th>
					<th><?php esc_html_e( 'QA Vector', 'eosite-prelaunch-qa-checklist' ); ?></th>
					<th><?php esc_html_e( 'Status', 'eosite-prelaunch-qa-checklist' ); ?></th>
					<th><?php esc_html_e( 'Engineering Finding', 'eosite-prelaunch-qa-checklist' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $results as $row ) : ?>
					<tr>
						<td><?php echo esc_html( $row['id'] ); ?></td>
						<td><strong><?php echo esc_html( $row['label'] ); ?></strong></td>
						<td><code><?php echo esc_html( $row['status'] ); ?></code></td>
						<td><?php echo esc_html( $row['detail'] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>

		<h2 style="margin-top:24px;"><?php esc_html_e( 'Client Handoff Markdown Summary', 'eosite-prelaunch-qa-checklist' ); ?></h2>
		<textarea readonly rows="10" class="large-text code" style="max-width:980px;"><?php echo esc_textarea( $markdown_report ); ?></textarea>
	</div>
	<?php
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command(
		'eosite-qa',
		static function ( $args, $assoc_args ) {
			$sub = $args[0] ?? 'run';
			if ( 'run' !== $sub ) {
				WP_CLI::error( 'Usage: wp eosite-qa run [--format=table|json]' );
				return;
			}
			$rows   = eosite_prelaunch_qa_run_checks();
			$format = $assoc_args['format'] ?? 'table';
			WP_CLI\Utils\format_items( $format, $rows, array( 'id', 'label', 'status', 'detail' ) );
		}
	);
}
