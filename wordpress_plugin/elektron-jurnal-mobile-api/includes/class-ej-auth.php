<?php
if (!defined('ABSPATH')) {
    exit;
}

class EJ_Auth {

    public static function register_routes() {
        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/auth/login', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'login'],
            'permission_callback' => '__return_true',
        ]);

        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/auth/logout', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'logout'],
            'permission_callback' => [__CLASS__, 'check_logged_in'],
        ]);

        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/auth/me', [
            'methods' => 'GET',
            'callback' => [__CLASS__, 'me'],
            'permission_callback' => [__CLASS__, 'check_logged_in'],
        ]);

        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/auth/device-token', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'save_device_token'],
            'permission_callback' => [__CLASS__, 'check_logged_in'],
        ]);
    }

    public static function check_logged_in($request) {
        $user = EJ_Permissions::get_current_user_from_request($request);
        return !is_wp_error($user);
    }

    public static function login($request) {
        $username = sanitize_text_field($request->get_param('username'));
        $password = (string)$request->get_param('password');
        $device_info = sanitize_text_field($request->get_param('device_info') ?: 'Android');

        if (empty($username) || empty($password)) {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Giriş kodu (və ya istifadəçi adı) və parol tələb olunur.'
            ], 400);
        }

        // Authenticate with WordPress
        $user = wp_authenticate($username, $password);

        if (is_wp_error($user)) {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Daxil edilmiş məlumatlar yanlışdır: ' . $user->get_error_message()
            ], 401);
        }

        $roles = (array)$user->roles;

        // Block student accounts strictly from mobile app
        if (in_array('ej_student', $roles, true)) {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Tələbə kabineti mobil tətbiqdə dəstəklənmir. Yalnız Administrator və Müəllim daxil ola bilər.'
            ], 403);
        }

        // Block inactive teachers
        if (in_array('ej_teacher', $roles, true)) {
            $active = get_user_meta($user->ID, 'ej_teacher_active', true);
            if ($active === '0') {
                return new WP_REST_Response([
                    'success' => false,
                    'message' => 'Müəllim hesabı deaktiv edilib. Administratorla əlaqə saxlayın.'
                ], 403);
            }
        }

        // Determine primary role
        $role = 'unauthorized';
        if (in_array('administrator', $roles, true) || user_can($user, 'manage_options')) {
            $role = 'administrator';
        } elseif (in_array('ej_teacher', $roles, true)) {
            $role = 'ej_teacher';
        } else {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Hesabınızın bu tətbiqə daxil olmaq üçün müvafiq səlahiyyəti yoxdur.'
            ], 403);
        }

        // Generate secure 64-char token
        try {
            $token = bin2hex(random_bytes(32));
        } catch (Exception $e) {
            $token = wp_generate_password(64, false, false);
        }

        $expires_at = date('Y-m-d H:i:s', strtotime('+30 days'));

        global $wpdb;
        $table_name = $wpdb->prefix . 'ej_mobile_tokens';

        $wpdb->insert($table_name, [
            'user_id' => $user->ID,
            'token' => $token,
            'role' => $role,
            'device_info' => $device_info,
            'expires_at' => $expires_at,
            'created_at' => current_time('mysql')
        ]);

        return new WP_REST_Response([
            'success' => true,
            'message' => 'Uğurla daxil oldunuz.',
            'token' => $token,
            'expires_at' => $expires_at,
            'user' => [
                'id' => $user->ID,
                'username' => $user->user_login,
                'display_name' => $user->display_name,
                'role' => $role,
                'is_admin' => ($role === 'administrator')
            ]
        ], 200);
    }

    public static function logout($request) {
        $auth_header = $request->get_header('Authorization') ?: $request->get_header('authorization');
        if (preg_match('/Bearer\s+(.*)$/i', $auth_header, $matches)) {
            $token = trim($matches[1]);
            global $wpdb;
            $table_name = $wpdb->prefix . 'ej_mobile_tokens';
            $wpdb->delete($table_name, ['token' => $token]);
        }

        return new WP_REST_Response([
            'success' => true,
            'message' => 'Sessiya uğurla sonlandırıldı.'
        ], 200);
    }

    public static function me($request) {
        $user = EJ_Permissions::get_current_user_from_request($request);
        if (is_wp_error($user)) {
            return $user;
        }

        $roles = (array)$user->roles;
        $is_admin = in_array('administrator', $roles, true) || user_can($user, 'manage_options');
        $role = $is_admin ? 'administrator' : 'ej_teacher';

        return new WP_REST_Response([
            'success' => true,
            'user' => [
                'id' => $user->ID,
                'username' => $user->user_login,
                'display_name' => $user->display_name,
                'email' => $user->user_email,
                'role' => $role,
                'is_admin' => $is_admin
            ]
        ], 200);
    }

    public static function save_device_token($request) {
        $user = EJ_Permissions::get_current_user_from_request($request);
        if (is_wp_error($user)) {
            return $user;
        }

        $fcm_token = sanitize_text_field($request->get_param('fcm_token'));
        if (empty($fcm_token)) {
            return new WP_REST_Response(['success' => false, 'message' => 'FCM açarı boş ola bilməz.'], 400);
        }

        $auth_header = $request->get_header('Authorization') ?: $request->get_header('authorization');
        if (preg_match('/Bearer\s+(.*)$/i', $auth_header, $matches)) {
            $token = trim($matches[1]);
            global $wpdb;
            $table_name = $wpdb->prefix . 'ej_mobile_tokens';
            $wpdb->update($table_name, ['fcm_token' => $fcm_token], ['token' => $token]);
        }

        return new WP_REST_Response(['success' => true, 'message' => 'Cihaz bildiriş açarı qeyd edildi.'], 200);
    }
}
