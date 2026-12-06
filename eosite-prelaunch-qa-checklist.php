<?php
/**
 * Plugin Name:       EOSITE Pre-Launch QA & CWV Auditor
 * Plugin URI:        https://github.com/shoyebjhd/eosite-prelaunch-qa-checklist
 * Description:       Executes 12 deterministic WordPress, Elementor & Technical SEO pre-launch QA checks (autoload size, search indexing visibility, HTTPS, WP_DEBUG_DISPLAY, permalinks, XML-RPC, object cache, Elementor CSS mode, missing featured images) with zero frontend overhead.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Abdullah Al Shoyeb (EOSITE)
 * Author URI:        https://eosite.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       eosite-prelaunch-qa-checklist
 */

if (!defined('ABSPATH')) {
    exit;
}

define('EOSITE_PRELAUNCH_QA_VER', '1.0.0');

/**
 * Evaluate 12 deterministic WordPress pre-launch QA vectors read-only.
 *
 * @return array<int, array<string, string>>
 */
function eosite_prelaunch_qa_run_checks() {
    global $wpdb;
    $checks = [];

    // 1. Search Engine Visibility (blog_public)
    $pub = (string) get_option('blog_public', '1');
    $checks[] = [
        'id'     => '01',
        'label'  => 'Search Engine Indexing (blog_public)',
        'status' => $pub === '1' ? 'PASS' : 'FAIL',
        'detail' => $pub === '1' ? 'Visible to search crawlers (blog_public = 1).' : 'BLOCKED: "Discourage search engines" is checked!',
    ];

    // 2. WP_DEBUG_DISPLAY off in production
    $dbg_disp = defined('WP_DEBUG_DISPLAY') && WP_DEBUG_DISPLAY;
    $checks[] = [
        'id'     => '02',
        'label'  => 'WP_DEBUG_DISPLAY Disabled',
        'status' => !$dbg_disp ? 'PASS' : 'WARN',
        'detail' => !$dbg_disp ? 'Frontend PHP error display is disabled.' : 'WP_DEBUG_DISPLAY is enabled—disable before public launch.',
    ];

    // 3. wp_options Autoload Budget (< 450 KB ideal, < 800 KB core cap)
    $autoload_bytes = (int) $wpdb->get_var("SELECT SUM(LENGTH(option_value)) FROM {$wpdb->options} WHERE autoload IN ('yes','on','auto','auto-on')");
    $autoload_kb = round($autoload_bytes / 1024, 1);
    $checks[] = [
        'id'     => '03',
        'label'  => 'wp_options Autoload Size',
        'status' => $autoload_kb <= 450 ? 'PASS' : ($autoload_kb <= 800 ? 'WARN' : 'FAIL'),
        'detail' => $autoload_kb . ' KB loaded globally (target < 450 KB; WP cap 800 KB).',
    ];

    // 4. HTTPS SiteURL & HomeURL
    $siteurl = (string) get_option('siteurl', '');
    $home    = (string) get_option('home', '');
    $https_ok = stripos($siteurl, 'https://') === 0 && stripos($home, 'https://') === 0;
    $checks[] = [
        'id'     => '04',
        'label'  => 'HTTPS Canonical URLs',
        'status' => $https_ok ? 'PASS' : 'FAIL',
        'detail' => $https_ok ? 'Both siteurl and home enforce HTTPS.' : 'Mixed or plain HTTP canonical URL detected.',
    ];

    // 5. Pretty Permalinks Enabled
    $perma = (string) get_option('permalink_structure', '');
    $checks[] = [
        'id'     => '05',
        'label'  => 'SEO-Friendly Permalinks',
        'status' => $perma !== '' ? 'PASS' : 'FAIL',
        'detail' => $perma !== '' ? 'Structure: ' . $perma : 'Plain ?p=123 permalinks active.',
    ];

    // 6. Default WordPress Tagline Cleared
    $tagline = (string) get_option('blogdescription', '');
    $is_default_tagline = stripos($tagline, 'Just another WordPress site') !== false;
    $checks[] = [
        'id'     => '06',
        'label'  => 'Default Tagline Replaced',
        'status' => !$is_default_tagline ? 'PASS' : 'WARN',
        'detail' => !$is_default_tagline ? 'Custom tagline configured.' : 'Replace default "Just another WordPress site" tagline.',
    ];

    // 7. XML-RPC Exposure Check
    $xmlrpc_enabled = (bool) apply_filters('xmlrpc_enabled', true);
    $checks[] = [
        'id'     => '07',
        'label'  => 'XML-RPC Attack Surface',
        'status' => !$xmlrpc_enabled ? 'PASS' : 'WARN',
        'detail' => !$xmlrpc_enabled ? 'XML-RPC filter disabled.' : 'XML-RPC appears enabled via PHP filter (verify WAF/server block).',
    ];

    // 8. Default "admin" Username Exposure Check
    $admin_user = get_user_by('login', 'admin');
    $checks[] = [
        'id'     => '08',
        'label'  => 'Default "admin" Login Absent',
        'status' => !$admin_user ? 'PASS' : 'WARN',
        'detail' => !$admin_user ? 'No user with login "admin" found.' : 'Legacy username "admin" exists—rotate login slug.',
    ];

    // 9. Persistent Object Cache Drop-In
    $has_obj_cache = wp_using_ext_object_cache();
    $checks[] = [
        'id'     => '09',
        'label'  => 'Persistent Object Cache (Redis/Memcached)',
        'status' => $has_obj_cache ? 'PASS' : 'WARN',
        'detail' => $has_obj_cache ? 'External object cache active.' : 'Running uncached SQL option lookups—enable Redis/Memcached on production.',
    ];

    // 10. Elementor External CSS Print Method
    $elem_css = (string) get_option('elementor_css_print_method', 'external');
    $elem_active = defined('ELEMENTOR_VERSION');
    $checks[] = [
        'id'     => '10',
        'label'  => 'Elementor CSS Print Method',
        'status' => (!$elem_active || $elem_css === 'external') ? 'PASS' : 'WARN',
        'detail' => !$elem_active ? 'Elementor not active (clean native markup).' : ('Method: ' . $elem_css . ' (recommended: external).'),
    ];

    // 11. Featured Images on Latest Published Posts/Pages
    $missing_thumbs = 0;
    $recent = get_posts(['post_type' => ['post', 'page'], 'post_status' => 'publish', 'posts_per_page' => 20]);
    foreach ($recent as $item) {
        if (!has_post_thumbnail($item->ID)) {
            $missing_thumbs++;
        }
    }
    $checks[] = [
        'id'     => '11',
        'label'  => 'Featured Images on Recent Pages/Posts',
        'status' => $missing_thumbs === 0 ? 'PASS' : 'WARN',
        'detail' => $missing_thumbs === 0 ? 'All sampled posts/pages declare thumbnails.' : ($missing_thumbs . ' of ' . count($recent) . ' sampled items lack featured thumbnails.'),
    ];

    // 12. Timezone Configured Away from Raw UTC+0 Offset
    $tz = (string) get_option('timezone_string', '');
    $checks[] = [
        'id'     => '12',
        'label'  => 'Named IANA Timezone Configured',
        'status' => $tz !== '' ? 'PASS' : 'WARN',
        'detail' => $tz !== '' ? 'Timezone: ' . $tz : 'Using raw UTC offset rather than named city timezone (e.g. Europe/Dublin).',
    ];

    return $checks;
}

add_action('admin_menu', static function () {
    add_management_page(
        __('EOSITE Pre-Launch QA', 'eosite-prelaunch-qa-checklist'),
        __('Pre-Launch QA', 'eosite-prelaunch-qa-checklist'),
        'manage_options',
        'eosite-prelaunch-qa',
        'eosite_prelaunch_qa_render_admin'
    );
});

function eosite_prelaunch_qa_render_admin() {
    if (!current_user_can('manage_options')) {
        return;
    }
    $results = eosite_prelaunch_qa_run_checks();
    $pass = count(array_filter($results, static fn($r) => $r['status'] === 'PASS'));
    ?>
    <div class="wrap">
      <h1><?php esc_html_e('EOSITE Pre-Launch QA & CWV Auditor (12 Checks)', 'eosite-prelaunch-qa-checklist'); ?></h1>
      <p>
        <?php echo esc_html(sprintf('Score: %d / %d checks passing.', $pass, count($results))); ?>
        <a href="https://eosite.com/tools/speed-audit/" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Run 40-Point External Speed & SSL Check ->', 'eosite-prelaunch-qa-checklist'); ?></a> |
        <a href="https://eosite.com/pre-launch-wordpress-qa-audit/" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Book Full Agency QA Walkthrough', 'eosite-prelaunch-qa-checklist'); ?></a>
      </p>
      <table class="widefat striped" style="max-width:960px;margin-top:14px;">
        <thead><tr><th>#</th><th>QA Vector</th><th>Status</th><th>Engineering Finding</th></tr></thead>
        <tbody>
          <?php foreach ($results as $row) : ?>
            <tr>
              <td><?php echo esc_html($row['id']); ?></td>
              <td><strong><?php echo esc_html($row['label']); ?></strong></td>
              <td><code><?php echo esc_html($row['status']); ?></code></td>
              <td><?php echo esc_html($row['detail']); ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php
}

if (defined('WP_CLI') && WP_CLI) {
    WP_CLI::add_command('eosite-qa', static function ($args) {
        $sub = $args[0] ?? 'run';
        if ($sub !== 'run') {
            WP_CLI::error('Usage: wp eosite-qa run');
            return;
        }
        $rows = eosite_prelaunch_qa_run_checks();
        WP_CLI\Utils\format_items('table', $rows, ['id', 'label', 'status', 'detail']);
    });
}
