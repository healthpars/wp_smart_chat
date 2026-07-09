<?php
/**
 * Plugin Name:       Healthpars Assistant
 * Plugin URI:        https://healthpars.ir
 * Description:       دستیار هوشمند سلامت پارس — متصل به n8n از طریق Cloudflare Tunnel
 * Version:           2.0.0
 * Requires at least: 6.0
 * Requires PHP:      8.0
 * Author:            سلامت پارس
 * Text Domain:       healthpars-assistant
 */
defined('ABSPATH') || exit;

define('HPA_VERSION',  '2.0.0');
define('HPA_DIR',      plugin_dir_path(__FILE__));
define('HPA_URL',      plugin_dir_url(__FILE__));
define('HPA_BASENAME', plugin_basename(__FILE__));

require_once HPA_DIR . 'includes/class-hpa-settings.php';
require_once HPA_DIR . 'includes/class-hpa-ajax.php';
require_once HPA_DIR . 'includes/class-hpa-frontend.php';

register_activation_hook(__FILE__, 'hpa_activate');
function hpa_activate(): void {
    global $wpdb;
    $charset = $wpdb->get_charset_collate();
    $sql = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}hpa_chat_sessions (
        id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        session_id VARCHAR(64)     NOT NULL,
        user_id    BIGINT UNSIGNED NOT NULL DEFAULT 0,
        role       ENUM('user','assistant') NOT NULL,
        message    LONGTEXT        NOT NULL,
        ip_hash    VARCHAR(64)     DEFAULT NULL,
        created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_session (session_id),
        KEY idx_created (created_at)
    ) {$charset};";
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);

    $defaults = [
        'hpa_webhook_url'     => 'https://n8n.healthpars.com/webhook/9f803a09-b200-4bba-9d2b-8bc1ed170e22',
        'hpa_site_url'        => 'https://healthpars.ir',
        'hpa_webhook_method'  => 'POST',
        'hpa_bot_name'        => 'دستیار سلامت پارس',
        'hpa_welcome_message' => 'سلام! چطور می‌تونم کمکتون کنم؟',
        'hpa_placeholder'     => 'پیام خود را بنویسید...',
        'hpa_position'        => 'bottom-left',
        'hpa_max_history'     => 10,
        'hpa_timeout'         => 90,
        'hpa_show_sources'    => '1',
    ];
    foreach ($defaults as $k => $v) add_option($k, $v);

    if (!wp_next_scheduled('hpa_daily_cleanup'))
        wp_schedule_event(time(), 'daily', 'hpa_daily_cleanup');
}

register_deactivation_hook(__FILE__, fn() => wp_clear_scheduled_hook('hpa_daily_cleanup'));

add_action('hpa_daily_cleanup', function () {
    global $wpdb;
    $wpdb->query("DELETE FROM {$wpdb->prefix}hpa_chat_sessions WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
});

add_action('plugins_loaded', function () {
    HPA_Settings::get_instance();
    HPA_Ajax::get_instance();
    HPA_Frontend::get_instance();
});

add_filter('plugin_action_links_' . HPA_BASENAME, function (array $links): array {
    array_unshift($links, '<a href="' . admin_url('options-general.php?page=healthpars-assistant') . '">تنظیمات</a>');
    return $links;
});
