<?php
if (!defined('ABSPATH')) {
    exit;
}

class EJ_Admin_API {

    public static function register_routes() {
        $check_admin = ['EJ_Permissions', 'check_admin_permission'];

        // Dashboard
        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/admin/dashboard', [
            'methods' => 'GET',
            'callback' => [__CLASS__, 'get_dashboard'],
            'permission_callback' => $check_admin,
        ]);

        // Teachers
        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/admin/teachers', [
            [
                'methods' => 'GET',
                'callback' => [__CLASS__, 'get_teachers'],
                'permission_callback' => $check_admin,
            ],
            [
                'methods' => 'POST',
                'callback' => [__CLASS__, 'create_teacher'],
                'permission_callback' => $check_admin,
            ]
        ]);

        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/admin/teachers/(?P<id>\d+)', [
            [
                'methods' => 'PUT',
                'callback' => [__CLASS__, 'update_teacher'],
                'permission_callback' => $check_admin,
            ],
            [
                'methods' => 'DELETE',
                'callback' => [__CLASS__, 'delete_teacher'],
                'permission_callback' => $check_admin,
            ]
        ]);

        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/admin/teachers/(?P<id>\d+)/groups', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'assign_teacher_groups'],
            'permission_callback' => $check_admin,
        ]);

        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/admin/teachers/(?P<id>\d+)/subjects', [
            'methods' => 'POST',
            'callback' => [__CLASS__, 'assign_teacher_subjects'],
            'permission_callback' => $check_admin,
        ]);

        // Groups
        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/admin/groups', [
            [
                'methods' => 'GET',
                'callback' => [__CLASS__, 'get_groups'],
                'permission_callback' => $check_admin,
            ],
            [
                'methods' => 'POST',
                'callback' => [__CLASS__, 'create_group'],
                'permission_callback' => $check_admin,
            ]
        ]);

        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/admin/groups/(?P<id>\d+)', [
            [
                'methods' => 'PUT',
                'callback' => [__CLASS__, 'update_group'],
                'permission_callback' => $check_admin,
            ],
            [
                'methods' => 'DELETE',
                'callback' => [__CLASS__, 'delete_group'],
                'permission_callback' => $check_admin,
            ]
        ]);

        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/admin/groups/(?P<id>\d+)/students', [
            [
                'methods' => 'GET',
                'callback' => [__CLASS__, 'get_group_students'],
                'permission_callback' => $check_admin,
            ],
            [
                'methods' => 'POST',
                'callback' => [__CLASS__, 'assign_student_to_group'],
                'permission_callback' => $check_admin,
            ]
        ]);

        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/admin/groups/(?P<id>\d+)/students/(?P<student_id>\d+)', [
            'methods' => 'DELETE',
            'callback' => [__CLASS__, 'remove_student_from_group'],
            'permission_callback' => $check_admin,
        ]);

        // Students
        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/admin/students', [
            [
                'methods' => 'GET',
                'callback' => [__CLASS__, 'get_students'],
                'permission_callback' => $check_admin,
            ],
            [
                'methods' => 'POST',
                'callback' => [__CLASS__, 'create_student'],
                'permission_callback' => $check_admin,
            ]
        ]);

        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/admin/students/(?P<id>\d+)', [
            [
                'methods' => 'PUT',
                'callback' => [__CLASS__, 'update_student'],
                'permission_callback' => $check_admin,
            ],
            [
                'methods' => 'DELETE',
                'callback' => [__CLASS__, 'delete_student'],
                'permission_callback' => $check_admin,
            ]
        ]);

        // Subjects
        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/admin/subjects', [
            [
                'methods' => 'GET',
                'callback' => [__CLASS__, 'get_subjects'],
                'permission_callback' => $check_admin,
            ],
            [
                'methods' => 'POST',
                'callback' => [__CLASS__, 'create_subject'],
                'permission_callback' => $check_admin,
            ]
        ]);

        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/admin/subjects/(?P<id>\d+)', [
            [
                'methods' => 'PUT',
                'callback' => [__CLASS__, 'update_subject'],
                'permission_callback' => $check_admin,
            ],
            [
                'methods' => 'DELETE',
                'callback' => [__CLASS__, 'delete_subject'],
                'permission_callback' => $check_admin,
            ]
        ]);

        // Attendance & Lesson Topics
        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/admin/attendance', [
            [
                'methods' => 'GET',
                'callback' => [__CLASS__, 'get_attendance'],
                'permission_callback' => $check_admin,
            ],
            [
                'methods' => 'POST',
                'callback' => [__CLASS__, 'save_attendance'],
                'permission_callback' => $check_admin,
            ]
        ]);

        // Attendance time windows (synced directly with WordPress option ej_attendance_time_windows)
        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/admin/attendance-windows', [
            [
                'methods' => 'GET',
                'callback' => [__CLASS__, 'get_attendance_windows'],
                'permission_callback' => $check_admin,
            ],
            [
                'methods' => 'POST',
                'callback' => [__CLASS__, 'save_attendance_windows'],
                'permission_callback' => $check_admin,
            ]
        ]);

        // Grades
        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/admin/grades', [
            [
                'methods' => 'GET',
                'callback' => [__CLASS__, 'get_grades'],
                'permission_callback' => $check_admin,
            ],
            [
                'methods' => 'POST',
                'callback' => [__CLASS__, 'save_grades'],
                'permission_callback' => $check_admin,
            ]
        ]);

        // Lesson Topics (Dərs mövzuları)
        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/admin/lesson-topics', [
            [
                'methods' => 'GET',
                'callback' => [__CLASS__, 'get_lesson_topics'],
                'permission_callback' => $check_admin,
            ],
            [
                'methods' => 'POST',
                'callback' => [__CLASS__, 'save_lesson_topic'],
                'permission_callback' => $check_admin,
            ]
        ]);

        // Attendance & Performance Reports across all or individual groups and date ranges
        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/admin/reports', [
            [
                'methods' => 'GET',
                'callback' => [__CLASS__, 'get_reports'],
                'permission_callback' => $check_admin,
            ]
        ]);
    }

    public static function get_dashboard($request) {
        global $wpdb;
        $teachers = get_users(['role' => 'ej_teacher']);
        $total_teachers = count($teachers);
        $active_teachers = 0;
        foreach ($teachers as $t) {
            if (get_user_meta($t->ID, 'ej_teacher_active', true) !== '0') {
                $active_teachers++;
            }
        }

        $total_groups = (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ej_groups");
        $total_students = (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ej_students");
        $total_subjects = (int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}ej_subjects");

        $today = current_time('Y-m-d');
        $lessons_today = (int)$wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}ej_lessons WHERE lesson_date = %s",
            $today
        ));

        $attendance_today = (int)$wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(a.id) FROM {$wpdb->prefix}ej_attendance a 
             INNER JOIN {$wpdb->prefix}ej_lessons l ON a.lesson_id = l.id 
             WHERE l.lesson_date = %s",
            $today
        ));

        // Recent lessons/activities
        $recent_lessons = $wpdb->get_results(
            "SELECT l.id, l.lesson_date, l.lesson_hour, l.title as topic, g.name as group_name, s.name as subject_name 
             FROM {$wpdb->prefix}ej_lessons l 
             LEFT JOIN {$wpdb->prefix}ej_groups g ON l.group_id = g.id 
             LEFT JOIN {$wpdb->prefix}ej_subjects s ON l.subject_id = s.id 
             ORDER BY l.created_at DESC LIMIT 5"
        );

        return new WP_REST_Response([
            'success' => true,
            'data' => [
                'teachers_count' => $total_teachers,
                'active_teachers_count' => $active_teachers,
                'groups_count' => $total_groups,
                'students_count' => $total_students,
                'subjects_count' => $total_subjects,
                'lessons_today' => $lessons_today,
                'attendance_today' => $attendance_today,
                'recent_activities' => $recent_lessons
            ]
        ], 200);
    }

    public static function get_teachers($request) {
        global $wpdb;
        $teachers = get_users(['role' => 'ej_teacher', 'orderby' => 'display_name', 'order' => 'ASC']);
        $result = [];

        foreach ($teachers as $t) {
            $active = get_user_meta($t->ID, 'ej_teacher_active', true) !== '0';

            // Groups: Check multi-teacher group relations across tables and usermeta
            $group_ids = EJ_Permissions::get_teacher_group_ids($t->ID);
            if (!empty($group_ids)) {
                $in_meta = implode(',', $group_ids);
                $assigned_groups = $wpdb->get_results(
                    "SELECT DISTINCT id, name FROM {$wpdb->prefix}ej_groups WHERE id IN ($in_meta) ORDER BY name ASC"
                );
            } else {
                $assigned_groups = [];
            }

            // Subjects: Check ej_teacher_subjects and ej_assigned_subjects usermeta
            $meta_subs = (array)get_user_meta($t->ID, 'ej_assigned_subjects', true);
            $meta_sub_ids = array_filter(array_map('absint', $meta_subs));
            if (!empty($meta_sub_ids)) {
                $in_subs = implode(',', $meta_sub_ids);
                $assigned_subjects = $wpdb->get_results($wpdb->prepare(
                    "SELECT DISTINCT s.id, s.name FROM {$wpdb->prefix}ej_subjects s 
                     LEFT JOIN {$wpdb->prefix}ej_teacher_subjects ts ON s.id = ts.subject_id AND ts.teacher_user_id = %d
                     WHERE ts.teacher_user_id = %d OR s.id IN ($in_subs) ORDER BY s.name ASC",
                    $t->ID, $t->ID
                ));
            } else {
                $assigned_subjects = $wpdb->get_results($wpdb->prepare(
                    "SELECT s.id, s.name FROM {$wpdb->prefix}ej_subjects s 
                     INNER JOIN {$wpdb->prefix}ej_teacher_subjects ts ON s.id = ts.subject_id 
                     WHERE ts.teacher_user_id = %d ORDER BY s.name ASC",
                    $t->ID
                ));
            }

            $result[] = [
                'id' => (int)$t->ID,
                'name' => $t->display_name,
                'code' => $t->user_login,
                'email' => $t->user_email,
                'active' => $active,
                'groups' => $assigned_groups ?: [],
                'subjects' => $assigned_subjects ?: [],
                'groups_count' => count($assigned_groups ?: []),
                'subjects_count' => count($assigned_subjects ?: [])
            ];
        }

        return new WP_REST_Response(['success' => true, 'data' => $result], 200);
    }

    public static function create_teacher($request) {
        $name = sanitize_text_field($request->get_param('name'));
        $code = sanitize_user($request->get_param('code'), true);
        $password = (string)$request->get_param('password');

        if (empty($name) || empty($code) || strlen($password) < 8) {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Ad, unikal giriş kodu daxil edilməlidir; parol ən azı 8 simvol olmalıdır.'
            ], 400);
        }

        if (username_exists($code)) {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Bu giriş kodu ilə istifadəçi artıq mövcuddur.'
            ], 400);
        }

        $uid = wp_insert_user([
            'user_login' => $code,
            'user_pass' => $password,
            'display_name' => $name,
            'nickname' => $name,
            'role' => 'ej_teacher'
        ]);

        if (is_wp_error($uid)) {
            return new WP_REST_Response([
                'success' => false,
                'message' => 'Müəllim yaradıla bilmədi: ' . $uid->get_error_message()
            ], 500);
        }

        update_user_meta($uid, 'ej_teacher_active', '1');

        return new WP_REST_Response([
            'success' => true,
            'message' => 'Müəllim uğurla yaradıldı. Giriş kodu: ' . $code,
            'teacher_id' => $uid
        ], 201);
    }

    public static function update_teacher($request) {
        $uid = absint($request['id']);
        $user = get_userdata($uid);
        if (!$user || !in_array('ej_teacher', (array)$user->roles, true)) {
            return new WP_REST_Response(['success' => false, 'message' => 'Müəllim tapılmadı.'], 404);
        }

        $name = sanitize_text_field($request->get_param('name') ?: $user->display_name);
        $data = ['ID' => $uid, 'display_name' => $name, 'nickname' => $name];

        $password = (string)$request->get_param('password');
        if (!empty($password)) {
            if (strlen($password) < 8) {
                return new WP_REST_Response(['success' => false, 'message' => 'Parol ən azı 8 simvol olmalıdır.'], 400);
            }
            $data['user_pass'] = $password;
        }

        $updated = wp_update_user($data);
        if (is_wp_error($updated)) {
            return new WP_REST_Response(['success' => false, 'message' => $updated->get_error_message()], 500);
        }

        if ($request->has_param('active')) {
            $is_active = $request->get_param('active') ? '1' : '0';
            update_user_meta($uid, 'ej_teacher_active', $is_active);
        }

        return new WP_REST_Response(['success' => true, 'message' => 'Müəllim məlumatları yeniləndi.'], 200);
    }

    public static function delete_teacher($request) {
        require_once ABSPATH . 'wp-admin/includes/user.php';
        $uid = absint($request['id']);
        $user = get_userdata($uid);

        if (!$user || !in_array('ej_teacher', (array)$user->roles, true)) {
            return new WP_REST_Response(['success' => false, 'message' => 'Müəllim tapılmadı.'], 404);
        }

        global $wpdb;
        $wpdb->update($wpdb->prefix . 'ej_groups', ['teacher_user_id' => null], ['teacher_user_id' => $uid]);
        $wpdb->delete($wpdb->prefix . 'ej_teacher_subjects', ['teacher_user_id' => $uid]);
        wp_delete_user($uid);

        return new WP_REST_Response(['success' => true, 'message' => 'Müəllim silindi, aidiyyatı qruplar azad edildi.'], 200);
    }

    public static function assign_teacher_groups($request) {
        global $wpdb;
        $uid = absint($request['id']);
        $group_ids = (array)($request->get_param('group_ids') ?: []);
        $group_ids = array_values(array_filter(array_map('absint', $group_ids)));

        // Store group assignments in all possible user meta keys
        update_user_meta($uid, 'ej_assigned_groups', $group_ids);
        update_user_meta($uid, 'ej_teacher_groups', $group_ids);

        // If junction table ej_teacher_groups exists, sync it
        $tbl_tg = $wpdb->prefix . 'ej_teacher_groups';
        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $tbl_tg)) === $tbl_tg) {
            $cols = $wpdb->get_col("DESCRIBE $tbl_tg");
            $t_col = in_array('teacher_user_id', $cols, true) ? 'teacher_user_id' : (in_array('teacher_id', $cols, true) ? 'teacher_id' : null);
            if ($t_col) {
                $wpdb->delete($tbl_tg, [$t_col => $uid]);
                foreach ($group_ids as $gid) {
                    $wpdb->insert($tbl_tg, [$t_col => $uid, 'group_id' => $gid], ['%d', '%d']);
                }
            }
        }

        // If junction table ej_group_teachers exists, sync it
        $tbl_gt = $wpdb->prefix . 'ej_group_teachers';
        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $tbl_gt)) === $tbl_gt) {
            $cols = $wpdb->get_col("DESCRIBE $tbl_gt");
            $t_col = in_array('teacher_user_id', $cols, true) ? 'teacher_user_id' : (in_array('teacher_id', $cols, true) ? 'teacher_id' : null);
            if ($t_col) {
                $wpdb->delete($tbl_gt, [$t_col => $uid]);
                foreach ($group_ids as $gid) {
                    $wpdb->insert($tbl_gt, [$t_col => $uid, 'group_id' => $gid], ['%d', '%d']);
                }
            }
        }

        // In ej_groups: if a group has no teacher_user_id, set it to $uid so single-teacher queries still work
        foreach ($group_ids as $gid) {
            $curr = $wpdb->get_var($wpdb->prepare("SELECT teacher_user_id FROM {$wpdb->prefix}ej_groups WHERE id = %d", $gid));
            if (empty($curr)) {
                $wpdb->update($wpdb->prefix . 'ej_groups', ['teacher_user_id' => $uid], ['id' => $gid]);
            }
        }

        return new WP_REST_Response(['success' => true, 'message' => 'Qrup təyinatları yadda saxlanıldı.'], 200);
    }

    public static function assign_teacher_subjects($request) {
        global $wpdb;
        $uid = absint($request['id']);
        $subject_ids = (array)($request->get_param('subject_ids') ?: []);
        $subject_ids = array_values(array_filter(array_map('absint', $subject_ids)));

        // Store in user meta
        update_user_meta($uid, 'ej_assigned_subjects', $subject_ids);

        $table = $wpdb->prefix . 'ej_teacher_subjects';
        $wpdb->delete($table, ['teacher_user_id' => $uid]);

        foreach ($subject_ids as $sid) {
            $wpdb->insert($table, ['teacher_user_id' => $uid, 'subject_id' => $sid], ['%d', '%d']);
        }

        return new WP_REST_Response(['success' => true, 'message' => 'Fənn təyinatları yadda saxlanıldı.'], 200);
    }

    // ===== GROUPS =====
    public static function get_groups($request) {
        global $wpdb;
        $groups = $wpdb->get_results(
            "SELECT g.*, u.display_name as teacher_name 
             FROM {$wpdb->prefix}ej_groups g 
             LEFT JOIN {$wpdb->users} u ON g.teacher_user_id = u.ID 
             ORDER BY g.name ASC"
        );

        $result = [];
        foreach ($groups as $g) {
            $student_count = (int)$wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}ej_group_students WHERE group_id = %d",
                $g->id
            ));

            $subjects = $wpdb->get_results($wpdb->prepare(
                "SELECT s.id, s.name FROM {$wpdb->prefix}ej_subjects s 
                 INNER JOIN {$wpdb->prefix}ej_group_subjects gs ON s.id = gs.subject_id 
                 WHERE gs.group_id = %d",
                $g->id
            ));

            $teachers = EJ_Permissions::get_group_teachers($g->id);
            if (!empty($teachers)) {
                $teacher_name = implode(', ', array_column($teachers, 'name'));
                $teacher_user_ids = array_column($teachers, 'id');
                $teacher_user_id = $teacher_user_ids[0];
            } else {
                $teacher_name = $g->teacher_name ?: 'Təyin edilməyib';
                $teacher_user_ids = $g->teacher_user_id ? [(int)$g->teacher_user_id] : [];
                $teacher_user_id = $g->teacher_user_id ? (int)$g->teacher_user_id : null;
            }

            $result[] = [
                'id' => (int)$g->id,
                'name' => $g->name,
                'year' => (int)$g->year,
                'teacher_user_id' => $teacher_user_id,
                'teacher_name' => $teacher_name,
                'teachers' => $teachers,
                'teacher_user_ids' => $teacher_user_ids,
                'students_count' => $student_count,
                'subjects' => $subjects,
                'created_at' => $g->created_at
            ];
        }

        return new WP_REST_Response(['success' => true, 'data' => $result], 200);
    }

    public static function create_group($request) {
        global $wpdb;
        $name = sanitize_text_field($request->get_param('name'));
        $year = absint($request->get_param('year') ?: date('Y'));
        $teacher_id = absint($request->get_param('teacher_user_id'));

        if (empty($name)) {
            return new WP_REST_Response(['success' => false, 'message' => 'Qrup adı tələb olunur.'], 400);
        }

        $wpdb->insert($wpdb->prefix . 'ej_groups', [
            'name' => $name,
            'year' => $year,
            'teacher_user_id' => $teacher_id ?: null,
            'created_at' => current_time('mysql')
        ]);

        $group_id = $wpdb->insert_id;

        // If subjects were passed, assign them to group
        $subject_ids = (array)($request->get_param('subject_ids') ?: []);
        foreach ($subject_ids as $sid) {
            $sid = absint($sid);
            if ($sid) {
                $wpdb->insert($wpdb->prefix . 'ej_group_subjects', [
                    'group_id' => $group_id,
                    'subject_id' => $sid
                ]);
            }
        }

        return new WP_REST_Response([
            'success' => true,
            'message' => 'Qrup uğurla yaradıldı.',
            'group_id' => $group_id
        ], 201);
    }

    public static function update_group($request) {
        global $wpdb;
        $gid = absint($request['id']);
        $group = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}ej_groups WHERE id = %d", $gid));
        if (!$group) {
            return new WP_REST_Response(['success' => false, 'message' => 'Qrup tapılmadı.'], 404);
        }

        $data = [];
        if ($request->has_param('name')) $data['name'] = sanitize_text_field($request->get_param('name'));
        if ($request->has_param('year')) $data['year'] = absint($request->get_param('year'));
        if ($request->has_param('teacher_user_id')) {
            $tid = absint($request->get_param('teacher_user_id'));
            $data['teacher_user_id'] = $tid ?: null;
        }

        if (!empty($data)) {
            $wpdb->update($wpdb->prefix . 'ej_groups', $data, ['id' => $gid]);
        }

        if ($request->has_param('subject_ids')) {
            $subject_ids = (array)$request->get_param('subject_ids');
            $wpdb->delete($wpdb->prefix . 'ej_group_subjects', ['group_id' => $gid]);
            foreach ($subject_ids as $sid) {
                $sid = absint($sid);
                if ($sid) {
                    $wpdb->insert($wpdb->prefix . 'ej_group_subjects', ['group_id' => $gid, 'subject_id' => $sid]);
                }
            }
        }

        return new WP_REST_Response(['success' => true, 'message' => 'Qrup yeniləndi.'], 200);
    }

    public static function delete_group($request) {
        global $wpdb;
        $gid = absint($request['id']);

        // Cascade delete relations
        $wpdb->delete($wpdb->prefix . 'ej_group_students', ['group_id' => $gid]);
        $wpdb->delete($wpdb->prefix . 'ej_group_subjects', ['group_id' => $gid]);
        $wpdb->delete($wpdb->prefix . 'ej_groups', ['id' => $gid]);

        return new WP_REST_Response(['success' => true, 'message' => 'Qrup silindi.'], 200);
    }

    public static function get_group_students($request) {
        global $wpdb;
        $gid = absint($request['id']);
        $students = $wpdb->get_results($wpdb->prepare(
            "SELECT s.* FROM {$wpdb->prefix}ej_students s 
             INNER JOIN {$wpdb->prefix}ej_group_students gs ON s.id = gs.student_id 
             WHERE gs.group_id = %d 
             ORDER BY s.last_name ASC, s.first_name ASC",
            $gid
        ));

        return new WP_REST_Response(['success' => true, 'data' => $students], 200);
    }

    public static function assign_student_to_group($request) {
        global $wpdb;
        $gid = absint($request['id']);
        $student_id = absint($request->get_param('student_id'));

        if (!$gid || !$student_id) {
            return new WP_REST_Response(['success' => false, 'message' => 'Qrup və tələbə ID tələb olunur.'], 400);
        }

        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}ej_group_students WHERE group_id = %d AND student_id = %d",
            $gid, $student_id
        ));

        if (!$exists) {
            $wpdb->insert($wpdb->prefix . 'ej_group_students', [
                'group_id' => $gid,
                'student_id' => $student_id,
                'created_at' => current_time('mysql')
            ]);
        }

        return new WP_REST_Response(['success' => true, 'message' => 'Tələbə qrupa əlavə edildi.'], 200);
    }

    public static function remove_student_from_group($request) {
        global $wpdb;
        $gid = absint($request['id']);
        $sid = absint($request['student_id']);

        $wpdb->delete($wpdb->prefix . 'ej_group_students', ['group_id' => $gid, 'student_id' => $sid]);
        return new WP_REST_Response(['success' => true, 'message' => 'Tələbə qrupdan çıxarıldı.'], 200);
    }

    // ===== STUDENTS =====
    public static function get_students($request) {
        global $wpdb;
        $search = sanitize_text_field($request->get_param('search'));
        $group_id = absint($request->get_param('group_id'));

        $sql = "SELECT s.*, g.id as group_id, g.name as group_name 
                FROM {$wpdb->prefix}ej_students s 
                LEFT JOIN {$wpdb->prefix}ej_group_students gs ON s.id = gs.student_id 
                LEFT JOIN {$wpdb->prefix}ej_groups g ON gs.group_id = g.id 
                WHERE 1=1 ";
        $args = [];

        if ($group_id) {
            $sql .= " AND gs.group_id = %d ";
            $args[] = $group_id;
        }

        if (!empty($search)) {
            $like = '%' . $wpdb->esc_like($search) . '%';
            $sql .= " AND (s.first_name LIKE %s OR s.last_name LIKE %s OR s.student_code LIKE %s OR s.phone LIKE %s) ";
            $args[] = $like;
            $args[] = $like;
            $args[] = $like;
            $args[] = $like;
        }

        $sql .= " ORDER BY s.last_name ASC, s.first_name ASC LIMIT 200";

        $results = !empty($args) ? $wpdb->get_results($wpdb->prepare($sql, ...$args)) : $wpdb->get_results($sql);
        return new WP_REST_Response(['success' => true, 'data' => $results], 200);
    }

    public static function create_student($request) {
        global $wpdb;
        $first_name = sanitize_text_field($request->get_param('first_name'));
        $last_name = sanitize_text_field($request->get_param('last_name'));
        $father_name = sanitize_text_field($request->get_param('father_name'));
        $phone = sanitize_text_field($request->get_param('phone'));
        $address = sanitize_textarea_field($request->get_param('address'));
        $student_code = sanitize_text_field($request->get_param('student_code'));
        $note = sanitize_textarea_field($request->get_param('note'));
        $group_id = absint($request->get_param('group_id'));

        if (empty($first_name) || empty($last_name)) {
            return new WP_REST_Response(['success' => false, 'message' => 'Ad və soyad vacibdir.'], 400);
        }

        $wpdb->insert($wpdb->prefix . 'ej_students', [
            'first_name' => $first_name,
            'last_name' => $last_name,
            'father_name' => $father_name,
            'phone' => $phone,
            'address' => $address,
            'student_code' => $student_code,
            'note' => $note,
            'created_at' => current_time('mysql')
        ]);

        $student_id = $wpdb->insert_id;

        if ($group_id) {
            $wpdb->insert($wpdb->prefix . 'ej_group_students', [
                'group_id' => $group_id,
                'student_id' => $student_id,
                'created_at' => current_time('mysql')
            ]);
        }

        return new WP_REST_Response([
            'success' => true,
            'message' => 'Tələbə uğurla əlavə edildi.',
            'student_id' => $student_id
        ], 201);
    }

    public static function update_student($request) {
        global $wpdb;
        $sid = absint($request['id']);
        $student = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}ej_students WHERE id = %d", $sid));
        if (!$student) {
            return new WP_REST_Response(['success' => false, 'message' => 'Tələbə tapılmadı.'], 404);
        }

        $data = [];
        if ($request->has_param('first_name')) $data['first_name'] = sanitize_text_field($request->get_param('first_name'));
        if ($request->has_param('last_name')) $data['last_name'] = sanitize_text_field($request->get_param('last_name'));
        if ($request->has_param('father_name')) $data['father_name'] = sanitize_text_field($request->get_param('father_name'));
        if ($request->has_param('phone')) $data['phone'] = sanitize_text_field($request->get_param('phone'));
        if ($request->has_param('address')) $data['address'] = sanitize_textarea_field($request->get_param('address'));
        if ($request->has_param('student_code')) $data['student_code'] = sanitize_text_field($request->get_param('student_code'));
        if ($request->has_param('note')) $data['note'] = sanitize_textarea_field($request->get_param('note'));

        if (!empty($data)) {
            $wpdb->update($wpdb->prefix . 'ej_students', $data, ['id' => $sid]);
        }

        if ($request->has_param('group_id')) {
            $group_id = absint($request->get_param('group_id'));
            $wpdb->delete($wpdb->prefix . 'ej_group_students', ['student_id' => $sid]);
            if ($group_id) {
                $wpdb->insert($wpdb->prefix . 'ej_group_students', ['group_id' => $group_id, 'student_id' => $sid]);
            }
        }

        return new WP_REST_Response(['success' => true, 'message' => 'Tələbə məlumatları yeniləndi.'], 200);
    }

    public static function delete_student($request) {
        global $wpdb;
        $sid = absint($request['id']);
        $wpdb->delete($wpdb->prefix . 'ej_group_students', ['student_id' => $sid]);
        $wpdb->delete($wpdb->prefix . 'ej_attendance', ['student_id' => $sid]);
        $wpdb->delete($wpdb->prefix . 'ej_grades', ['student_id' => $sid]);
        $wpdb->delete($wpdb->prefix . 'ej_students', ['id' => $sid]);
        return new WP_REST_Response(['success' => true, 'message' => 'Tələbə silindi.'], 200);
    }

    // ===== SUBJECTS =====
    public static function get_subjects($request) {
        global $wpdb;
        $subjects = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}ej_subjects ORDER BY name ASC");
        return new WP_REST_Response(['success' => true, 'data' => $subjects], 200);
    }

    public static function create_subject($request) {
        global $wpdb;
        $name = sanitize_text_field($request->get_param('name'));
        if (empty($name)) {
            return new WP_REST_Response(['success' => false, 'message' => 'Fənn adı boş ola bilməz.'], 400);
        }

        $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}ej_subjects WHERE name = %s", $name));
        if ($exists) {
            return new WP_REST_Response(['success' => false, 'message' => 'Bu adda fənn artıq mövcuddur.'], 400);
        }

        $wpdb->insert($wpdb->prefix . 'ej_subjects', ['name' => $name, 'created_at' => current_time('mysql')]);
        return new WP_REST_Response(['success' => true, 'message' => 'Fənn yaradıldı.', 'subject_id' => $wpdb->insert_id], 201);
    }

    public static function update_subject($request) {
        global $wpdb;
        $sid = absint($request['id']);
        $name = sanitize_text_field($request->get_param('name'));
        if (empty($name)) return new WP_REST_Response(['success' => false, 'message' => 'Fənn adı tələb olunur.'], 400);

        $wpdb->update($wpdb->prefix . 'ej_subjects', ['name' => $name], ['id' => $sid]);
        return new WP_REST_Response(['success' => true, 'message' => 'Fənn adı yeniləndi.'], 200);
    }

    public static function delete_subject($request) {
        global $wpdb;
        $sid = absint($request['id']);
        $wpdb->delete($wpdb->prefix . 'ej_group_subjects', ['subject_id' => $sid]);
        $wpdb->delete($wpdb->prefix . 'ej_teacher_subjects', ['subject_id' => $sid]);
        $wpdb->delete($wpdb->prefix . 'ej_subjects', ['id' => $sid]);
        return new WP_REST_Response(['success' => true, 'message' => 'Fənn silindi.'], 200);
    }

    // ===== ATTENDANCE =====
    public static function get_attendance($request) {
        global $wpdb;
        $group_id = absint($request->get_param('group_id'));
        $subject_id = absint($request->get_param('subject_id'));
        $lesson_date = sanitize_text_field($request->get_param('lesson_date') ?: current_time('Y-m-d'));
        $lesson_hour = max(1, min(12, absint($request->get_param('lesson_hour') ?: 1)));

        if (!$group_id || !$subject_id) {
            return new WP_REST_Response(['success' => false, 'message' => 'Qrup və fənn tələb olunur.'], 400);
        }

        // Get lesson record
        $lesson = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ej_lessons 
             WHERE group_id = %d AND subject_id = %d AND lesson_date = %s AND lesson_hour = %d AND is_exam = 0",
            $group_id, $subject_id, $lesson_date, $lesson_hour
        ));

        $students = $wpdb->get_results($wpdb->prepare(
            "SELECT s.id, s.first_name, s.last_name, s.father_name, s.student_code, s.wp_user_id 
             FROM {$wpdb->prefix}ej_students s 
             INNER JOIN {$wpdb->prefix}ej_group_students gs ON s.id = gs.student_id 
             WHERE gs.group_id = %d 
             ORDER BY s.last_name ASC, s.first_name ASC",
            $group_id
        ));

        $attendance_map = [];
        $already_saved = false;
        if ($lesson) {
            $records = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}ej_attendance WHERE lesson_id = %d",
                $lesson->id
            ));
            if (!empty($records)) {
                $already_saved = true;
            }
            foreach ($records as $r) {
                $attendance_map[$r->student_id] = [
                    'present' => (int)$r->present,
                    'absence_reason' => $r->absence_reason ?: 'unexcused',
                    'note' => $r->note ?: ''
                ];
            }
        }

        $list = [];
        foreach ($students as $st) {
            $att = $attendance_map[$st->id] ?? [
                'present' => 1,
                'absence_reason' => 'unexcused',
                'note' => ''
            ];
            $list[] = [
                'student_id' => (int)$st->id,
                'first_name' => $st->first_name,
                'last_name' => $st->last_name,
                'father_name' => $st->father_name,
                'student_code' => $st->student_code,
                'wp_user_id' => $st->wp_user_id ? (int)$st->wp_user_id : null,
                'present' => $att['present'],
                'absence_reason' => $att['absence_reason'],
                'note' => $att['note']
            ];
        }

        return new WP_REST_Response([
            'success' => true,
            'lesson_id' => $lesson ? (int)$lesson->id : null,
            'lesson_topic' => $lesson ? $lesson->title : '',
            'is_locked' => false,
            'time_locked' => false,
            'already_saved' => $already_saved,
            'time_window' => EJ_Permissions::get_attendance_window($lesson_hour),
            'server_date' => current_time('Y-m-d'),
            'server_time' => current_time('H:i:s'),
            'all_windows' => EJ_Permissions::get_attendance_time_windows(),
            'group_id' => $group_id,
            'subject_id' => $subject_id,
            'lesson_date' => $lesson_date,
            'lesson_hour' => $lesson_hour,
            'records' => $list
        ], 200);
    }

    public static function get_attendance_windows($request) {
        return new WP_REST_Response([
            'success' => true,
            'data' => [
                'server_date' => current_time('Y-m-d'),
                'server_time' => current_time('H:i:s'),
                'windows' => EJ_Permissions::get_attendance_time_windows()
            ]
        ], 200);
    }

    public static function save_attendance_windows($request) {
        $incoming = (array)($request->get_param('windows') ?: []);
        $windows = [];

        foreach ($incoming as $key => $item) {
            if (!is_array($item)) continue;
            $h = isset($item['lesson_hour']) ? absint($item['lesson_hour']) : absint($key);
            if ($h < 1 || $h > 12) continue;

            $start = isset($item['start']) ? trim(sanitize_text_field($item['start'])) : '';
            $end = isset($item['end']) ? trim(sanitize_text_field($item['end'])) : '';

            if (
                $start !== '' &&
                $end !== '' &&
                preg_match('/^\d{2}:\d{2}$/', $start) &&
                preg_match('/^\d{2}:\d{2}$/', $end)
            ) {
                $windows[$h] = ['start' => $start, 'end' => $end];
            }
        }

        update_option('ej_attendance_time_windows', $windows, false);

        return new WP_REST_Response([
            'success' => true,
            'message' => 'Davamiyyət vaxtları yadda saxlanıldı.',
            'data' => [
                'server_date' => current_time('Y-m-d'),
                'server_time' => current_time('H:i:s'),
                'windows' => EJ_Permissions::get_attendance_time_windows()
            ]
        ], 200);
    }

    public static function save_attendance($request) {
        $user = EJ_Permissions::get_current_user_from_request($request);
        if (is_wp_error($user)) return $user;

        global $wpdb;
        $group_id = absint($request->get_param('group_id'));
        $subject_id = absint($request->get_param('subject_id'));
        $lesson_date = sanitize_text_field($request->get_param('lesson_date') ?: current_time('Y-m-d'));
        $lesson_hour = max(1, min(12, absint($request->get_param('lesson_hour') ?: 1)));
        $lesson_topic = sanitize_text_field($request->get_param('lesson_topic') ?: '');
        $records = (array)($request->get_param('records') ?: []);

        if (!$group_id || !$subject_id || !$lesson_date) {
            return new WP_REST_Response(['success' => false, 'message' => 'Qrup, fənn və tarix tələb olunur.'], 400);
        }

        $table_lessons = $wpdb->prefix . 'ej_lessons';
        $lesson_id = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table_lessons WHERE group_id = %d AND subject_id = %d AND lesson_date = %s AND lesson_hour = %d AND is_exam = 0",
            $group_id, $subject_id, $lesson_date, $lesson_hour
        ));

        if (!$lesson_id) {
            $lesson_insert = array_merge([
                'group_id' => $group_id,
                'subject_id' => $subject_id,
                'lesson_date' => $lesson_date,
                'lesson_hour' => $lesson_hour,
                'is_exam' => 0,
                'title' => $lesson_topic ?: 'Dərs',
                'created_at' => current_time('mysql')
            ], EJ_Permissions::get_actor_columns_data($table_lessons, $user, null));
            $wpdb->insert($table_lessons, $lesson_insert);
            $lesson_id = $wpdb->insert_id;
        } else {
            $existing_lesson_row = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table_lessons WHERE id = %d",
                $lesson_id
            ));
            $lesson_update = EJ_Permissions::get_actor_columns_data($table_lessons, $user, $existing_lesson_row);
            if (!empty($lesson_topic)) {
                $lesson_update['title'] = $lesson_topic;
            }
            if (!empty($lesson_update)) {
                $wpdb->update($table_lessons, $lesson_update, ['id' => $lesson_id]);
            }
        }

        $table_att = $wpdb->prefix . 'ej_attendance';
        foreach ($records as $item) {
            $sid = absint($item['student_id'] ?? 0);
            if (!$sid) continue;

            $present = !empty($item['present']) ? 1 : 0;
            $reason = in_array($item['absence_reason'] ?? '', ['excused', 'unexcused'], true) ? $item['absence_reason'] : 'unexcused';
            $note = sanitize_textarea_field($item['note'] ?? '');

            $existing_att_row = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table_att WHERE lesson_id = %d AND student_id = %d",
                $lesson_id, $sid
            ));

            $att_data = array_merge([
                'present' => $present,
                'absence_reason' => $reason,
                'note' => $note
            ], EJ_Permissions::get_actor_columns_data($table_att, $user, $existing_att_row));

            if ($existing_att_row) {
                $wpdb->update($table_att, $att_data, ['id' => $existing_att_row->id]);
            } else {
                $wpdb->insert($table_att, array_merge($att_data, ['lesson_id' => $lesson_id, 'student_id' => $sid, 'created_at' => current_time('mysql')]));
            }
        }

        return new WP_REST_Response([
            'success' => true,
            'message' => 'Davamiyyət və keçilən mövzu uğurla saxlanıldı.',
            'lesson_id' => (int)$lesson_id,
            'lesson_topic' => $lesson_topic
        ], 200);
    }

    // ===== GRADES =====
    public static function get_grades($request) {
        global $wpdb;
        $group_id = absint($request->get_param('group_id'));
        $subject_id = absint($request->get_param('subject_id'));
        $lesson_date = sanitize_text_field($request->get_param('lesson_date') ?: current_time('Y-m-d'));

        if (!$group_id || !$subject_id) {
            return new WP_REST_Response(['success' => false, 'message' => 'Qrup və fənn tələb olunur.'], 400);
        }

        $lesson = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ej_lessons 
             WHERE group_id = %d AND subject_id = %d AND lesson_date = %s AND is_exam = 1",
            $group_id, $subject_id, $lesson_date
        ));

        $students = $wpdb->get_results($wpdb->prepare(
            "SELECT s.id, s.first_name, s.last_name, s.father_name, s.student_code 
             FROM {$wpdb->prefix}ej_students s 
             INNER JOIN {$wpdb->prefix}ej_group_students gs ON s.id = gs.student_id 
             WHERE gs.group_id = %d 
             ORDER BY s.last_name ASC, s.first_name ASC",
            $group_id
        ));

        $grade_map = [];
        if ($lesson) {
            $grades = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}ej_grades WHERE lesson_id = %d",
                $lesson->id
            ));
            foreach ($grades as $g) {
                $grade_map[$g->student_id] = [
                    'grade' => $g->grade,
                    'note' => $g->note ?: ''
                ];
            }
        }

        $list = [];
        foreach ($students as $st) {
            $item = $grade_map[$st->id] ?? ['grade' => null, 'note' => ''];
            $list[] = [
                'student_id' => (int)$st->id,
                'first_name' => $st->first_name,
                'last_name' => $st->last_name,
                'grade' => $item['grade'],
                'note' => $item['note']
            ];
        }

        return new WP_REST_Response([
            'success' => true,
            'lesson_id' => $lesson ? (int)$lesson->id : null,
            'records' => $list
        ], 200);
    }

    public static function save_grades($request) {
        $user = EJ_Permissions::get_current_user_from_request($request);
        if (is_wp_error($user)) return $user;

        global $wpdb;
        $group_id = absint($request->get_param('group_id'));
        $subject_id = absint($request->get_param('subject_id'));
        $lesson_date = sanitize_text_field($request->get_param('lesson_date') ?: current_time('Y-m-d'));
        $records = (array)($request->get_param('records') ?: []);

        $table_lessons = $wpdb->prefix . 'ej_lessons';
        $lesson_id = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table_lessons WHERE group_id = %d AND subject_id = %d AND lesson_date = %s AND is_exam = 1",
            $group_id, $subject_id, $lesson_date
        ));

        if (!$lesson_id) {
            $lesson_insert = array_merge([
                'group_id' => $group_id,
                'subject_id' => $subject_id,
                'lesson_date' => $lesson_date,
                'lesson_hour' => 1,
                'is_exam' => 1,
                'title' => 'Qiymətləndirmə',
                'created_at' => current_time('mysql')
            ], EJ_Permissions::get_actor_columns_data($table_lessons, $user, null));
            $wpdb->insert($table_lessons, $lesson_insert);
            $lesson_id = $wpdb->insert_id;
        } else {
            $existing_lesson_row = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table_lessons WHERE id = %d",
                $lesson_id
            ));
            $lesson_update = EJ_Permissions::get_actor_columns_data($table_lessons, $user, $existing_lesson_row);
            if (!empty($lesson_update)) {
                $wpdb->update($table_lessons, $lesson_update, ['id' => $lesson_id]);
            }
        }

        $table_grades = $wpdb->prefix . 'ej_grades';
        foreach ($records as $item) {
            $sid = absint($item['student_id'] ?? 0);
            if (!$sid) continue;

            $val = isset($item['grade']) && $item['grade'] !== '' ? floatval($item['grade']) : null;
            $note = sanitize_textarea_field($item['note'] ?? '');

            $existing_row = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM $table_grades WHERE lesson_id = %d AND student_id = %d",
                $lesson_id, $sid
            ));

            $g_data = array_merge(
                ['grade' => $val, 'note' => $note ?: null],
                EJ_Permissions::get_actor_columns_data($table_grades, $user, $existing_row)
            );
            if ($existing_row) {
                $wpdb->update($table_grades, $g_data, ['id' => $existing_row->id]);
            } else {
                $wpdb->insert($table_grades, array_merge($g_data, ['lesson_id' => $lesson_id, 'student_id' => $sid, 'created_at' => current_time('mysql')]));
            }
        }

        return new WP_REST_Response(['success' => true, 'message' => 'Qiymətlər yadda saxlanıldı.'], 200);
    }

    // ===== LESSON TOPICS =====
    public static function get_lesson_topics($request) {
        global $wpdb;
        $date = sanitize_text_field($request->get_param('date'));
        $group_id = absint($request->get_param('group_id'));
        $subject_id = absint($request->get_param('subject_id'));
        $search = sanitize_text_field($request->get_param('search'));

        $sql = "SELECT l.id, l.lesson_date, l.lesson_hour, l.title as topic, l.is_exam, 
                       g.name as group_name, s.name as subject_name, u.display_name as teacher_name 
                FROM {$wpdb->prefix}ej_lessons l 
                LEFT JOIN {$wpdb->prefix}ej_groups g ON l.group_id = g.id 
                LEFT JOIN {$wpdb->prefix}ej_subjects s ON l.subject_id = s.id 
                LEFT JOIN {$wpdb->users} u ON g.teacher_user_id = u.ID 
                WHERE 1=1 ";
        $args = [];

        if ($date) { $sql .= " AND l.lesson_date = %s "; $args[] = $date; }
        if ($group_id) { $sql .= " AND l.group_id = %d "; $args[] = $group_id; }
        if ($subject_id) { $sql .= " AND l.subject_id = %d "; $args[] = $subject_id; }
        if (!empty($search)) {
            $sql .= " AND l.title LIKE %s ";
            $args[] = '%' . $wpdb->esc_like($search) . '%';
        }

        $sql .= " ORDER BY l.lesson_date DESC, l.lesson_hour ASC LIMIT 100";
        $results = !empty($args) ? $wpdb->get_results($wpdb->prepare($sql, ...$args)) : $wpdb->get_results($sql);

        return new WP_REST_Response(['success' => true, 'data' => $results], 200);
    }

    public static function save_lesson_topic($request) {
        global $wpdb;
        $lesson_id = absint($request->get_param('lesson_id'));
        $topic = sanitize_text_field($request->get_param('topic'));

        if ($lesson_id && !empty($topic)) {
            $wpdb->update($wpdb->prefix . 'ej_lessons', ['title' => $topic], ['id' => $lesson_id]);
            return new WP_REST_Response(['success' => true, 'message' => 'Dərs mövzusu yeniləndi.'], 200);
        }

        return new WP_REST_Response(['success' => false, 'message' => 'Dərs ID və mövzu mütləqdir.'], 400);
    }

    // ===== ATTENDANCE & PERFORMANCE REPORTS =====
    public static function get_reports($request) {
        global $wpdb;
        $group_id = absint($request->get_param('group_id'));
        $start_date = sanitize_text_field($request->get_param('start_date'));
        $end_date = sanitize_text_field($request->get_param('end_date'));
        $subject_id = absint($request->get_param('subject_id'));

        // Query groups
        if ($group_id > 0) {
            $groups = $wpdb->get_results($wpdb->prepare(
                "SELECT id, name FROM {$wpdb->prefix}ej_groups WHERE id = %d ORDER BY name ASC",
                $group_id
            ));
        } else {
            $groups = $wpdb->get_results(
                "SELECT id, name FROM {$wpdb->prefix}ej_groups ORDER BY name ASC"
            );
        }

        $group_reports = [];
        $total_all_lessons = 0;
        $total_all_present = 0;
        $total_all_absent = 0;
        $total_all_excused = 0;
        $total_all_unexcused = 0;

        foreach ($groups as $g) {
            $gid = (int)$g->id;

            // Date filtering conditions on lessons
            $date_where = "";
            $date_args = [];
            if ($start_date && $end_date) {
                $date_where = " AND l.lesson_date >= %s AND l.lesson_date <= %s";
                $date_args = [$start_date, $end_date];
            } elseif ($start_date) {
                $date_where = " AND l.lesson_date >= %s";
                $date_args = [$start_date];
            } elseif ($end_date) {
                $date_where = " AND l.lesson_date <= %s";
                $date_args = [$end_date];
            }

            if ($subject_id > 0) {
                $date_where .= " AND l.subject_id = %d";
                $date_args[] = $subject_id;
            }

            // Total lessons count
            $lessons_sql = "SELECT COUNT(*) FROM {$wpdb->prefix}ej_lessons l WHERE l.group_id = %d AND l.is_exam = 0" . $date_where;
            $lessons_count = !empty($date_args) 
                ? (int)$wpdb->get_var($wpdb->prepare($lessons_sql, $gid, ...$date_args))
                : (int)$wpdb->get_var($wpdb->prepare($lessons_sql, $gid));

            // Present count
            $pres_sql = "SELECT COUNT(a.id) FROM {$wpdb->prefix}ej_attendance a 
                         INNER JOIN {$wpdb->prefix}ej_lessons l ON a.lesson_id = l.id 
                         WHERE l.group_id = %d AND a.present = 1" . $date_where;
            $present_count = !empty($date_args)
                ? (int)$wpdb->get_var($wpdb->prepare($pres_sql, $gid, ...$date_args))
                : (int)$wpdb->get_var($wpdb->prepare($pres_sql, $gid));

            // Excused count
            $exc_sql = "SELECT COUNT(a.id) FROM {$wpdb->prefix}ej_attendance a 
                        INNER JOIN {$wpdb->prefix}ej_lessons l ON a.lesson_id = l.id 
                        WHERE l.group_id = %d AND a.present = 0 AND a.absence_reason = 'excused'" . $date_where;
            $excused_count = !empty($date_args)
                ? (int)$wpdb->get_var($wpdb->prepare($exc_sql, $gid, ...$date_args))
                : (int)$wpdb->get_var($wpdb->prepare($exc_sql, $gid));

            // Unexcused count
            $unexc_sql = "SELECT COUNT(a.id) FROM {$wpdb->prefix}ej_attendance a 
                          INNER JOIN {$wpdb->prefix}ej_lessons l ON a.lesson_id = l.id 
                          WHERE l.group_id = %d AND a.present = 0 AND a.absence_reason = 'unexcused'" . $date_where;
            $unexcused_count = !empty($date_args)
                ? (int)$wpdb->get_var($wpdb->prepare($unexc_sql, $gid, ...$date_args))
                : (int)$wpdb->get_var($wpdb->prepare($unexc_sql, $gid));

            $absent_count = $excused_count + $unexcused_count;
            $total_records = $present_count + $absent_count;
            $attendance_percentage = $total_records > 0 ? round(($present_count / $total_records) * 100, 1) : 100.0;

            // Students in group
            $students = $wpdb->get_results($wpdb->prepare(
                "SELECT s.id, s.first_name, s.last_name, s.father_name, s.student_code, s.wp_user_id 
                 FROM {$wpdb->prefix}ej_students s 
                 INNER JOIN {$wpdb->prefix}ej_group_students gs ON s.id = gs.student_id 
                 WHERE gs.group_id = %d 
                 ORDER BY s.last_name ASC, s.first_name ASC",
                $gid
            ));

            $student_stats = [];
            foreach ($students as $st) {
                $sid = (int)$st->id;
                $st_pres_sql = "SELECT COUNT(a.id) FROM {$wpdb->prefix}ej_attendance a 
                                INNER JOIN {$wpdb->prefix}ej_lessons l ON a.lesson_id = l.id 
                                WHERE l.group_id = %d AND a.student_id = %d AND a.present = 1" . $date_where;
                $st_present = !empty($date_args)
                    ? (int)$wpdb->get_var($wpdb->prepare($st_pres_sql, $gid, $sid, ...$date_args))
                    : (int)$wpdb->get_var($wpdb->prepare($st_pres_sql, $gid, $sid));

                $st_exc_sql = "SELECT COUNT(a.id) FROM {$wpdb->prefix}ej_attendance a 
                               INNER JOIN {$wpdb->prefix}ej_lessons l ON a.lesson_id = l.id 
                               WHERE l.group_id = %d AND a.student_id = %d AND a.present = 0 AND a.absence_reason = 'excused'" . $date_where;
                $st_excused = !empty($date_args)
                    ? (int)$wpdb->get_var($wpdb->prepare($st_exc_sql, $gid, $sid, ...$date_args))
                    : (int)$wpdb->get_var($wpdb->prepare($st_exc_sql, $gid, $sid));

                $st_unexc_sql = "SELECT COUNT(a.id) FROM {$wpdb->prefix}ej_attendance a 
                                 INNER JOIN {$wpdb->prefix}ej_lessons l ON a.lesson_id = l.id 
                                 WHERE l.group_id = %d AND a.student_id = %d AND a.present = 0 AND a.absence_reason = 'unexcused'" . $date_where;
                $st_unexcused = !empty($date_args)
                    ? (int)$wpdb->get_var($wpdb->prepare($st_unexc_sql, $gid, $sid, ...$date_args))
                    : (int)$wpdb->get_var($wpdb->prepare($st_unexc_sql, $gid, $sid));

                $st_grade_sql = "SELECT AVG(g.grade) FROM {$wpdb->prefix}ej_grades g 
                                 INNER JOIN {$wpdb->prefix}ej_lessons l ON g.lesson_id = l.id 
                                 WHERE l.group_id = %d AND g.student_id = %d AND g.grade IS NOT NULL" . $date_where;
                $st_avg_grade = !empty($date_args)
                    ? $wpdb->get_var($wpdb->prepare($st_grade_sql, $gid, $sid, ...$date_args))
                    : $wpdb->get_var($wpdb->prepare($st_grade_sql, $gid, $sid));

                $st_total = $st_present + $st_excused + $st_unexcused;
                $st_pct = $st_total > 0 ? round(($st_present / $st_total) * 100, 1) : 100.0;

                $student_stats[] = [
                    'student_id' => $sid,
                    'full_name' => trim($st->last_name . ' ' . $st->first_name . ' ' . ($st->father_name ?: '')),
                    'student_code' => $st->student_code ?: '-',
                    'wp_user_id' => $st->wp_user_id ? (string)$st->wp_user_id : null,
                    'present_hours' => $st_present,
                    'absent_excused' => $st_excused,
                    'absent_unexcused' => $st_unexcused,
                    'total_absent' => ($st_excused + $st_unexcused),
                    'attendance_percentage' => $st_pct,
                    'average_grade' => $st_avg_grade ? round(floatval($st_avg_grade), 1) : null
                ];
            }

            $group_reports[] = [
                'group_id' => $gid,
                'group_name' => $g->name,
                'lessons_count' => $lessons_count,
                'present_count' => $present_count,
                'absent_count' => $absent_count,
                'excused_count' => $excused_count,
                'unexcused_count' => $unexcused_count,
                'attendance_percentage' => $attendance_percentage,
                'students' => $student_stats
            ];

            $total_all_lessons += $lessons_count;
            $total_all_present += $present_count;
            $total_all_absent += $absent_count;
            $total_all_excused += $excused_count;
            $total_all_unexcused += $unexcused_count;
        }

        $all_records = $total_all_present + $total_all_absent;
        $overall_percentage = $all_records > 0 ? round(($total_all_present / $all_records) * 100, 1) : 100.0;

        return new WP_REST_Response([
            'success' => true,
            'data' => [
                'teacher_name' => 'Bütün Müəssisə (Admin İcmalı)',
                'total_groups' => count($groups),
                'total_lessons' => $total_all_lessons,
                'total_present' => $total_all_present,
                'total_absent' => $total_all_absent,
                'total_excused' => $total_all_excused,
                'total_unexcused' => $total_all_unexcused,
                'overall_percentage' => $overall_percentage,
                'groups' => $group_reports
            ]
        ], 200);
    }
}
