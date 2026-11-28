<?php
/**
 * Plugin Name: Elektron Jurnal Mobile API
 * Plugin URI: https://github.com/elvinmalikov/elektron-jurnal
 * Description: "Elektron Jurnal" sistemi üçün rəsmi mobil REST API genişlənməsi. Android və iOS tətbiqləri üçün Administrator və Müəllim kabineti, davamiyyət, keçilən dərslərin mövzuları və qiymətləndirmə API-lərini təmin edir.
 * Version: 1.1.1
 * Author: Elektron Jurnal Mobil Komandası
 * Text Domain: elektron-jurnal-mobile-api
 * License: GPLv2 or later
 */

if (!defined('ABSPATH')) {
    exit;
}

define('EJ_MOBILE_API_VERSION', '1.1.1');
define('EJ_MOBILE_API_PATH', plugin_dir_path(__FILE__));
define('EJ_MOBILE_API_NAMESPACE', 'elektron-jurnal/v1');

require_once EJ_MOBILE_API_PATH . 'includes/class-ej-permissions.php';
require_once EJ_MOBILE_API_PATH . 'includes/class-ej-auth.php';
require_once EJ_MOBILE_API_PATH . 'includes/class-ej-admin-api.php';
require_once EJ_MOBILE_API_PATH . 'includes/class-ej-teacher-api.php';
require_once EJ_MOBILE_API_PATH . 'includes/class-ej-notifications.php';

class EJ_Mobile_API_Plugin {

    private static $instance = null;

    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        register_activation_hook(__FILE__, [$this, 'activate']);
        add_action('rest_api_init', [$this, 'register_routes']);
        add_filter('rest_pre_serve_request', [$this, 'handle_cors'], 10, 4);
    }

    public function activate() {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ej_mobile_tokens';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE $table_name (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id BIGINT UNSIGNED NOT NULL,
            token VARCHAR(128) NOT NULL,
            role VARCHAR(50) NOT NULL,
            device_info VARCHAR(255) NULL,
            fcm_token TEXT NULL,
            expires_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY token_unique (token),
            KEY user_id (user_id),
            KEY expires_at (expires_at)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);

        // Ensure LiteSpeed and Apache rewrite rules are regenerated immediately
        flush_rewrite_rules();
    }

    public function register_routes() {
        EJ_Auth::register_routes();
        EJ_Admin_API::register_routes();
        EJ_Teacher_API::register_routes();
        EJ_Notifications::register_routes();
    }

    public function handle_cors($served, $result, $request, $server) {
        $origin = get_http_origin();
        if ($origin) {
            header('Access-Control-Allow-Origin: ' . esc_url_raw($origin));
            header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
            header('Access-Control-Allow-Credentials: true');
            header('Access-Control-Allow-Headers: Authorization, Content-Type, X-Requested-With');
        }
        // LiteSpeed / Cache bypass header so REST API is never cached as 404
        header('X-LiteSpeed-Cache-Control: no-cache');
        return $served;
    }
}

EJ_Mobile_API_Plugin::get_instance();
