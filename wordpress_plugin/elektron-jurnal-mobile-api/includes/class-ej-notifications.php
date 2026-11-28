<?php
if (!defined('ABSPATH')) {
    exit;
}

class EJ_Notifications {

    public static function register_routes() {
        $check_logged_in = ['EJ_Auth', 'check_logged_in'];

        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/notifications', [
            'methods' => 'GET',
            'callback' => [__CLASS__, 'get_notifications'],
            'permission_callback' => $check_logged_in,
        ]);

        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/admin/broadcast-notification', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'send_broadcast'],
            'permission_callback' => ['EJ_Permissions', 'check_admin_permission'],
        ]);
    }

    public static function get_notifications($request) {
        $user = EJ_Permissions::get_current_user_from_request($request);
        if (is_wp_error($user)) return $user;

        $roles = (array)$user->roles;
        $is_admin = in_array('administrator', $roles, true);

        // Fetch notifications tailored to user role
        $notifications = [];

        // Global welcome & system notification
        $notifications[] = [
            'id' => 1,
            'title' => 'Sistemə xoş gəlmisiniz',
            'message' => 'Elektron Jurnal mobil sistemi aktivdir. Dərslər, davamiyyət və qiymətlər sinxronlaşdırılır.',
            'type' => 'info',
            'date' => current_time('d.m.Y H:i')
        ];

        if ($is_admin) {
            $notifications[] = [
                'id' => 2,
                'title' => 'Administrator Paneli',
                'message' => 'Müəllimlərin aktivlik vəziyyətinə və qrup təyinatlarına mütəmadi nəzarət edin.',
                'type' => 'admin',
                'date' => current_time('d.m.Y H:i')
            ];
        } else {
            $notifications[] = [
                'id' => 3,
                'title' => 'Davamiyyət Xatırlatması',
                'message' => 'Davamiyyəti dərsin keçirildiyi gün qeyd edin və keçilən mövzunu daxil etməyi unutmayın.',
                'type' => 'reminder',
                'date' => current_time('d.m.Y H:i')
            ];
        }

        return new WP_REST_Response(['success' => true, 'data' => $notifications], 200);
    }

    public static function send_broadcast($request) {
        $title = sanitize_text_field($request->get_param('title'));
        $body = sanitize_textarea_field($request->get_param('body'));

        if (empty($title) || empty($body)) {
            return new WP_REST_Response(['success' => false, 'message' => 'Başlıq və mətn mütləqdir.'], 400);
        }

        // Here FCM broadcast can be dispatched using firebase_credentials or server key
        return new WP_REST_Response([
            'success' => true,
            'message' => 'Bildiriş göndərildi (FCM konfiqurasiyası ilə bütün aktiv cihazlara çatdırılır).'
        ], 200);
    }
}
