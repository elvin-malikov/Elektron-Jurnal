<?php
if (!defined('ABSPATH')) {
    exit;
}

class EJ_Teacher_API {

    public static function register_routes() {
        $check_teacher = ['EJ_Permissions', 'check_teacher_or_admin_permission'];

        // Teacher dashboard
        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/teacher/dashboard', [
            'methods' => 'GET',
            'callback' => [__CLASS__, 'get_dashboard'],
            'permission_callback' => $check_teacher,
        ]);

        // Teacher's assigned groups
        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/teacher/groups', [
            'methods' => 'GET',
            'callback' => [__CLASS__, 'get_my_groups'],
            'permission_callback' => $check_teacher,
        ]);

        // Teacher's assigned subjects
        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/teacher/subjects', [
            'methods' => 'GET',
            'callback' => [__CLASS__, 'get_my_subjects'],
            'permission_callback' => $check_teacher,
        ]);

        // Students in teacher's assigned groups
        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/teacher/students', [
            'methods' => 'GET',
            'callback' => [__CLASS__, 'get_my_students'],
            'permission_callback' => $check_teacher,
        ]);

        // Attendance & Topics
        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/teacher/attendance', [
            [
                'methods' => 'GET',
                'callback' => [__CLASS__, 'get_attendance'],
                'permission_callback' => $check_teacher,
            ],
            [
                'methods' => 'POST',
                'callback' => [__CLASS__, 'save_attendance'],
                'permission_callback' => $check_teacher,
            ]
        ]);

        // Attendance time windows configured in WordPress (ej_attendance_time_windows)
        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/teacher/attendance-windows', [
            'methods' => 'GET',
            'callback' => [__CLASS__, 'get_attendance_windows'],
            'permission_callback' => $check_teacher,
        ]);

        // Lesson Topics (Dərs mövzuları)
        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/teacher/lesson-topics', [
            [
                'methods' => 'GET',
                'callback' => [__CLASS__, 'get_lesson_topics'],
                'permission_callback' => $check_teacher,
            ],
            [
                'methods' => 'POST',
                'callback' => [__CLASS__, 'save_lesson_topic'],
                'permission_callback' => $check_teacher,
            ]
        ]);

        // Grades
        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/teacher/grades', [
            [
                'methods' => 'GET',
                'callback' => [__CLASS__, 'get_grades'],
                'permission_callback' => $check_teacher,
            ],
            [
                'methods' => 'POST',
                'callback' => [__CLASS__, 'save_grades'],
                'permission_callback' => $check_teacher,
            ]
        ]);

        // Teacher Reports (Hesabatlar)
        register_rest_route(EJ_MOBILE_API_NAMESPACE, '/teacher/reports', [
            'methods' => 'GET',
            'callback' => [__CLASS__, 'get_reports'],
            'permission_callback' => $check_teacher,
        ]);
    }

    public static function get_dashboard($request) {
        $user = EJ_Permissions::get_current_user_from_request($request);
        if (is_wp_error($user)) return $user;

        global $wpdb;
        $uid = $user->ID;
        $today = current_time('Y-m-d');

        $group_ids = EJ_Permissions::get_teacher_group_ids($uid);
        if (!empty($group_ids)) {
            $in_clause = implode(',', $group_ids);
            $assigned_groups = $wpdb->get_results(
                "SELECT id, name FROM {$wpdb->prefix}ej_groups WHERE id IN ($in_clause) ORDER BY name ASC"
            );
        } else {
            $assigned_groups = [];
        }

        $assigned_subjects = $wpdb->get_results($wpdb->prepare(
            "SELECT s.id, s.name FROM {$wpdb->prefix}ej_subjects s 
             INNER JOIN {$wpdb->prefix}ej_teacher_subjects ts ON s.id = ts.subject_id 
             WHERE ts.teacher_user_id = %d",
            $uid
        ));

        $total_students = 0;
        if (!empty($group_ids)) {
            $in_clause = implode(',', $group_ids);
            $total_students = (int)$wpdb->get_var(
                "SELECT COUNT(DISTINCT student_id) FROM {$wpdb->prefix}ej_group_students WHERE group_id IN ($in_clause)"
            );
        }

        // Today's lessons
        $today_lessons = [];
        if (!empty($group_ids)) {
            $in_clause = implode(',', $group_ids);
            $today_lessons = $wpdb->get_results($wpdb->prepare(
                "SELECT l.id, l.lesson_date, l.lesson_hour, l.title as topic, g.name as group_name, s.name as subject_name 
                 FROM {$wpdb->prefix}ej_lessons l 
                 LEFT JOIN {$wpdb->prefix}ej_groups g ON l.group_id = g.id 
                 LEFT JOIN {$wpdb->prefix}ej_subjects s ON l.subject_id = s.id 
                 WHERE l.group_id IN ($in_clause) AND l.lesson_date = %s 
                 ORDER BY l.lesson_hour ASC",
                $today
            ));
        }

        return new WP_REST_Response([
            'success' => true,
            'data' => [
                'teacher_name' => $user->display_name,
                'groups_count' => count($assigned_groups),
                'subjects_count' => count($assigned_subjects),
                'students_count' => $total_students,
                'today_lessons_count' => count($today_lessons),
                'groups' => $assigned_groups,
                'subjects' => $assigned_subjects,
                'today_lessons' => $today_lessons
            ]
        ], 200);
    }

    public static function get_my_groups($request) {
        $user = EJ_Permissions::get_current_user_from_request($request);
        if (is_wp_error($user)) return $user;

        global $wpdb;
        $uid = (int)$user->ID;

        // Retrieve all groups assigned to this teacher across all multi-teacher mechanisms
        $group_ids = EJ_Permissions::get_teacher_group_ids($uid);

        if (!empty($group_ids)) {
            $in_clause = implode(',', $group_ids);
            $groups = $wpdb->get_results(
                "SELECT * FROM {$wpdb->prefix}ej_groups WHERE id IN ($in_clause) ORDER BY name ASC"
            );
        } else {
            $groups = [];
        }

        $result = [];
        foreach ($groups as $g) {
            $student_count = (int)$wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}ej_group_students WHERE group_id = %d",
                $g->id
            ));

            // 1. Group's assigned subjects
            $group_subjects = $wpdb->get_results($wpdb->prepare(
                "SELECT s.id, s.name FROM {$wpdb->prefix}ej_subjects s 
                 INNER JOIN {$wpdb->prefix}ej_group_subjects gs ON s.id = gs.subject_id 
                 WHERE gs.group_id = %d ORDER BY s.name ASC",
                $g->id
            ));

            // 2. Teacher's specific subjects
            $teacher_subjects = $wpdb->get_results($wpdb->prepare(
                "SELECT s.id, s.name FROM {$wpdb->prefix}ej_subjects s 
                 INNER JOIN {$wpdb->prefix}ej_teacher_subjects ts ON s.id = ts.subject_id 
                 WHERE ts.teacher_user_id = %d ORDER BY s.name ASC",
                $uid
            ));

            if (!empty($group_subjects) && !empty($teacher_subjects)) {
                $t_sub_ids = array_map(function($s) { return (int)$s->id; }, $teacher_subjects);
                $common = array_filter($group_subjects, function($s) use ($t_sub_ids) {
                    return in_array((int)$s->id, $t_sub_ids, true);
                });
                $subjects = !empty($common) ? array_values($common) : $group_subjects;
            } elseif (!empty($group_subjects)) {
                $subjects = $group_subjects;
            } elseif (!empty($teacher_subjects)) {
                $subjects = $teacher_subjects;
            } else {
                // If neither has explicit restrictions, allow all active school subjects so teacher is never left empty
                $subjects = $wpdb->get_results("SELECT id, name FROM {$wpdb->prefix}ej_subjects ORDER BY name ASC");
            }

            $formatted_subjects = [];
            foreach ($subjects as $sub) {
                $formatted_subjects[] = [
                    'id' => (int)$sub->id,
                    'name' => $sub->name
                ];
            }

            $group_teachers = EJ_Permissions::get_group_teachers($g->id);
            $teacher_name = !empty($group_teachers) 
                ? implode(', ', array_column($group_teachers, 'name')) 
                : ($user->display_name ?: 'Müəllim');
            $teacher_ids = !empty($group_teachers) 
                ? array_column($group_teachers, 'id') 
                : [(int)$uid];

            $result[] = [
                'id' => (int)$g->id,
                'name' => $g->name,
                'year' => (int)$g->year,
                'teacher_user_id' => (int)$uid,
                'teacher_name' => $teacher_name,
                'teachers' => $group_teachers,
                'teacher_user_ids' => $teacher_ids,
                'students_count' => $student_count,
                'subjects' => $formatted_subjects
            ];
        }

        return new WP_REST_Response(['success' => true, 'data' => $result], 200);
    }

    public static function get_my_subjects($request) {
        $user = EJ_Permissions::get_current_user_from_request($request);
        if (is_wp_error($user)) return $user;

        global $wpdb;
        $uid = (int)$user->ID;
        $subjects = $wpdb->get_results($wpdb->prepare(
            "SELECT s.id, s.name FROM {$wpdb->prefix}ej_subjects s 
             INNER JOIN {$wpdb->prefix}ej_teacher_subjects ts ON s.id = ts.subject_id 
             WHERE ts.teacher_user_id = %d ORDER BY s.name ASC",
            $uid
        ));

        if (empty($subjects)) {
            // Get subjects assigned to teacher's groups
            $subjects = $wpdb->get_results($wpdb->prepare(
                "SELECT DISTINCT s.id, s.name FROM {$wpdb->prefix}ej_subjects s
                 INNER JOIN {$wpdb->prefix}ej_group_subjects gs ON s.id = gs.subject_id
                 INNER JOIN {$wpdb->prefix}ej_groups g ON gs.group_id = g.id
                 WHERE g.teacher_user_id = %d ORDER BY s.name ASC",
                $uid
            ));
        }

        if (empty($subjects)) {
            $subjects = $wpdb->get_results("SELECT id, name FROM {$wpdb->prefix}ej_subjects ORDER BY name ASC");
        }

        $formatted = [];
        foreach ($subjects as $s) {
            $formatted[] = [
                'id' => (int)$s->id,
                'name' => $s->name
            ];
        }

        return new WP_REST_Response(['success' => true, 'data' => $formatted], 200);
    }

    public static function get_my_students($request) {
        $user = EJ_Permissions::get_current_user_from_request($request);
        if (is_wp_error($user)) return $user;

        global $wpdb;
        $group_id = absint($request->get_param('group_id'));
        $uid = (int)$user->ID;

        if ($group_id) {
            $students = $wpdb->get_results($wpdb->prepare(
                "SELECT s.id, s.first_name, s.last_name, s.father_name, s.student_code, s.phone, s.wp_user_id, gs.group_id, g.name as group_name 
                 FROM {$wpdb->prefix}ej_students s 
                 INNER JOIN {$wpdb->prefix}ej_group_students gs ON s.id = gs.student_id 
                 INNER JOIN {$wpdb->prefix}ej_groups g ON gs.group_id = g.id 
                 WHERE gs.group_id = %d 
                 ORDER BY s.last_name ASC, s.first_name ASC",
                $group_id
            ));
        } else {
            $group_ids = EJ_Permissions::get_teacher_group_ids($uid);

            if (!empty($group_ids)) {
                $in_clause = implode(',', $group_ids);
                $students = $wpdb->get_results(
                    "SELECT s.id, s.first_name, s.last_name, s.father_name, s.student_code, s.phone, s.wp_user_id, gs.group_id, g.name as group_name 
                     FROM {$wpdb->prefix}ej_students s 
                     INNER JOIN {$wpdb->prefix}ej_group_students gs ON s.id = gs.student_id 
                     INNER JOIN {$wpdb->prefix}ej_groups g ON gs.group_id = g.id 
                     WHERE gs.group_id IN ($in_clause) 
                     ORDER BY s.last_name ASC, s.first_name ASC"
                );
            } else {
                $students = [];
            }
        }

        $formatted = [];
        foreach ($students as $st) {
            $formatted[] = [
                'id' => (int)$st->id,
                'first_name' => $st->first_name,
                'last_name' => $st->last_name,
                'father_name' => $st->father_name,
                'student_code' => $st->student_code,
                'phone' => $st->phone,
                'wp_user_id' => $st->wp_user_id ? (int)$st->wp_user_id : null,
                'group_id' => (int)$st->group_id,
                'group_name' => $st->group_name
            ];
        }

        return new WP_REST_Response(['success' => true, 'data' => $formatted], 200);
    }

    public static function get_attendance_windows($request) {
        $user = EJ_Permissions::get_current_user_from_request($request);
        if (is_wp_error($user)) return $user;

        return new WP_REST_Response([
            'success' => true,
            'data' => [
                'server_date' => current_time('Y-m-d'),
                'server_time' => current_time('H:i:s'),
                'windows' => EJ_Permissions::get_attendance_time_windows()
            ]
        ], 200);
    }

    public static function get_attendance($request) {
        $user = EJ_Permissions::get_current_user_from_request($request);
        if (is_wp_error($user)) return $user;

        global $wpdb;
        $is_admin = EJ_Permissions::is_admin_user($user);
        $group_id = absint($request->get_param('group_id'));
        $subject_id = absint($request->get_param('subject_id'));
        $lesson_date = sanitize_text_field($request->get_param('lesson_date') ?: current_time('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $lesson_date)) {
            $lesson_date = current_time('Y-m-d');
        }
        $lesson_hour = max(1, min(12, absint($request->get_param('lesson_hour') ?: 1)));

        // Permissions check (Admins can access any group/subject)
        if (!$is_admin) {
            if (!EJ_Permissions::teacher_owns_group($user->ID, $group_id)) {
                return new WP_REST_Response(['success' => false, 'message' => 'Bu qrupa giriş icazəniz yoxdur.'], 403);
            }
            if (!EJ_Permissions::teacher_subject_allowed_for_group($user->ID, $group_id, $subject_id)) {
                return new WP_REST_Response(['success' => false, 'message' => 'Bu fənn sizə təyin edilməyib və ya bu qrup üçün aktiv deyil.'], 403);
            }
        }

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

        $lock_info = EJ_Permissions::check_teacher_attendance_lock($user, $lesson_date, $lesson_hour);
        $time_locked = $lock_info['time_locked'];
        $saved_locked = !$is_admin && $already_saved;
        $is_locked = $time_locked || $saved_locked;

        $lock_reason = $lock_info['lock_reason'];
        $lock_message = $lock_info['lock_message'];
        if (!$time_locked && $saved_locked) {
            $lock_reason = 'already_saved';
            $lock_message = 'Bu dərsin davamiyyəti artıq yadda saxlanılıb və dəyişdirilə bilməz. Düzəliş üçün administratora müraciət edin.';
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
            'is_locked' => $is_locked,
            'time_locked' => $time_locked,
            'already_saved' => $already_saved,
            'lock_reason' => $lock_reason,
            'lock_message' => $lock_message,
            'time_window' => $lock_info['window'],
            'server_date' => $lock_info['server_date'],
            'server_time' => $lock_info['server_time'],
            'all_windows' => EJ_Permissions::get_attendance_time_windows(),
            'group_id' => $group_id,
            'subject_id' => $subject_id,
            'lesson_date' => $lesson_date,
            'lesson_hour' => $lesson_hour,
            'records' => $list
        ], 200);
    }

    public static function save_attendance($request) {
        $user = EJ_Permissions::get_current_user_from_request($request);
        if (is_wp_error($user)) return $user;

        global $wpdb;
        $is_admin = EJ_Permissions::is_admin_user($user);
        $group_id = absint($request->get_param('group_id'));
        $subject_id = absint($request->get_param('subject_id'));
        $lesson_date = sanitize_text_field($request->get_param('lesson_date') ?: current_time('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $lesson_date)) {
            return new WP_REST_Response(['success' => false, 'message' => 'Tarix formatı yanlışdır.'], 400);
        }
        $lesson_hour = max(1, min(12, absint($request->get_param('lesson_hour') ?: 1)));
        $lesson_topic = sanitize_text_field($request->get_param('lesson_topic') ?: '');
        $records = (array)($request->get_param('records') ?: []);

        // Server-side lock check 1 & 2: same-day rule and configured attendance time window (Administrators bypass)
        $lock_info = EJ_Permissions::check_teacher_attendance_lock($user, $lesson_date, $lesson_hour);
        if ($lock_info['time_locked']) {
            return new WP_REST_Response([
                'success' => false,
                'code' => $lock_info['lock_reason'],
                'message' => $lock_info['lock_message'],
                'time_window' => $lock_info['window'],
                'server_date' => $lock_info['server_date'],
                'server_time' => $lock_info['server_time']
            ], 403);
        }

        // Server-side check 3: ownership (Administrators bypass)
        if (!$is_admin) {
            if (!EJ_Permissions::teacher_owns_group($user->ID, $group_id)) {
                return new WP_REST_Response(['success' => false, 'message' => 'Bu qrupa giriş icazəniz yoxdur.'], 403);
            }

            if (!EJ_Permissions::teacher_subject_allowed_for_group($user->ID, $group_id, $subject_id)) {
                return new WP_REST_Response(['success' => false, 'message' => 'Bu fənn sizə təyin edilməyib və ya seçilmiş qrupa bağlı deyil.'], 403);
            }
        }

        // Server-side lock check 4: already saved (Administrators can edit anytime)
        $table_lessons = $wpdb->prefix . 'ej_lessons';
        $existing_lesson_id = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table_lessons WHERE group_id = %d AND subject_id = %d AND lesson_date = %s AND lesson_hour = %d AND is_exam = 0",
            $group_id, $subject_id, $lesson_date, $lesson_hour
        ));

        if (!$is_admin && $existing_lesson_id) {
            $saved_count = (int)$wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}ej_attendance WHERE lesson_id = %d",
                $existing_lesson_id
            ));
            if ($saved_count > 0) {
                return new WP_REST_Response([
                    'success' => false,
                    'code' => 'already_saved',
                    'message' => 'Bu dərsin davamiyyəti artıq yadda saxlanılıb və dəyişdirilə bilməz. Düzəliş üçün administratora müraciət edin.'
                ], 403);
            }
        }

        if (!$existing_lesson_id) {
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
            $lesson_id = $existing_lesson_id;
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
                $wpdb->insert($table_att, array_merge($att_data, [
                    'lesson_id' => $lesson_id,
                    'student_id' => $sid,
                    'created_at' => current_time('mysql')
                ]));
            }
        }

        return new WP_REST_Response([
            'success' => true,
            'message' => 'Davamiyyət və keçilən mövzu uğurla qeyd edildi.',
            'lesson_id' => (int)$lesson_id,
            'lesson_topic' => $lesson_topic
        ], 200);
    }

    public static function get_lesson_topics($request) {
        $user = EJ_Permissions::get_current_user_from_request($request);
        if (is_wp_error($user)) return $user;

        global $wpdb;
        $assigned_groups = EJ_Permissions::get_teacher_group_ids($user->ID);

        if (empty($assigned_groups)) {
            return new WP_REST_Response(['success' => true, 'data' => []], 200);
        }

        $in_clause = implode(',', array_map('intval', $assigned_groups));
        $date = sanitize_text_field($request->get_param('date'));

        $sql = "SELECT l.id, l.lesson_date, l.lesson_hour, l.title as topic, l.is_exam, 
                       g.name as group_name, s.name as subject_name 
                FROM {$wpdb->prefix}ej_lessons l 
                LEFT JOIN {$wpdb->prefix}ej_groups g ON l.group_id = g.id 
                LEFT JOIN {$wpdb->prefix}ej_subjects s ON l.subject_id = s.id 
                WHERE l.group_id IN ($in_clause) ";
        $args = [];

        if ($date) {
            $sql .= " AND l.lesson_date = %s ";
            $args[] = $date;
        }

        $sql .= " ORDER BY l.lesson_date DESC, l.lesson_hour ASC LIMIT 100";
        $results = !empty($args) ? $wpdb->get_results($wpdb->prepare($sql, ...$args)) : $wpdb->get_results($sql);

        return new WP_REST_Response(['success' => true, 'data' => $results], 200);
    }

    public static function save_lesson_topic($request) {
        $user = EJ_Permissions::get_current_user_from_request($request);
        if (is_wp_error($user)) return $user;

        global $wpdb;
        $lesson_id = absint($request->get_param('lesson_id'));
        $topic = sanitize_text_field($request->get_param('topic'));

        if (!$lesson_id || empty($topic)) {
            return new WP_REST_Response(['success' => false, 'message' => 'Dərs ID və mövzu daxil edilməlidir.'], 400);
        }

        // Verify teacher owns the lesson's group
        $lesson = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}ej_lessons WHERE id = %d", $lesson_id));
        if (!$lesson || !EJ_Permissions::teacher_owns_group($user->ID, $lesson->group_id)) {
            return new WP_REST_Response(['success' => false, 'message' => 'Bu dərsə mövzu qeyd etmək hüququnuz yoxdur.'], 403);
        }

        $wpdb->update($wpdb->prefix . 'ej_lessons', ['title' => $topic], ['id' => $lesson_id]);
        return new WP_REST_Response(['success' => true, 'message' => 'Dərsin mövzusu uğurla saxlanıldı.'], 200);
    }

    public static function get_grades($request) {
        $user = EJ_Permissions::get_current_user_from_request($request);
        if (is_wp_error($user)) return $user;

        global $wpdb;
        $group_id = absint($request->get_param('group_id'));
        $subject_id = absint($request->get_param('subject_id'));
        $lesson_date = sanitize_text_field($request->get_param('lesson_date') ?: current_time('Y-m-d'));

        if (!EJ_Permissions::teacher_owns_group($user->ID, $group_id)) {
            return new WP_REST_Response(['success' => false, 'message' => 'Bu qrupa giriş icazəniz yoxdur.'], 403);
        }
        if (!EJ_Permissions::teacher_subject_allowed_for_group($user->ID, $group_id, $subject_id)) {
            return new WP_REST_Response(['success' => false, 'message' => 'Bu fənn sizə təyin edilməyib.'], 403);
        }

        $lesson = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}ej_lessons 
             WHERE group_id = %d AND subject_id = %d AND lesson_date = %s AND is_exam = 1",
            $group_id, $subject_id, $lesson_date
        ));

        $students = $wpdb->get_results($wpdb->prepare(
            "SELECT s.id, s.first_name, s.last_name, s.father_name, s.student_code, s.wp_user_id 
             FROM {$wpdb->prefix}ej_students s 
             INNER JOIN {$wpdb->prefix}ej_group_students gs ON s.id = gs.student_id 
             WHERE gs.group_id = %d 
             ORDER BY s.last_name ASC, s.first_name ASC",
            $group_id
        ));

        $grade_map = [];
        $is_locked = false;
        if ($lesson) {
            $grades = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}ej_grades WHERE lesson_id = %d",
                $lesson->id
            ));
            if (!empty($grades)) $is_locked = true;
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
                'wp_user_id' => $st->wp_user_id ? (int)$st->wp_user_id : null,
                'grade' => $item['grade'],
                'note' => $item['note']
            ];
        }

        return new WP_REST_Response([
            'success' => true,
            'lesson_id' => $lesson ? (int)$lesson->id : null,
            'is_locked' => $is_locked,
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

        if (!EJ_Permissions::teacher_owns_group($user->ID, $group_id)) {
            return new WP_REST_Response(['success' => false, 'message' => 'Bu qrupa giriş icazəniz yoxdur.'], 403);
        }
        if (!EJ_Permissions::teacher_subject_allowed_for_group($user->ID, $group_id, $subject_id)) {
            return new WP_REST_Response(['success' => false, 'message' => 'Bu fənn sizə təyin edilməyib.'], 403);
        }

        $table_lessons = $wpdb->prefix . 'ej_lessons';
        $existing_lesson_id = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table_lessons WHERE group_id = %d AND subject_id = %d AND lesson_date = %s AND is_exam = 1",
            $group_id, $subject_id, $lesson_date
        ));

        if ($existing_lesson_id) {
            $saved_count = (int)$wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}ej_grades WHERE lesson_id = %d",
                $existing_lesson_id
            ));
            if ($saved_count > 0) {
                return new WP_REST_Response([
                    'success' => false,
                    'message' => 'Bu dərsin qiymətləri artıq yadda saxlanılıb və dəyişdirilə bilməz. Düzəliş üçün administratora müraciət edin.'
                ], 403);
            }
        }

        if (!$existing_lesson_id) {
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
            $lesson_id = $existing_lesson_id;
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

            $grade_insert = array_merge([
                'lesson_id' => $lesson_id,
                'student_id' => $sid,
                'grade' => $val,
                'note' => $note ?: null,
                'created_at' => current_time('mysql')
            ], EJ_Permissions::get_actor_columns_data($table_grades, $user, null));
            $wpdb->insert($table_grades, $grade_insert);
        }

        return new WP_REST_Response(['success' => true, 'message' => 'Qiymətlər uğurla yadda saxlanıldı.'], 200);
    }

    public static function get_reports($request) {
        $user = EJ_Permissions::get_current_user_from_request($request);
        if (is_wp_error($user)) return $user;

        global $wpdb;
        $uid = (int)$user->ID;
        $is_admin = in_array('administrator', (array)$user->roles, true);

        $filter_group_id = absint($request->get_param('group_id'));
        $start_date = sanitize_text_field($request->get_param('start_date'));
        $end_date = sanitize_text_field($request->get_param('end_date'));

        if ($filter_group_id > 0) {
            $groups = $wpdb->get_results($wpdb->prepare(
                "SELECT id, name FROM {$wpdb->prefix}ej_groups WHERE id = %d ORDER BY name ASC",
                $filter_group_id
            ));
        } elseif ($is_admin) {
            $groups = $wpdb->get_results("SELECT id, name FROM {$wpdb->prefix}ej_groups ORDER BY name ASC");
        } else {
            $group_ids = EJ_Permissions::get_teacher_group_ids($uid);
            if (!empty($group_ids)) {
                $in_meta = implode(',', $group_ids);
                $groups = $wpdb->get_results(
                    "SELECT id, name FROM {$wpdb->prefix}ej_groups WHERE id IN ($in_meta) ORDER BY name ASC"
                );
            } else {
                $groups = [];
            }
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

            // Total lessons for this group
            $lessons_sql = "SELECT COUNT(*) FROM {$wpdb->prefix}ej_lessons l WHERE l.group_id = %d AND l.is_exam = 0" . $date_where;
            $lessons_count = !empty($date_args)
                ? (int)$wpdb->get_var($wpdb->prepare($lessons_sql, $gid, ...$date_args))
                : (int)$wpdb->get_var($wpdb->prepare($lessons_sql, $gid));

            // Attendance counts for this group
            $pres_sql = "SELECT COUNT(a.id) FROM {$wpdb->prefix}ej_attendance a 
                         INNER JOIN {$wpdb->prefix}ej_lessons l ON a.lesson_id = l.id 
                         WHERE l.group_id = %d AND a.present = 1" . $date_where;
            $present_count = !empty($date_args)
                ? (int)$wpdb->get_var($wpdb->prepare($pres_sql, $gid, ...$date_args))
                : (int)$wpdb->get_var($wpdb->prepare($pres_sql, $gid));

            $exc_sql = "SELECT COUNT(a.id) FROM {$wpdb->prefix}ej_attendance a 
                        INNER JOIN {$wpdb->prefix}ej_lessons l ON a.lesson_id = l.id 
                        WHERE l.group_id = %d AND a.present = 0 AND a.absence_reason = 'excused'" . $date_where;
            $excused_count = !empty($date_args)
                ? (int)$wpdb->get_var($wpdb->prepare($exc_sql, $gid, ...$date_args))
                : (int)$wpdb->get_var($wpdb->prepare($exc_sql, $gid));

            $unexc_sql = "SELECT COUNT(a.id) FROM {$wpdb->prefix}ej_attendance a 
                          INNER JOIN {$wpdb->prefix}ej_lessons l ON a.lesson_id = l.id 
                          WHERE l.group_id = %d AND a.present = 0 AND a.absence_reason = 'unexcused'" . $date_where;
            $unexcused_count = !empty($date_args)
                ? (int)$wpdb->get_var($wpdb->prepare($unexc_sql, $gid, ...$date_args))
                : (int)$wpdb->get_var($wpdb->prepare($unexc_sql, $gid));

            $absent_count = $excused_count + $unexcused_count;
            $total_records = $present_count + $absent_count;
            $attendance_percentage = $total_records > 0 ? round(($present_count / $total_records) * 100, 1) : 100.0;

            // Student breakdown for this group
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
                'teacher_name' => $user->display_name ?: 'Müəllim',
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
