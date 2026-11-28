<?php
if (!defined('ABSPATH')) {
    exit;
}

class EJ_Permissions {

    /**
     * Authenticate request using Bearer token from header.
     * Returns WP_User on success, or WP_Error on failure.
     */
    public static function get_current_user_from_request($request) {
        $auth_header = $request->get_header('Authorization');
        if (!$auth_header) {
            $auth_header = $request->get_header('authorization');
        }

        if (!$auth_header || !preg_match('/Bearer\s+(.*)$/i', $auth_header, $matches)) {
            return new WP_Error('ej_unauthorized', 'Avtorizasiya başlığı (Bearer token) tələb olunur.', ['status' => 401]);
        }

        $token = trim($matches[1]);
        if (empty($token)) {
            return new WP_Error('ej_invalid_token', 'Etibarsız sessiya açarı.', ['status' => 401]);
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'ej_mobile_tokens';
        $session = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE token = %s AND expires_at > %s",
            $token,
            current_time('mysql')
        ));

        if (!$session) {
            return new WP_Error('ej_token_expired', 'Sessiya vaxtı bitib və ya açar etibarsızdır. Zəhmət olmasa yenidən daxil olun.', ['status' => 401]);
        }

        $user = get_userdata($session->user_id);
        if (!$user) {
            return new WP_Error('ej_user_not_found', 'İstifadəçi bazada tapılmadı.', ['status' => 401]);
        }

        // Strictly check if user is a teacher and whether they are active
        if (in_array('ej_teacher', (array)$user->roles, true)) {
            $active = get_user_meta($user->ID, 'ej_teacher_active', true);
            if ($active === '0') {
                return new WP_Error('ej_teacher_inactive', 'Müəllim hesabı deaktiv edilib. Administratorla əlaqə saxlayın.', ['status' => 403]);
            }
        }

        // Strictly reject students
        if (in_array('ej_student', (array)$user->roles, true)) {
            return new WP_Error('ej_student_forbidden', 'Tələbə kabineti mobil tətbiqdə dəstəklənmir.', ['status' => 403]);
        }

        // Bind authenticated user to WordPress context so get_current_user_id() works everywhere
        wp_set_current_user($user->ID);

        return $user;
    }

    /**
     * Check if request is made by an active Administrator.
     */
    public static function check_admin_permission($request) {
        $user = self::get_current_user_from_request($request);
        if (is_wp_error($user)) {
            return $user;
        }

        if (!in_array('administrator', (array)$user->roles, true) && !user_can($user, 'manage_options')) {
            return new WP_Error('ej_forbidden_admin', 'Bu əməliyyat üçün yalnız Administrator səlahiyyəti tələb olunur.', ['status' => 403]);
        }

        return true;
    }

    /**
     * Check if request is made by an active Teacher or Administrator.
     */
    public static function check_teacher_or_admin_permission($request) {
        $user = self::get_current_user_from_request($request);
        if (is_wp_error($user)) {
            return $user;
        }

        $roles = (array)$user->roles;
        if (in_array('administrator', $roles, true) || user_can($user, 'manage_options')) {
            return true;
        }

        if (in_array('ej_teacher', $roles, true)) {
            $active = get_user_meta($user->ID, 'ej_teacher_active', true);
            if ($active === '0') {
                return new WP_Error('ej_teacher_inactive', 'Müəllim hesabı deaktiv edilib.', ['status' => 403]);
            }
            return true;
        }

        return new WP_Error('ej_unauthorized_role', 'Bu bölməyə yalnız Müəllim və ya Administrator daxil ola bilər.', ['status' => 403]);
    }

    /**
     * Recursively extract integer IDs from various data formats:
     * - numeric value
     * - serialized PHP string
     * - JSON string
     * - comma / semicolon separated string
     * - arrays and objects
     */
    public static function extract_id_list($val) {
        if (empty($val)) return [];
        if (is_numeric($val)) {
            $num = (int)$val;
            return $num > 0 ? [$num] : [];
        }
        if (is_array($val)) {
            $res = [];
            foreach ($val as $item) {
                $sub = self::extract_id_list($item);
                if (!empty($sub)) {
                    $res = array_merge($res, $sub);
                }
            }
            return array_values(array_unique(array_filter(array_map('absint', $res))));
        }
        if (is_object($val)) {
            return self::extract_id_list((array)$val);
        }
        if (is_string($val)) {
            $trimmed = trim($val);
            if ($trimmed === '') return [];
            // Maybe serialized PHP string
            $unserialized = @maybe_unserialize($trimmed);
            if ($unserialized !== $trimmed && (is_array($unserialized) || is_object($unserialized) || is_numeric($unserialized))) {
                return self::extract_id_list($unserialized);
            }
            // Maybe JSON
            $json = @json_decode($trimmed, true);
            if (json_last_error() === JSON_ERROR_NONE && (is_array($json) || is_numeric($json))) {
                return self::extract_id_list($json);
            }
            // Comma / semicolon / whitespace separated list
            if (strpos($trimmed, ',') !== false || strpos($trimmed, ';') !== false) {
                $parts = preg_split('/[,;\s]+/', $trimmed);
                $res = [];
                foreach ($parts as $p) {
                    if (is_numeric($p) && (int)$p > 0) {
                        $res[] = (int)$p;
                    }
                }
                return array_values(array_unique($res));
            }
            if (is_numeric($trimmed) && (int)$trimmed > 0) {
                return [(int)$trimmed];
            }
        }
        return [];
    }

    /**
     * Get ALL group IDs assigned to a specific teacher.
     * Supports single teacher, multiple teachers, junction tables, and user meta.
     */
    public static function get_teacher_group_ids($teacher_id) {
        global $wpdb;
        $tid = absint($teacher_id);
        if (!$tid) return [];

        $group_ids = [];

        // 1. Table ej_groups: check direct column teacher_user_id (single int or string)
        $groups_table = $wpdb->prefix . 'ej_groups';
        $g_direct = $wpdb->get_col($wpdb->prepare(
            "SELECT id FROM $groups_table WHERE teacher_user_id = %d",
            $tid
        ));
        if (!empty($g_direct)) {
            foreach ($g_direct as $id) $group_ids[] = (int)$id;
        }

        // Inspect all groups in case teacher_user_id, teacher_ids, or teachers contains comma/json/serialized values
        $all_g = $wpdb->get_results("SELECT * FROM $groups_table");
        if (!empty($all_g)) {
            foreach ($all_g as $g) {
                $matched = false;
                foreach ((array)$g as $col => $val) {
                    if (stripos($col, 'teacher') !== false && !empty($val)) {
                        $ids = self::extract_id_list($val);
                        if (in_array($tid, $ids, true)) {
                            $matched = true;
                            break;
                        }
                    }
                }
                if ($matched) {
                    $group_ids[] = (int)$g->id;
                }
            }
        }

        // 2. Junction table: ej_teacher_groups (if exists)
        $tbl_tg = $wpdb->prefix . 'ej_teacher_groups';
        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $tbl_tg)) === $tbl_tg) {
            $cols = $wpdb->get_col("DESCRIBE $tbl_tg");
            $t_col = in_array('teacher_user_id', $cols, true) ? 'teacher_user_id' : (in_array('teacher_id', $cols, true) ? 'teacher_id' : null);
            if ($t_col) {
                $g2 = $wpdb->get_col($wpdb->prepare("SELECT group_id FROM $tbl_tg WHERE $t_col = %d", $tid));
                if (!empty($g2)) {
                    foreach ($g2 as $id) $group_ids[] = (int)$id;
                }
            }
        }

        // 3. Junction table: ej_group_teachers (if exists)
        $tbl_gt = $wpdb->prefix . 'ej_group_teachers';
        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $tbl_gt)) === $tbl_gt) {
            $cols = $wpdb->get_col("DESCRIBE $tbl_gt");
            $t_col = in_array('teacher_user_id', $cols, true) ? 'teacher_user_id' : (in_array('teacher_id', $cols, true) ? 'teacher_id' : null);
            if ($t_col) {
                $g3 = $wpdb->get_col($wpdb->prepare("SELECT group_id FROM $tbl_gt WHERE $t_col = %d", $tid));
                if (!empty($g3)) {
                    foreach ($g3 as $id) $group_ids[] = (int)$id;
                }
            }
        }

        // 4. Table ej_group_subjects: check if teacher column exists
        $tbl_gs = $wpdb->prefix . 'ej_group_subjects';
        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $tbl_gs)) === $tbl_gs) {
            $cols = $wpdb->get_col("DESCRIBE $tbl_gs");
            $t_col = in_array('teacher_user_id', $cols, true) ? 'teacher_user_id' : (in_array('teacher_id', $cols, true) ? 'teacher_id' : null);
            if ($t_col) {
                $g4 = $wpdb->get_col($wpdb->prepare("SELECT DISTINCT group_id FROM $tbl_gs WHERE $t_col = %d", $tid));
                if (!empty($g4)) {
                    foreach ($g4 as $id) $group_ids[] = (int)$id;
                }
            }
        }

        // 5. wp_usermeta of teacher: check all possible meta keys
        $meta_keys = [
            'ej_assigned_groups', 'ej_teacher_groups', 'teacher_groups', 'assigned_groups',
            'groups', 'group_ids', 'ej_groups', 'ej_group_id',
            '_ej_assigned_groups', '_ej_teacher_groups', '_teacher_groups', '_groups'
        ];
        $in_meta = "'" . implode("','", array_map('esc_sql', $meta_keys)) . "'";
        $meta_rows = $wpdb->get_col($wpdb->prepare(
            "SELECT meta_value FROM {$wpdb->usermeta} WHERE user_id = %d AND meta_key IN ($in_meta)",
            $tid
        ));
        if (!empty($meta_rows)) {
            foreach ($meta_rows as $row_val) {
                $ids = self::extract_id_list($row_val);
                foreach ($ids as $id) $group_ids[] = (int)$id;
            }
        }

        $clean_ids = array_values(array_unique(array_filter(array_map('absint', $group_ids))));
        sort($clean_ids);
        return $clean_ids;
    }

    /**
     * Get ALL teachers assigned to a specific group.
     * Returns array of ['id' => int, 'name' => string]
     */
    public static function get_group_teachers($group_id) {
        global $wpdb;
        $gid = absint($group_id);
        if (!$gid) return [];

        $teacher_ids = [];

        // 1. Table ej_groups
        $group = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}ej_groups WHERE id = %d", $gid));
        if ($group) {
            foreach ((array)$group as $col => $val) {
                if (stripos($col, 'teacher') !== false && !empty($val)) {
                    $ids = self::extract_id_list($val);
                    foreach ($ids as $id) $teacher_ids[] = (int)$id;
                }
            }
        }

        // 2. Junction table: ej_teacher_groups
        $tbl_tg = $wpdb->prefix . 'ej_teacher_groups';
        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $tbl_tg)) === $tbl_tg) {
            $cols = $wpdb->get_col("DESCRIBE $tbl_tg");
            $t_col = in_array('teacher_user_id', $cols, true) ? 'teacher_user_id' : (in_array('teacher_id', $cols, true) ? 'teacher_id' : null);
            if ($t_col) {
                $t1 = $wpdb->get_col($wpdb->prepare("SELECT $t_col FROM $tbl_tg WHERE group_id = %d", $gid));
                if (!empty($t1)) {
                    foreach ($t1 as $id) $teacher_ids[] = (int)$id;
                }
            }
        }

        // 3. Junction table: ej_group_teachers
        $tbl_gt = $wpdb->prefix . 'ej_group_teachers';
        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $tbl_gt)) === $tbl_gt) {
            $cols = $wpdb->get_col("DESCRIBE $tbl_gt");
            $t_col = in_array('teacher_user_id', $cols, true) ? 'teacher_user_id' : (in_array('teacher_id', $cols, true) ? 'teacher_id' : null);
            if ($t_col) {
                $t2 = $wpdb->get_col($wpdb->prepare("SELECT $t_col FROM $tbl_gt WHERE group_id = %d", $gid));
                if (!empty($t2)) {
                    foreach ($t2 as $id) $teacher_ids[] = (int)$id;
                }
            }
        }

        // 4. Table ej_group_subjects
        $tbl_gs = $wpdb->prefix . 'ej_group_subjects';
        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $tbl_gs)) === $tbl_gs) {
            $cols = $wpdb->get_col("DESCRIBE $tbl_gs");
            $t_col = in_array('teacher_user_id', $cols, true) ? 'teacher_user_id' : (in_array('teacher_id', $cols, true) ? 'teacher_id' : null);
            if ($t_col) {
                $t3 = $wpdb->get_col($wpdb->prepare("SELECT DISTINCT $t_col FROM $tbl_gs WHERE group_id = %d", $gid));
                if (!empty($t3)) {
                    foreach ($t3 as $id) $teacher_ids[] = (int)$id;
                }
            }
        }

        // 5. wp_usermeta of teachers
        $meta_keys = [
            'ej_assigned_groups', 'ej_teacher_groups', 'teacher_groups', 'assigned_groups',
            'groups', 'group_ids', 'ej_groups', 'ej_group_id',
            '_ej_assigned_groups', '_ej_teacher_groups', '_teacher_groups', '_groups'
        ];
        $in_meta = "'" . implode("','", array_map('esc_sql', $meta_keys)) . "'";
        $meta_results = $wpdb->get_results(
            "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key IN ($in_meta)"
        );
        if (!empty($meta_results)) {
            foreach ($meta_results as $row) {
                $ids = self::extract_id_list($row->meta_value);
                if (in_array($gid, $ids, true)) {
                    $teacher_ids[] = (int)$row->user_id;
                }
            }
        }

        $clean_tids = array_values(array_unique(array_filter(array_map('absint', $teacher_ids))));
        $teacher_objects = [];
        foreach ($clean_tids as $tid) {
            $u = get_userdata($tid);
            if ($u) {
                $teacher_objects[] = [
                    'id' => (int)$u->ID,
                    'name' => $u->display_name ?: $u->user_login
                ];
            }
        }
        return $teacher_objects;
    }

    /**
     * Check if current teacher has access to the specified group.
     * Supports multiple teachers per group.
     */
    public static function teacher_owns_group($teacher_id, $group_id) {
        $tid = absint($teacher_id);
        $gid = absint($group_id);
        if (!$tid || !$gid) return false;

        $my_group_ids = self::get_teacher_group_ids($tid);
        return in_array($gid, $my_group_ids, true);
    }

    /**
     * Check if teacher is allowed to teach this subject in this group.
     * Resilient: If teacher or group does not have strict subject restrictions yet, allow smoothly.
     */
    public static function teacher_subject_allowed_for_group($teacher_id, $group_id, $subject_id) {
        global $wpdb;
        $t_sub = $wpdb->prefix . 'ej_teacher_subjects';
        $g_sub = $wpdb->prefix . 'ej_group_subjects';

        $teacher_assigned_count = (int)$wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $t_sub WHERE teacher_user_id = %d",
            $teacher_id
        ));

        if ($teacher_assigned_count > 0) {
            $is_assigned = (int)$wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $t_sub WHERE teacher_user_id = %d AND subject_id = %d",
                $teacher_id, $subject_id
            ));
            if ($is_assigned > 0) {
                return true;
            }
        }

        $group_subjects_count = (int)$wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $g_sub WHERE group_id = %d",
            $group_id
        ));

        if ($group_subjects_count > 0) {
            $is_in_group = (int)$wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $g_sub WHERE group_id = %d AND subject_id = %d",
                $group_id, $subject_id
            ));
            if ($is_in_group > 0) {
                return true;
            }
        }

        // If neither has explicit restrictions, allow smoothly
        if ($teacher_assigned_count === 0 || $group_subjects_count === 0) {
            return true;
        }

        return false;
    }

    /**
     * Check whether the given WP_User is an Administrator.
     */
    public static function is_admin_user($user) {
        if (!$user || is_wp_error($user)) return false;
        return in_array('administrator', (array)$user->roles, true) || user_can($user, 'manage_options');
    }

    /**
     * Return attendance time window configuration for a single lesson hour (1..12),
     * reading the exact WordPress option `ej_attendance_time_windows` used by Elektron Jurnal v1.8.4+.
     * Empty start or end means no time restriction (always open).
     */
    public static function get_attendance_window($lesson_hour) {
        $h = max(1, min(12, absint($lesson_hour)));
        $raw = get_option('ej_attendance_time_windows', []);
        if (!is_array($raw)) $raw = [];

        $w = [];
        if (isset($raw[$h]) && is_array($raw[$h])) {
            $w = $raw[$h];
        } elseif (isset($raw[(string)$h]) && is_array($raw[(string)$h])) {
            $w = $raw[(string)$h];
        }

        $start = isset($w['start']) ? trim((string)$w['start']) : '';
        $end = isset($w['end']) ? trim((string)$w['end']) : '';

        if (
            $start === '' ||
            $end === '' ||
            !preg_match('/^\d{2}:\d{2}$/', $start) ||
            !preg_match('/^\d{2}:\d{2}$/', $end)
        ) {
            return [
                'lesson_hour' => $h,
                'configured' => false,
                'open' => true,
                'start' => '',
                'end' => ''
            ];
        }

        $now = current_time('H:i');
        // A window can cross midnight.
        $open = ($start <= $end) ? ($now >= $start && $now <= $end) : ($now >= $start || $now <= $end);

        return [
            'lesson_hour' => $h,
            'configured' => true,
            'open' => $open,
            'start' => $start,
            'end' => $end
        ];
    }

    /**
     * Return attendance time window configuration for all 12 lesson hours.
     */
    public static function get_attendance_time_windows() {
        $list = [];
        for ($h = 1; $h <= 12; $h++) {
            $list[] = self::get_attendance_window($h);
        }
        return $list;
    }

    /**
     * Evaluate whether attendance entry is time-locked for the given user, lesson date, and lesson hour.
     * - Administrators are never locked.
     * - Teachers may only record attendance for the current day (`current_time('Y-m-d')`).
     * - If a time window is configured for the lesson hour, teachers may only record within [start, end].
     * - Unconfigured (empty) time windows have no time restriction on the current day.
     */
    public static function check_teacher_attendance_lock($user, $lesson_date, $lesson_hour) {
        $window = self::get_attendance_window($lesson_hour);
        $today = current_time('Y-m-d');
        $now_time = current_time('H:i:s');

        if (self::is_admin_user($user)) {
            return [
                'time_locked' => false,
                'lock_reason' => null,
                'lock_message' => null,
                'window' => $window,
                'server_date' => $today,
                'server_time' => $now_time
            ];
        }

        if ($lesson_date !== $today) {
            return [
                'time_locked' => true,
                'lock_reason' => 'wrong_date',
                'lock_message' => 'Müəllim davamiyyəti yalnız dərsin keçirildiyi gün yaza bilər; bu tarix üçün qeyd bağlıdır.',
                'window' => $window,
                'server_date' => $today,
                'server_time' => $now_time
            ];
        }

        if ($window['configured'] && !$window['open']) {
            $now_hm = current_time('H:i');
            $is_before = ($window['start'] <= $window['end']) && ($now_hm < $window['start']);
            $msg = $is_before
                ? ('Bu dərs saatı üçün davamiyyət vaxtı hələ başlamayıb. Təyin edilmiş vaxt: ' . $window['start'] . '–' . $window['end'] . '.')
                : ('Bu dərs saatı üçün davamiyyət vaxtı bitib. Təyin edilmiş vaxt: ' . $window['start'] . '–' . $window['end'] . '.');
            return [
                'time_locked' => true,
                'lock_reason' => $is_before ? 'window_not_started' : 'window_closed',
                'lock_message' => $msg,
                'window' => $window,
                'server_date' => $today,
                'server_time' => $now_time
            ];
        }

        return [
            'time_locked' => false,
            'lock_reason' => null,
            'lock_message' => null,
            'window' => $window,
            'server_date' => $today,
            'server_time' => $now_time
        ];
    }

    /**
     * Resolve the full name (First and Last name) of a WordPress user.
     */
    public static function get_user_full_name($user) {
        if (!$user || is_wp_error($user)) {
            return '';
        }

        $first_name = trim((string) get_user_meta($user->ID, 'first_name', true));
        $last_name = trim((string) get_user_meta($user->ID, 'last_name', true));
        $meta_full = trim($first_name . ' ' . $last_name);
        $display_name = trim((string) $user->display_name);

        if ($meta_full !== '' && ($display_name === '' || strcasecmp($display_name, (string) $user->user_login) === 0)) {
            return $meta_full;
        }
        if ($display_name !== '') {
            return $display_name;
        }
        if ($meta_full !== '') {
            return $meta_full;
        }
        return (string) $user->user_login;
    }

    /**
     * Dynamically inspect a table's schema and populate any columns that track
     * which teacher/user recorded or updated a lesson, attendance, or grade row
     * (e.g., marked_by, recorded_by, teacher_user_id, teacher_id, created_by,
     * updated_by, teacher_name, marked_by_name, recorded_by_name, user_id, etc.).
     */
    public static function get_actor_columns_data($table_name, $user, $existing_row = null) {
        global $wpdb;
        if (!$user || is_wp_error($user) || empty($table_name)) {
            return [];
        }

        static $columns_cache = [];
        if (!isset($columns_cache[$table_name])) {
            $cols = $wpdb->get_results("SHOW COLUMNS FROM `{$table_name}`");
            $columns_cache[$table_name] = is_array($cols) ? $cols : [];
        }

        $columns = $columns_cache[$table_name];
        if (empty($columns)) {
            return [];
        }

        $user_id = (int) $user->ID;
        $full_name = self::get_user_full_name($user);
        $first_name = trim((string) get_user_meta($user->ID, 'first_name', true));
        $last_name = trim((string) get_user_meta($user->ID, 'last_name', true));
        if ($first_name === '' && $last_name === '' && $full_name !== '') {
            $parts = preg_split('/\s+/', $full_name, 2);
            $first_name = $parts[0] ?? '';
            $last_name = $parts[1] ?? '';
        }

        $existing_arr = is_object($existing_row) ? (array) $existing_row : (is_array($existing_row) ? $existing_row : null);
        $now_mysql = current_time('mysql');

        $standard_columns = [
            'id', 'group_id', 'subject_id', 'lesson_id', 'student_id',
            'lesson_date', 'lesson_hour', 'title', 'is_exam',
            'present', 'note', 'absence_reason', 'status',
            'grade', 'score', 'created_at', 'deleted_at'
        ];

        $data = [];
        foreach ($columns as $col) {
            $field = isset($col->Field) ? (string) $col->Field : '';
            $type = isset($col->Type) ? strtolower((string) $col->Type) : '';
            if ($field === '') continue;

            $field_lower = strtolower($field);
            if (in_array($field_lower, $standard_columns, true)) {
                continue;
            }

            // Timestamp / datetime update columns (e.g., updated_at, marked_at, recorded_at, saved_at)
            if (strpos($type, 'datetime') !== false || strpos($type, 'timestamp') !== false) {
                if (preg_match('/^(updated|modified|marked|recorded|saved|edited)_at$/i', $field_lower)) {
                    $data[$field] = $now_mysql;
                }
                continue;
            }

            // Match any column representing the teacher/user who recorded/marked/created/updated the row
            $is_actor_column = (bool) preg_match(
                '/(_by$|_by_|teacher|muellim|müəllim|user_id|wp_user_id|user_name|username|author|creator|recorder|marker|editor|actor|instructor|lecturer|qeyd_eden|qeydeden|yazan|display_name|full_name|fullname)/iu',
                $field_lower
            );
            if (!$is_actor_column) {
                continue;
            }

            // On UPDATE, preserve original created_by / creator / added_by if already populated
            if ($existing_arr !== null && preg_match('/^(created_by|creator|added_by)/i', $field_lower)) {
                $existing_val = $existing_arr[$field] ?? null;
                if ($existing_val !== null && $existing_val !== '' && (string) $existing_val !== '0') {
                    continue;
                }
            }

            // Integer columns -> WordPress User ID (skip tinyint boolean flags)
            if (preg_match('/^(big|medium|small)?int\b/i', $type)) {
                $data[$field] = $user_id;
                continue;
            }

            // String columns -> Teacher full name (or specific user subfield)
            if (preg_match('/(char|text)/i', $type)) {
                if (preg_match('/(_id|^id)$/i', $field_lower) && strpos($field_lower, 'name') === false) {
                    $val = (string) $user_id;
                } elseif (strpos($field_lower, 'first_name') !== false || strpos($field_lower, 'firstname') !== false) {
                    $val = $first_name;
                } elseif (strpos($field_lower, 'last_name') !== false || strpos($field_lower, 'lastname') !== false) {
                    $val = $last_name;
                } elseif (strpos($field_lower, 'login') !== false || strpos($field_lower, 'username') !== false) {
                    $val = (string) $user->user_login;
                } elseif (strpos($field_lower, 'email') !== false) {
                    $val = (string) $user->user_email;
                } elseif (strpos($field_lower, 'role') !== false) {
                    $val = self::is_admin_user($user) ? 'administrator' : 'ej_teacher';
                } else {
                    $val = $full_name;
                }

                if (preg_match('/char\((\d+)\)/i', $type, $len_match)) {
                    $max_len = (int) $len_match[1];
                    if ($max_len > 0) {
                        $val = function_exists('mb_substr') ? mb_substr($val, 0, $max_len) : substr($val, 0, $max_len);
                    }
                }
                $data[$field] = $val;
            }
        }

        return $data;
    }
}
