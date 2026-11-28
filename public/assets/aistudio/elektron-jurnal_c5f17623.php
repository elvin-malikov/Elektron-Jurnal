<?php
/**
 * Plugin Name: Elektron Jurnal
 * Description: Elektron jurnal: qrup, tələbə, fənn, davamiyyət, qiymətlər və hesabatlar.
 * Version: 1.8.4
 * Author: Elvin Malikov
 * Text Domain: elektron-jurnal
 */

if (!defined('ABSPATH')) exit;

class EJ_ElektronJurnal {
  const VERSION = '1.8.4';

  public function __construct() {
    register_activation_hook(__FILE__, [$this, 'activate']);
    add_action('admin_menu', [$this, 'admin_menu']);
    add_action('admin_init', [$this, 'maybe_upgrade']);
    add_filter('authenticate', [$this, 'block_inactive_teacher'], 50, 3);
    add_action('init', [$this, 'enforce_active_teacher_session'], 1);
    add_action('admin_init', [$this, 'handle_actions']);
    add_action('admin_init', [$this, 'export_attendance_csv']);
    add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
    add_shortcode('ej_student_dashboard', [$this, 'shortcode_student_dashboard']);
    add_shortcode('ej_student_panel', [$this, 'shortcode_student_panel']);
  }

  public function enqueue_admin_assets($hook) {
    if (strpos($hook, 'ej_') === false && strpos($hook, 'ej-dashboard') === false) return;
    wp_enqueue_style('ej_admin_css', plugins_url('assets/admin.css', __FILE__), [], self::VERSION);
    wp_enqueue_script('jquery-core');
    wp_add_inline_script('jquery-core', "(function(){var k='ej_admin_scroll';function init(){try{var y=sessionStorage.getItem(k);if(y!==null){sessionStorage.removeItem(k);requestAnimationFrame(function(){window.scrollTo(0,parseInt(y,10)||0)})}document.addEventListener('change',function(e){if(e.target&&e.target.classList.contains('ej-select-all')){var f=e.target.closest('form');if(f)f.querySelectorAll('input[type=checkbox][name$=\"[]\"]').forEach(function(c){c.checked=e.target.checked;});}});document.addEventListener('submit',function(e){var f=e.target;if(!f||f.tagName!=='FORM')return;sessionStorage.setItem(k,String(window.scrollY||0));if(f.method.toLowerCase()==='post'&&!f.querySelector('input[name=ej_return_url]')){var i=document.createElement('input');i.type='hidden';i.name='ej_return_url';i.value=window.location.href;f.appendChild(i)}},true);}catch(e){}}if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init()})();");
  }

  public function activate() {
    $this->create_roles();
    $this->create_tables();
    update_option('ej_version', self::VERSION);
  }

  public function maybe_upgrade() {
    $this->create_tables();
    update_option('ej_version', self::VERSION);
    $this->create_roles();
  }

  public function block_inactive_teacher($user, $username, $password) {
    if ($user instanceof WP_User && in_array('ej_teacher', (array)$user->roles, true) && get_user_meta($user->ID, 'ej_teacher_active', true) === '0') {
      return new WP_Error('ej_teacher_inactive', 'Müəllim hesabı deaktiv edilib. Administratorla əlaqə saxlayın.');
    }
    return $user;
  }

  /** Immediately end existing teacher sessions after an administrator deactivates the account. */
  public function enforce_active_teacher_session() {
    if (!is_user_logged_in()) return;
    $user = wp_get_current_user();
    if (in_array('ej_teacher', (array)$user->roles, true) && get_user_meta($user->ID, 'ej_teacher_active', true) === '0') {
      wp_logout();
      wp_safe_redirect(wp_login_url());
      exit;
    }
  }

  private function create_roles() {
    if (!get_role('ej_teacher')) {
      add_role('ej_teacher', 'Müəllim', [
        'read' => true,
        'ej_manage' => true,
      ]);
    }
    if (!get_role('ej_student')) {
      add_role('ej_student', 'Tələbə', ['read' => true]);
    }
  }

  private function is_admin_user() {
    return current_user_can('manage_options');
  }

  private function cap_ok() {
    return $this->is_admin_user() || current_user_can('ej_manage');
  }

  private function teacher_user_id() {
    return get_current_user_id();
  }

  private function owns_group($group_id) {
    if ($this->is_admin_user()) return true;
    global $wpdb;
    $t = $wpdb->prefix.'ej_groups';
    $assignments = $wpdb->prefix.'ej_teacher_groups';
    return (bool) $wpdb->get_var($wpdb->prepare("SELECT id FROM $assignments WHERE group_id=%d AND teacher_user_id=%d", $group_id, $this->teacher_user_id()));
  }

  private function ensure_access() {
    if (!$this->cap_ok()) wp_die('Bu bölməyə giriş icazəniz yoxdur.');
  }

  private function ensure_admin_only() {
    if (!$this->is_admin_user()) wp_die('Bu əməliyyat yalnız administrator üçün əlçatandır.', 'Giriş qadağandır', ['response' => 403]);
  }

  private function ensure_group_access($group_id) {
    if (!$group_id) return;
    if (!$this->owns_group($group_id)) wp_die('Bu qrupa giriş icazəniz yoxdur.');
  }

  private function attendance_window($lesson_hour) {
    $windows = get_option('ej_attendance_time_windows', []);
    $w = isset($windows[$lesson_hour]) && is_array($windows[$lesson_hour]) ? $windows[$lesson_hour] : [];
    $start = isset($w['start']) ? trim($w['start']) : ''; $end = isset($w['end']) ? trim($w['end']) : '';
    if (!$start || !$end) return ['configured'=>false,'open'=>true,'start'=>'','end'=>''];
    $now = current_time('H:i');
    // A window can cross midnight.
    $open = ($start <= $end) ? ($now >= $start && $now <= $end) : ($now >= $start || $now <= $end);
    return ['configured'=>true,'open'=>$open,'start'=>$start,'end'=>$end];
  }

  private function teacher_attendance_time_locked($lesson_date, $lesson_hour) {
    if ($this->is_admin_user()) return false;
    if ($lesson_date !== current_time('Y-m-d')) return true;
    $window = $this->attendance_window($lesson_hour);
    return $window['configured'] && !$window['open'];
  }

  private function int($v) { return intval($v); }
  private function s($v) { return sanitize_text_field($v); }
  private function date($v) { return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null; }

  private function create_tables() {
    global $wpdb;
    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    $charset = $wpdb->get_charset_collate();

    $groups = $wpdb->prefix . 'ej_groups';
    $students = $wpdb->prefix . 'ej_students';
    $group_students = $wpdb->prefix . 'ej_group_students';
    $group_subjects = $wpdb->prefix . 'ej_group_subjects';
    $teacher_subjects = $wpdb->prefix . 'ej_teacher_subjects';
    $teacher_groups = $wpdb->prefix . 'ej_teacher_groups';
    $subjects = $wpdb->prefix . 'ej_subjects';
    $lessons = $wpdb->prefix . 'ej_lessons';
    $attendance = $wpdb->prefix . 'ej_attendance';
    $grades = $wpdb->prefix . 'ej_grades';

    $sql = [];

    $sql[] = "CREATE TABLE $groups (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      name VARCHAR(120) NOT NULL,
      year SMALLINT NULL,
      teacher_user_id BIGINT UNSIGNED NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY teacher_user_id (teacher_user_id)
    ) $charset;";

    $sql[] = "CREATE TABLE $students (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      first_name VARCHAR(80) NOT NULL,
      last_name VARCHAR(80) NOT NULL,
      father_name VARCHAR(120) NULL,
      note TEXT NULL,
      imported_via_excel TINYINT(1) NOT NULL DEFAULT 0,
      address TEXT NULL,
      phone VARCHAR(50) NULL,
      student_code VARCHAR(50) NULL,
      wp_user_id BIGINT UNSIGNED NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY wp_user_id (wp_user_id),
      KEY student_code (student_code)
    ) $charset;";

    $sql[] = "CREATE TABLE $group_students (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      group_id BIGINT UNSIGNED NOT NULL,
      student_id BIGINT UNSIGNED NOT NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY group_student_unique (group_id, student_id),
      KEY group_id (group_id),
      KEY student_id (student_id)
    ) $charset;";

    $sql[] = "CREATE TABLE $group_subjects (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      group_id BIGINT UNSIGNED NOT NULL,
      subject_id BIGINT UNSIGNED NOT NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY group_subject_unique (group_id, subject_id),
      KEY group_id (group_id),
      KEY subject_id (subject_id)
    ) $charset;";

    $sql[] = "CREATE TABLE $subjects (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      name VARCHAR(120) NOT NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY name_unique (name)
    ) $charset;";

    $sql[] = "CREATE TABLE $teacher_subjects (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      teacher_user_id BIGINT UNSIGNED NOT NULL,
      subject_id BIGINT UNSIGNED NOT NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY teacher_subject_unique (teacher_user_id, subject_id),
      KEY teacher_user_id (teacher_user_id),
      KEY subject_id (subject_id)
    ) $charset;";

    $sql[] = "CREATE TABLE $teacher_groups (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      teacher_user_id BIGINT UNSIGNED NOT NULL,
      group_id BIGINT UNSIGNED NOT NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY teacher_group_unique (teacher_user_id, group_id),
      KEY teacher_user_id (teacher_user_id),
      KEY group_id (group_id)
    ) $charset;";

    $sql[] = "CREATE TABLE $lessons (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      group_id BIGINT UNSIGNED NOT NULL,
      subject_id BIGINT UNSIGNED NOT NULL,
      lesson_date DATE NOT NULL,
      lesson_hour SMALLINT UNSIGNED NOT NULL DEFAULT 1,
      title VARCHAR(200) NULL,
      is_exam TINYINT(1) NOT NULL DEFAULT 0,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      KEY group_id (group_id),
      KEY subject_id (subject_id),
      KEY lesson_date (lesson_date)
    ) $charset;";

    $sql[] = "CREATE TABLE $attendance (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      lesson_id BIGINT UNSIGNED NOT NULL,
      student_id BIGINT UNSIGNED NOT NULL,
      present TINYINT(1) NOT NULL DEFAULT 1,
      note VARCHAR(255) NULL,
      absence_reason VARCHAR(20) NOT NULL DEFAULT 'unexcused',
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY att_unique (lesson_id, student_id),
      KEY lesson_id (lesson_id),
      KEY student_id (student_id)
    ) $charset;";

    $sql[] = "CREATE TABLE $grades (
      id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
      lesson_id BIGINT UNSIGNED NOT NULL,
      student_id BIGINT UNSIGNED NOT NULL,
      grade DECIMAL(6,2) NULL,
      note VARCHAR(255) NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (id),
      UNIQUE KEY grade_unique (lesson_id, student_id),
      KEY lesson_id (lesson_id),
      KEY student_id (student_id)
    ) $charset;";

    foreach ($sql as $q) dbDelta($q);
    // Migrate existing single-teacher assignments into the many-to-many table.
    $wpdb->query("INSERT IGNORE INTO $teacher_groups (teacher_user_id, group_id) SELECT teacher_user_id, id FROM $groups WHERE teacher_user_id IS NOT NULL AND teacher_user_id > 0");
  }

  public function export_attendance_csv() {
    if (!is_admin() || !isset($_GET['ej_export_attendance'])) return;
    $this->ensure_access();
    $this->ensure_admin_only();
    if (!wp_verify_nonce($_GET['_wpnonce'] ?? '', 'ej_export_attendance')) wp_die('Təhlükəsizlik yoxlaması uğursuz oldu.');
    global $wpdb;
    $group_id = intval($_GET['group_id'] ?? 0); if ($group_id) $this->ensure_group_access($group_id);
    $start = $this->date($_GET['start'] ?? '') ?: date('Y-m-01');
    $end = $this->date($_GET['end'] ?? '') ?: date('Y-m-d');
    $subject_id = intval($_GET['subject_id'] ?? 0);
    $sql = "SELECT g.name AS group_name, s.last_name, s.first_name, sub.name AS subject_name, l.lesson_date, l.lesson_hour, a.present, a.absence_reason, a.note
      FROM {$wpdb->prefix}ej_attendance a JOIN {$wpdb->prefix}ej_lessons l ON l.id=a.lesson_id
      JOIN {$wpdb->prefix}ej_groups g ON g.id=l.group_id JOIN {$wpdb->prefix}ej_students s ON s.id=a.student_id
      JOIN {$wpdb->prefix}ej_subjects sub ON sub.id=l.subject_id WHERE l.is_exam=0 AND l.lesson_date BETWEEN %s AND %s";
    $args = [$start,$end];
    if ($group_id) { $sql .= ' AND l.group_id=%d'; $args[]=$group_id; }
    if ($subject_id) { $sql .= ' AND l.subject_id=%d'; $args[]=$subject_id; }
    if (!$this->is_admin_user()) { $sql .= ' AND EXISTS (SELECT 1 FROM '.$wpdb->prefix.'ej_teacher_groups tg WHERE tg.group_id=g.id AND tg.teacher_user_id=%d)'; $args[]=$this->teacher_user_id(); }
    $sql .= ' ORDER BY l.lesson_date,g.name,s.last_name,s.first_name,l.lesson_hour';
    $rows=$wpdb->get_results($wpdb->prepare($sql,$args), ARRAY_A);
    // Excel-in birbaşa aça bildiyi .xls (HTML cədvəli) ixracı; CSV deyil.
    nocache_headers();
    header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
    header('Content-Disposition: attachment; filename="davamiyyet-hesabati.xls"');
    echo "\xEF\xBB\xBF";
    echo '<html><head><meta charset="UTF-8"></head><body><table border="1"><thead><tr>';
    foreach (['Qrup','Soyad','Ad','Fənn','Tarix','Saat','İştirak','Qayıb növü','Qeyd'] as $heading) echo '<th>'.esc_html($heading).'</th>';
    echo '</tr></thead><tbody>';
    foreach ($rows as $r) {
      echo '<tr>';
      foreach ([$r['group_name'],$r['last_name'],$r['first_name'],$r['subject_name'],$r['lesson_date'],$r['lesson_hour'],$r['present']?'İştirak edib':'İştirak etməyib',$r['present']?'':($r['absence_reason']==='excused'?'Üzürlü':'Üzürsüz'),$r['note']] as $cell) echo '<td>'.esc_html((string)$cell).'</td>';
      echo '</tr>';
    }
    echo '</tbody></table></body></html>'; exit;
  }

  public function admin_menu() {
    add_menu_page('Elektron Jurnal', 'Jurnal', 'read', 'ej_dashboard', [$this, 'page_dashboard'], 'dashicons-welcome-learn-more', 26);
    // Müəllimə yalnız davamiyyət bölməsi göstərilir; idarəetmə bölmələri admin üçündür.
    add_submenu_page('ej_dashboard', 'Davamiyyət', 'Davamiyyət', 'read', 'ej_attendance', [$this, 'page_attendance']);
    if ($this->is_admin_user()) {
      add_submenu_page('ej_dashboard', 'Qruplar', 'Qruplar', 'manage_options', 'ej_groups', [$this, 'page_groups']);
      add_submenu_page('ej_dashboard', 'Tələbələr', 'Tələbələr', 'manage_options', 'ej_students', [$this, 'page_students']);
      add_submenu_page('ej_dashboard', 'Fənlər', 'Fənlər', 'manage_options', 'ej_subjects', [$this, 'page_subjects']);
      add_submenu_page('ej_dashboard', 'Qiymətlər', 'Qiymətlər', 'manage_options', 'ej_grades', [$this, 'page_grades']);
      add_submenu_page('ej_dashboard', 'Hesabatlar', 'Hesabatlar', 'manage_options', 'ej_reports', [$this, 'page_reports']);
      add_submenu_page('ej_dashboard', 'Ayarlar', 'Ayarlar', 'manage_options', 'ej_settings', [$this, 'page_settings']);
      add_submenu_page('ej_dashboard', 'Excel-dən idxal', 'Excel-dən idxal', 'manage_options', 'ej_import', [$this, 'page_import']);
    } else {
      add_submenu_page('ej_dashboard', 'Qiymətlər', 'Qiymətlər', 'ej_manage', 'ej_grades', [$this, 'page_grades']);
    }
  }

  // ===== Actions =====
  public function handle_actions() {
    if (!is_admin()) return;
    if (!$this->cap_ok()) return;

    $action = isset($_POST['ej_action']) ? $this->s($_POST['ej_action']) : null;
    if (!$action) return;

    check_admin_referer('ej_action_nonce');

    // Müəllimlər üçün məlumatların strukturunu dəyişən bütün əməliyyatlar qadağandır.
    $admin_only_actions = [
      'import_roster_excel', 'delete_previous_import_students', 'create_group', 'update_group', 'delete_group', 'bulk_delete_groups',
      'create_student', 'update_student', 'delete_student', 'bulk_delete_students', 'bulk_delete_subjects', 'bulk_delete_teachers', 'bulk_delete_attendance',
      'assign_student_to_group', 'remove_student_from_group',
      'create_subject', 'update_subject', 'delete_subject',
      'save_group_subjects', 'save_attendance_windows', 'teacher_create', 'teacher_update', 'teacher_delete', 'teacher_groups', 'teacher_subjects'
    ];
    if (in_array($action, $admin_only_actions, true) && !$this->is_admin_user()) {
      wp_die('Bu əməliyyat yalnız administrator üçün əlçatandır.', 'Giriş qadağandır', ['response' => 403]);
    }

    switch ($action) {
      case 'import_roster_excel': $this->action_import_roster_excel(); break;
      case 'delete_previous_import_students': $this->action_delete_previous_import_students(); break;
      case 'create_group': $this->action_create_group(); break;
      case 'update_group': $this->action_update_group(); break;
      case 'delete_group': $this->action_delete_group(); break;
      case 'bulk_delete_groups': $this->action_bulk_delete_groups(); break;
      case 'bulk_delete_students': $this->action_bulk_delete_students(); break;
      case 'bulk_delete_subjects': $this->action_bulk_delete_subjects(); break;
      case 'bulk_delete_teachers': $this->action_bulk_delete_teachers(); break;
      case 'bulk_delete_attendance': $this->action_bulk_delete_attendance(); break;

      case 'create_student': $this->action_create_student(); break;
      case 'delete_student': $this->action_delete_student(); break;

      case 'update_student': $this->action_update_student(); break;

      case 'assign_student_to_group': $this->action_assign_student_to_group(); break;
      case 'remove_student_from_group': $this->action_remove_student_from_group(); break;

      case 'create_subject': $this->action_create_subject(); break;
      case 'update_subject': $this->action_update_subject(); break;
      case 'delete_subject': $this->action_delete_subject(); break;

      case 'save_attendance': $this->action_save_attendance(); break;
      case 'save_attendance_windows': if ($this->is_admin_user()) $this->action_save_attendance_windows(); break;
      case 'save_grades': $this->action_save_grades(); break;
      case 'save_group_subjects': $this->action_save_group_subjects(); break;
      case 'teacher_create': if ($this->is_admin_user()) $this->action_teacher_create(); break;
      case 'teacher_update': if ($this->is_admin_user()) $this->action_teacher_update(); break;
      case 'teacher_delete': if ($this->is_admin_user()) $this->action_teacher_delete(); break;
      case 'teacher_groups': if ($this->is_admin_user()) $this->action_teacher_groups(); break;
      case 'teacher_subjects': if ($this->is_admin_user()) $this->action_teacher_subjects(); break;
    }
  }

  private function redirect_back($params = []) {
    $candidate = isset($_POST['ej_return_url']) ? esc_url_raw(wp_unslash($_POST['ej_return_url'])) : '';
    if ($candidate) $url = wp_validate_redirect($candidate, admin_url('admin.php?page=ej_dashboard'));
    else $url = wp_get_referer() ? wp_get_referer() : admin_url('admin.php?page=ej_dashboard');
    if (!empty($params)) $url = add_query_arg($params, $url);
    wp_safe_redirect($url);
    exit;
  }


  private function redirect($url) {
    wp_safe_redirect($url);
    exit;
  }


  private function action_delete_previous_import_students() {
    if (!$this->is_admin_user()) wp_die('Bu əməliyyat yalnız administrator üçündür.', 'Giriş qadağandır', ['response'=>403]);
    global $wpdb;
    $st = $wpdb->prefix.'ej_students';
    $ids = $wpdb->get_col("SELECT id FROM $st WHERE imported_via_excel=1");
    if (!$ids) $this->redirect_back(['ej_msg'=>'Əvvəlki Excel idxalı kimi işarələnmiş tələbə tapılmadı. Köhnə versiyada idxal olunan tələbələr ayrıca işarələnmədiyindən avtomatik fərqləndirilə bilməz.']);
    foreach ($ids as $id) {
      $id=(int)$id;
      $wpdb->delete($wpdb->prefix.'ej_group_students',['student_id'=>$id]);
      $wpdb->delete($wpdb->prefix.'ej_attendance',['student_id'=>$id]);
      $wpdb->delete($wpdb->prefix.'ej_grades',['student_id'=>$id]);
      $wpdb->delete($st,['id'=>$id]);
    }
    $this->redirect_back(['ej_ok'=>count($ids).' Excel idxalı ilə əlavə edilmiş tələbə və onlarla əlaqəli qeydlər silindi.']);
  }

  private function action_bulk_delete_groups() {
    global $wpdb; $ids=array_values(array_unique(array_filter(array_map('absint',(array)($_POST['group_ids']??[])))));
    if (!$ids) $this->redirect_back(['ej_msg'=>'Silmək üçün qrup seçilməyib.']);
    foreach($ids as $id) { $wpdb->delete($wpdb->prefix.'ej_group_students',['group_id'=>$id]); $lesson_ids=$wpdb->get_col($wpdb->prepare("SELECT id FROM {$wpdb->prefix}ej_lessons WHERE group_id=%d",$id)); foreach($lesson_ids as $lid){$wpdb->delete($wpdb->prefix.'ej_attendance',['lesson_id'=>(int)$lid]);$wpdb->delete($wpdb->prefix.'ej_grades',['lesson_id'=>(int)$lid]);} $wpdb->delete($wpdb->prefix.'ej_lessons',['group_id'=>$id]); $wpdb->delete($wpdb->prefix.'ej_group_subjects',['group_id'=>$id]); $wpdb->delete($wpdb->prefix.'ej_groups',['id'=>$id]); }
    $this->redirect_back(['ej_ok'=>count($ids).' qrup silindi.']);
  }
  private function action_bulk_delete_students() {
    global $wpdb; $ids=array_values(array_unique(array_filter(array_map('absint',(array)($_POST['student_ids']??[])))));
    if (!$ids) $this->redirect_back(['ej_msg'=>'Silmək üçün tələbə seçilməyib.']);
    foreach($ids as $id){$wpdb->delete($wpdb->prefix.'ej_group_students',['student_id'=>$id]);$wpdb->delete($wpdb->prefix.'ej_attendance',['student_id'=>$id]);$wpdb->delete($wpdb->prefix.'ej_grades',['student_id'=>$id]);$wpdb->delete($wpdb->prefix.'ej_students',['id'=>$id]);}
    $this->redirect_back(['ej_ok'=>count($ids).' tələbə silindi.']);
  }
  private function action_bulk_delete_subjects() {
    global $wpdb; $ids=array_values(array_unique(array_filter(array_map('absint',(array)($_POST['subject_ids']??[])))));
    if (!$ids) $this->redirect_back(['ej_msg'=>'Silmək üçün fənn seçilməyib.']);
    foreach($ids as $id){$lids=$wpdb->get_col($wpdb->prepare("SELECT id FROM {$wpdb->prefix}ej_lessons WHERE subject_id=%d",$id));foreach($lids as $lid){$wpdb->delete($wpdb->prefix.'ej_attendance',['lesson_id'=>(int)$lid]);$wpdb->delete($wpdb->prefix.'ej_grades',['lesson_id'=>(int)$lid]);}$wpdb->delete($wpdb->prefix.'ej_lessons',['subject_id'=>$id]);$wpdb->delete($wpdb->prefix.'ej_group_subjects',['subject_id'=>$id]);$wpdb->delete($wpdb->prefix.'ej_teacher_subjects',['subject_id'=>$id]);$wpdb->delete($wpdb->prefix.'ej_subjects',['id'=>$id]);}
    $this->redirect_back(['ej_ok'=>count($ids).' fənn silindi.']);
  }
  private function action_bulk_delete_teachers() {
    require_once ABSPATH.'wp-admin/includes/user.php'; global $wpdb;
    $ids=array_values(array_unique(array_filter(array_map('absint',(array)($_POST['teacher_ids']??[]))))); if(!$ids)$this->redirect_back(['ej_msg'=>'Silmək üçün müəllim seçilməyib.']); $count=0;
    foreach($ids as $uid){$u=get_userdata($uid);if(!$u||!in_array('ej_teacher',(array)$u->roles,true)||$uid===get_current_user_id())continue;$wpdb->update($wpdb->prefix.'ej_groups',['teacher_user_id'=>null],['teacher_user_id'=>$uid]);$wpdb->delete($wpdb->prefix.'ej_teacher_groups',['teacher_user_id'=>$uid]);$wpdb->delete($wpdb->prefix.'ej_teacher_subjects',['teacher_user_id'=>$uid]);if(wp_delete_user($uid))$count++;}
    $this->redirect_back(['ej_ok'=>$count.' müəllim silindi.']);
  }
  private function action_bulk_delete_attendance() {
    global $wpdb; $ids=array_values(array_unique(array_filter(array_map('absint',(array)($_POST['lesson_ids']??[]))))); if(!$ids)$this->redirect_back(['ej_msg'=>'Silmək üçün davamiyyət dərsi seçilməyib.']);
    foreach($ids as $id){$lesson=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}ej_lessons WHERE id=%d AND is_exam=0",$id));if(!$lesson)continue;if(!$this->is_admin_user()&&!$this->owns_group((int)$lesson->group_id))continue;$wpdb->delete($wpdb->prefix.'ej_attendance',['lesson_id'=>$id]);$wpdb->delete($wpdb->prefix.'ej_lessons',['id'=>$id]);}
    $this->redirect_back(['ej_ok'=>'Seçilmiş davamiyyət qeydləri silindi.']);
  }

  private function action_create_group() {
    global $wpdb;
    $name = $this->s($_POST['name'] ?? '');
    $year = $this->int($_POST['year'] ?? 0);
    if (!$name) $this->redirect_back(['ej_msg' => 'Qrup adı boş ola bilməz.']);

    $wpdb->insert($wpdb->prefix.'ej_groups', [
      'name' => $name,
      'year' => $year ?: null,
      'teacher_user_id' => $this->teacher_user_id(),
    ]);
    $this->redirect_back(['ej_ok' => 'Qrup yaradıldı.']);
  }

  private function action_update_group() {
    global $wpdb;
    $id = $this->int($_POST['group_id'] ?? 0);
    $name = $this->s($_POST['name'] ?? '');
    $year = $this->int($_POST['year'] ?? 0);
    if (!$id || !$name) $this->redirect_back(['ej_msg' => 'Qrup və qrup adı tələb olunur.']);
    if (!$this->owns_group($id)) $this->redirect_back(['ej_msg' => 'Bu qrupa giriş icazəniz yoxdur.']);
    $wpdb->update($wpdb->prefix.'ej_groups', ['name'=>$name, 'year'=>$year ?: null], ['id'=>$id]);
    $this->redirect_back(['ej_ok' => 'Qrup məlumatları yeniləndi.']);
  }

  private function action_delete_group() {
    global $wpdb;
    $id = $this->int($_POST['group_id'] ?? 0);
    if (!$id) $this->redirect_back(['ej_msg' => 'Qrup tapılmadı.']);
    if (!$this->owns_group($id)) $this->redirect_back(['ej_msg' => 'Bu qrupa giriş icazəniz yoxdur.']);

    $wpdb->delete($wpdb->prefix.'ej_groups', ['id' => $id]);
    $wpdb->delete($wpdb->prefix.'ej_group_students', ['group_id' => $id]);
    $wpdb->delete($wpdb->prefix.'ej_lessons', ['group_id' => $id]);
    $this->redirect_back(['ej_ok' => 'Qrup silindi.']);
  }

  private function action_create_student() {
    global $wpdb;
    $first = $this->s($_POST['first_name'] ?? '');
    $last = $this->s($_POST['last_name'] ?? '');
    $code = $this->s($_POST['student_code'] ?? '');
    $father = $this->s($_POST['father_name'] ?? '');
    $note = sanitize_textarea_field($_POST['note'] ?? '');
    $address = sanitize_textarea_field($_POST['address'] ?? '');
    $phone = $this->s($_POST['phone'] ?? '');
    $wp_user_id = $this->int($_POST['wp_user_id'] ?? 0);

    if (!$first || !$last) $this->redirect_back(['ej_msg' => 'Ad və soyad tələb olunur.']);

    $wpdb->insert($wpdb->prefix.'ej_students', [
      'id' => $this->next_student_id(),
      'first_name' => $first,
      'last_name' => $last,
      'father_name' => $father ?: null,
      'note' => $note ?: null,
      'address' => $address ?: null,
      'phone' => $phone ?: null,
      'student_code' => $code ?: null,
      'wp_user_id' => $wp_user_id ?: null,
    ]);
    $this->redirect_back(['ej_ok' => 'Tələbə yaradıldı.']);
  }

  private function action_update_student() {
    global $wpdb;

    $id = $this->int($_POST['student_id'] ?? 0);
    $first = $this->s($_POST['first_name'] ?? '');
    $last = $this->s($_POST['last_name'] ?? '');
    $code = $this->s($_POST['student_code'] ?? '');
    $father = $this->s($_POST['father_name'] ?? '');
    $note = sanitize_textarea_field($_POST['note'] ?? '');
    $address = sanitize_textarea_field($_POST['address'] ?? '');
    $phone = $this->s($_POST['phone'] ?? '');
    $wp_user_id = $this->int($_POST['wp_user_id'] ?? 0);

    if (!$id) $this->redirect_back(['ej_msg' => 'Tələbə tapılmadı.']);
    if (!$first || !$last) $this->redirect_back(['ej_msg' => 'Ad və soyad tələb olunur.']);

    $wpdb->update($wpdb->prefix.'ej_students', [
      'first_name' => $first,
      'last_name' => $last,
      'father_name' => $father ?: null,
      'note' => $note ?: null,
      'address' => $address ?: null,
      'phone' => $phone ?: null,
      'student_code' => $code ? $code : null,
      'wp_user_id' => $wp_user_id ? $wp_user_id : null,
    ], ['id' => $id]);

    $this->redirect_back(['ej_ok' => 'Tələbə məlumatları yeniləndi.']);
  }


  private function action_delete_student() {
    global $wpdb;
    $id = $this->int($_POST['student_id'] ?? 0);
    if (!$id) $this->redirect_back(['ej_msg' => 'Tələbə tapılmadı.']);
    $wpdb->delete($wpdb->prefix.'ej_students', ['id' => $id]);
    $wpdb->delete($wpdb->prefix.'ej_group_students', ['student_id' => $id]);
    $wpdb->delete($wpdb->prefix.'ej_attendance', ['student_id' => $id]);
    $wpdb->delete($wpdb->prefix.'ej_grades', ['student_id' => $id]);
    $this->redirect_back(['ej_ok' => 'Tələbə silindi.']);
  }

  private function action_assign_student_to_group() {
    global $wpdb;
    $group_id = $this->int($_POST['group_id'] ?? 0);
    $student_id = $this->int($_POST['student_id'] ?? 0);
    if (!$group_id || !$student_id) $this->redirect_back(['ej_msg' => 'Qrup və tələbə seçilməlidir.']);
    if (!$this->owns_group($group_id)) $this->redirect_back(['ej_msg' => 'Bu qrupa giriş icazəniz yoxdur.']);

    $table = $wpdb->prefix.'ej_group_students';
    $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE group_id=%d AND student_id=%d", $group_id, $student_id));
    if (!$exists) $wpdb->insert($table, ['group_id' => $group_id, 'student_id' => $student_id]);

    $this->redirect_back(['ej_ok' => 'Tələbə qrupa əlavə olundu.']);
  }

  private function action_remove_student_from_group() {
    global $wpdb;
    $group_id = $this->int($_POST['group_id'] ?? 0);
    $student_id = $this->int($_POST['student_id'] ?? 0);
    if (!$group_id || !$student_id) $this->redirect_back(['ej_msg' => 'Məlumat natamamdır.']);
    if (!$this->owns_group($group_id)) $this->redirect_back(['ej_msg' => 'Bu qrupa giriş icazəniz yoxdur.']);

    $wpdb->delete($wpdb->prefix.'ej_group_students', ['group_id' => $group_id, 'student_id' => $student_id]);
    $this->redirect_back(['ej_ok' => 'Tələbə qrupdan çıxarıldı.']);
  }

  private function action_create_subject() {
    global $wpdb;
    $name = $this->s($_POST['name'] ?? '');
    if (!$name) $this->redirect_back(['ej_msg' => 'Fənn adı boş ola bilməz.']);
    $table = $wpdb->prefix.'ej_subjects';
    $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE name=%s", $name));
    if ($exists) $this->redirect_back(['ej_msg' => 'Bu adda fənn artıq mövcuddur.']);
    // Assign IDs from the currently existing subjects: after deleting the highest
    // ID the next subject follows the remaining sequence; if none remain, restart at 1.
    $max_id = (int) $wpdb->get_var("SELECT MAX(id) FROM $table");
    $new_id = $max_id > 0 ? $max_id + 1 : 1;
    $inserted = $wpdb->insert($table, ['id' => $new_id, 'name' => $name], ['%d', '%s']);
    if ($inserted === false) $this->redirect_back(['ej_msg' => 'Fənni yaratmaq mümkün olmadı.']);
    $this->redirect_back(['ej_ok' => 'Fənn yaradıldı.']);
  }

  private function action_update_subject() {
    global $wpdb;
    $id = $this->int($_POST['subject_id'] ?? 0);
    $name = $this->s($_POST['name'] ?? '');
    if (!$id || !$name) $this->redirect_back(['ej_msg' => 'Fənn ID-si və adı tələb olunur.']);
    $table = $wpdb->prefix.'ej_subjects';
    $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE name=%s AND id<>%d", $name, $id));
    if ($exists) $this->redirect_back(['ej_msg' => 'Bu adda fənn artıq mövcuddur.']);
    $updated = $wpdb->update($table, ['name' => $name], ['id' => $id], ['%s'], ['%d']);
    if ($updated === false) $this->redirect_back(['ej_msg' => 'Fənni yeniləmək mümkün olmadı.']);
    $this->redirect_back(['ej_ok' => 'Fənn adı yeniləndi.']);
  }

  private function action_delete_subject() {
    global $wpdb;
    $id = $this->int($_POST['subject_id'] ?? 0);
    if (!$id) $this->redirect_back(['ej_msg' => 'Fənn tapılmadı.']);
    $wpdb->delete($wpdb->prefix.'ej_subjects', ['id' => $id]);
    $this->redirect_back(['ej_ok' => 'Fənn silindi.']);
  }

  private function get_or_create_lesson($group_id, $subject_id, $lesson_date, $is_exam, $lesson_hour = 1) {
    global $wpdb;
    $table = $wpdb->prefix.'ej_lessons';
    $lesson_id = $wpdb->get_var($wpdb->prepare(
      "SELECT id FROM $table WHERE group_id=%d AND subject_id=%d AND lesson_date=%s AND is_exam=%d AND lesson_hour=%d",
      $group_id, $subject_id, $lesson_date, $is_exam, $lesson_hour
    ));
    if ($lesson_id) return intval($lesson_id);

    $wpdb->insert($table, [
      'group_id' => $group_id,
      'subject_id' => $subject_id,
      'lesson_date' => $lesson_date,
      'lesson_hour' => $lesson_hour,
      'is_exam' => $is_exam,
      'title' => $is_exam ? 'İmtahan' : 'Dərs',
    ]);
    return intval($wpdb->insert_id);
  }

  private function action_save_attendance_windows() {
    $windows = [];
    for ($h=1; $h<=12; $h++) {
      $start = sanitize_text_field(wp_unslash($_POST['attendance_start'][$h] ?? ''));
      $end = sanitize_text_field(wp_unslash($_POST['attendance_end'][$h] ?? ''));
      if ($start !== '' && $end !== '' && preg_match('/^\d{2}:\d{2}$/',$start) && preg_match('/^\d{2}:\d{2}$/',$end)) $windows[$h] = ['start'=>$start,'end'=>$end];
    }
    update_option('ej_attendance_time_windows', $windows, false);
    $this->redirect_back(['ej_ok'=>'Davamiyyət vaxtları yadda saxlanıldı.']);
  }

  private function action_save_attendance() {
    global $wpdb;
    $group_id = $this->int($_POST['group_id'] ?? 0);
    $subject_id = $this->int($_POST['subject_id'] ?? 0);
    $lesson_date = $this->date($_POST['lesson_date'] ?? '');
    $lesson_hour = max(1, min(12, $this->int($_POST['lesson_hour'] ?? 1)));
    $lesson_topic = sanitize_text_field(wp_unslash($_POST['lesson_topic'] ?? ''));
    if (!$group_id || !$subject_id || !$lesson_date) $this->redirect_back(['ej_msg' => 'Qrup, fənn və tarix tələb olunur.']);
    if (!$this->is_admin_user() && $lesson_date < current_time('Y-m-d')) {
      wp_die('Müəllim əvvəlki günlərin davamiyyətini dəyişə bilməz. Davamiyyət yalnız həmin gün qeyd edilə bilər.', 'Davamiyyət kilidlənib', ['response' => 403]);
    }
    if ($this->teacher_attendance_time_locked($lesson_date, $lesson_hour)) {
      $window = $this->attendance_window($lesson_hour);
      $msg = ($lesson_date !== current_time('Y-m-d')) ? 'Müəllim davamiyyəti yalnız dərsin keçirildiyi gün yaza bilər.' : ('Bu dərs saatı üçün davamiyyət vaxtı bitib. Təyin edilmiş vaxt: '.($window['start'] ?: '—').'–'.($window['end'] ?: '—').'.');
      wp_die($msg, 'Davamiyyət vaxtı bitib', ['response'=>403]);
    }
    if (!$this->owns_group($group_id)) $this->redirect_back(['ej_msg' => 'Bu qrupa giriş icazəniz yoxdur.']);
    if (!$this->is_admin_user() && !$this->teacher_subject_allowed_for_group($this->teacher_user_id(), $group_id, $subject_id)) {
      wp_die('Bu fənn sizə təyin edilməyib və ya seçilmiş qrupa bağlı deyil.', 'Giriş qadağandır', ['response' => 403]);
    }

    $existing_lesson_id = $this->get_lesson_id($group_id, $subject_id, $lesson_date, 0, $lesson_hour);
    if (!$this->is_admin_user() && $existing_lesson_id) {
      $saved_count = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}ej_attendance WHERE lesson_id=%d", $existing_lesson_id));
      if ($saved_count > 0) wp_die('Bu dərsin davamiyyəti artıq yadda saxlanılıb və dəyişdirilə bilməz. Düzəliş üçün administratora müraciət edin.', 'Davamiyyət kilidlənib', ['response' => 403]);
    }
    $lesson_id = $existing_lesson_id ?: $this->get_or_create_lesson($group_id, $subject_id, $lesson_date, 0, $lesson_hour);
    // Mövzunu dərsin öz qeydində saxlayırıq; bu sahə hər qrup/fənn/tarix/saat üçün ayrıdır.
    $wpdb->update($wpdb->prefix.'ej_lessons', ['title' => $lesson_topic], ['id' => $lesson_id]);

    $present_ids = isset($_POST['present']) && is_array($_POST['present']) ? array_map('intval', $_POST['present']) : [];
    $students = $this->get_group_students($group_id);

    $att_table = $wpdb->prefix.'ej_attendance';
    foreach ($students as $st) {
      $sid = intval($st->id);
      $present = in_array($sid, $present_ids, true) ? 1 : 0;

      $note = sanitize_textarea_field($_POST['student_note'][$sid] ?? '');
      $reason = sanitize_key($_POST['absence_reason'][$sid] ?? 'unexcused');
      if (!in_array($reason, ['excused','unexcused'], true)) $reason = 'unexcused';
      $data = ['present'=>$present, 'note'=>$note, 'absence_reason'=>$reason];
      $existing = $wpdb->get_var($wpdb->prepare("SELECT id FROM $att_table WHERE lesson_id=%d AND student_id=%d", $lesson_id, $sid));
      if ($existing) $wpdb->update($att_table, $data, ['id' => $existing]);
      else $wpdb->insert($att_table, array_merge($data, ['lesson_id' => $lesson_id, 'student_id' => $sid]));
    }

    $this->redirect_back(['ej_ok' => 'Davamiyyət yadda saxlanıldı.', 'group_id'=>$group_id, 'subject_id'=>$subject_id, 'lesson_date'=>$lesson_date, 'lesson_hour'=>$lesson_hour]);
  }

  private function action_save_grades() {
    global $wpdb;
    $group_id = $this->int($_POST['group_id'] ?? 0);
    $subject_id = $this->int($_POST['subject_id'] ?? 0);
    $lesson_date = $this->date($_POST['lesson_date'] ?? '');
    if (!$group_id || !$subject_id || !$lesson_date) $this->redirect_back(['ej_msg' => 'Qrup, fənn və tarix tələb olunur.']);
    if (!$this->owns_group($group_id)) wp_die('Bu qrupa giriş icazəniz yoxdur.', 'Giriş qadağandır', ['response' => 403]);
    if (!$this->is_admin_user() && !$this->teacher_subject_allowed_for_group($this->teacher_user_id(), $group_id, $subject_id)) {
      wp_die('Bu fənn sizə təyin edilməyib və ya seçilmiş qrupa bağlı deyil.', 'Giriş qadağandır', ['response' => 403]);
    }

    $existing_lesson_id = $this->get_lesson_id($group_id, $subject_id, $lesson_date, 1);
    if (!$this->is_admin_user() && $existing_lesson_id) {
      $saved_count = (int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}ej_grades WHERE lesson_id=%d", $existing_lesson_id));
      if ($saved_count > 0) wp_die('Bu dərsin qiymətləri artıq yadda saxlanılıb və dəyişdirilə bilməz. Düzəliş üçün administratora müraciət edin.', 'Qiymətlər kilidlənib', ['response' => 403]);
    }
    $lesson_id = $existing_lesson_id ?: $this->get_or_create_lesson($group_id, $subject_id, $lesson_date, 1);

    $grades = isset($_POST['grade']) && is_array($_POST['grade']) ? $_POST['grade'] : [];
    $notes  = isset($_POST['note']) && is_array($_POST['note']) ? $_POST['note'] : [];

    $students = $this->get_group_students($group_id);
    $g_table = $wpdb->prefix.'ej_grades';

    foreach ($students as $st) {
      $sid = intval($st->id);
      $g = isset($grades[$sid]) ? trim($grades[$sid]) : '';
      $note = isset($notes[$sid]) ? $this->s($notes[$sid]) : '';
      $g_val = ($g === '') ? null : floatval($g);

      $existing = $wpdb->get_var($wpdb->prepare("SELECT id FROM $g_table WHERE lesson_id=%d AND student_id=%d", $lesson_id, $sid));
      if ($existing) $wpdb->update($g_table, ['grade' => $g_val, 'note' => $note ?: null], ['id' => $existing]);
      else $wpdb->insert($g_table, ['lesson_id' => $lesson_id, 'student_id' => $sid, 'grade' => $g_val, 'note' => $note ?: null]);
    }

    $this->redirect_back(['ej_ok' => 'Qiymətlər yadda saxlanıldı.']);
  }

  // ===== Data helpers =====
  private function get_groups() {
    global $wpdb;
    $t = $wpdb->prefix.'ej_groups';
    if ($this->is_admin_user()) return $wpdb->get_results("SELECT * FROM $t ORDER BY created_at DESC");
    $uid = $this->teacher_user_id();
    return $wpdb->get_results($wpdb->prepare("SELECT g.* FROM $t g JOIN {$wpdb->prefix}ej_teacher_groups tg ON tg.group_id=g.id WHERE tg.teacher_user_id=%d ORDER BY g.created_at DESC", $uid));
  }

  /** Return the lowest unused positive student ID, reusing deleted IDs. */
  private function next_student_id() {
    global $wpdb;
    $table = $wpdb->prefix . 'ej_students';
    $ids = $wpdb->get_col("SELECT id FROM $table ORDER BY id ASC");
    $candidate = 1;
    foreach ($ids as $id) {
      $id = (int) $id;
      if ($id < $candidate) continue;
      if ($id === $candidate) { $candidate++; continue; }
      if ($id > $candidate) break;
    }
    return $candidate;
  }

  private function get_students() {
    global $wpdb;
    $t = $wpdb->prefix.'ej_students';
    return $wpdb->get_results("SELECT * FROM $t ORDER BY created_at DESC");
  }

  private function get_subjects() {
    global $wpdb;
    $t = $wpdb->prefix.'ej_subjects';
    if ($this->is_admin_user()) return $wpdb->get_results("SELECT * FROM $t ORDER BY name ASC");
    $ts = $wpdb->prefix.'ej_teacher_subjects';
    return $wpdb->get_results($wpdb->prepare(
      "SELECT s.* FROM $t s JOIN $ts ts ON ts.subject_id=s.id WHERE ts.teacher_user_id=%d ORDER BY s.name ASC",
      $this->teacher_user_id()
    ));
  }

  private function get_subjects_for_group($group_id) {
    global $wpdb;
    $group_id = intval($group_id);
    if (!$group_id) return $this->get_subjects();
    $gs = $wpdb->prefix.'ej_group_subjects';
    $s = $wpdb->prefix.'ej_subjects';
    $sql = "SELECT subj.* FROM $gs g JOIN $s subj ON subj.id=g.subject_id WHERE g.group_id=%d";
    $args = [$group_id];
    if (!$this->is_admin_user()) {
      $ts = $wpdb->prefix.'ej_teacher_subjects';
      $sql .= " AND EXISTS (SELECT 1 FROM $ts ts WHERE ts.subject_id=subj.id AND ts.teacher_user_id=%d)";
      $args[] = $this->teacher_user_id();
    }
    $sql .= " ORDER BY subj.name ASC";
    return $wpdb->get_results($wpdb->prepare($sql, $args));
  }

  private function teacher_has_subject($teacher_id, $subject_id) {
    global $wpdb;
    $table = $wpdb->prefix.'ej_teacher_subjects';
    return (bool) $wpdb->get_var($wpdb->prepare(
      "SELECT id FROM $table WHERE teacher_user_id=%d AND subject_id=%d",
      absint($teacher_id), absint($subject_id)
    ));
  }

  private function teacher_subject_allowed_for_group($teacher_id, $group_id, $subject_id) {
    global $wpdb;
    $gs = $wpdb->prefix.'ej_group_subjects';
    $linked = $wpdb->get_var($wpdb->prepare(
      "SELECT id FROM $gs WHERE group_id=%d AND subject_id=%d", absint($group_id), absint($subject_id)
    ));
    return (bool) $linked && $this->teacher_has_subject($teacher_id, $subject_id);
  }

  private function get_students_not_in_group($group_id) {
    // “Yeni yaradılmış tələbələr” kimi: heç bir qrupa əlavə olunmamış tələbələr
    global $wpdb;
    $st = $wpdb->prefix.'ej_students';
    $gs = $wpdb->prefix.'ej_group_students';

    return $wpdb->get_results(
      "SELECT s.* FROM $st s
       WHERE s.id NOT IN (SELECT student_id FROM $gs)
       ORDER BY s.created_at DESC"
    );
  }

  private function get_group_students($group_id) {
    global $wpdb;
    $gs = $wpdb->prefix.'ej_group_students';
    $st = $wpdb->prefix.'ej_students';
    return $wpdb->get_results($wpdb->prepare(
      "SELECT s.* FROM $gs g
       JOIN $st s ON s.id=g.student_id
       WHERE g.group_id=%d
       ORDER BY s.last_name ASC, s.first_name ASC", $group_id
    ));
  }

  private function get_attendance_map($lesson_id) {
    global $wpdb;
    $t = $wpdb->prefix.'ej_attendance';
    $rows = $wpdb->get_results($wpdb->prepare("SELECT student_id, present FROM $t WHERE lesson_id=%d", $lesson_id));
    $m = [];
    foreach ($rows as $r) $m[intval($r->student_id)] = intval($r->present);
    return $m;
  }

  private function get_grades_map($lesson_id) {
    global $wpdb;
    $t = $wpdb->prefix.'ej_grades';
    $rows = $wpdb->get_results($wpdb->prepare("SELECT student_id, grade, note FROM $t WHERE lesson_id=%d", $lesson_id));
    $m = [];
    foreach ($rows as $r) $m[intval($r->student_id)] = ['grade' => $r->grade, 'note' => $r->note];
    return $m;
  }

  private function get_lesson_id($group_id, $subject_id, $lesson_date, $is_exam, $lesson_hour = 1) {
    global $wpdb;
    $t = $wpdb->prefix.'ej_lessons';
    return $wpdb->get_var($wpdb->prepare(
      "SELECT id FROM $t WHERE group_id=%d AND subject_id=%d AND lesson_date=%s AND is_exam=%d AND lesson_hour=%d",
      $group_id, $subject_id, $lesson_date, $is_exam, $lesson_hour
    ));
  }

  private function notice_box() {
    $ok = isset($_GET['ej_ok']) ? sanitize_text_field($_GET['ej_ok']) : '';
    $msg = isset($_GET['ej_msg']) ? sanitize_text_field($_GET['ej_msg']) : '';
    if ($ok) echo '<div class="notice notice-success"><p>'.esc_html($ok).'</p></div>';
    if ($msg) echo '<div class="notice notice-error"><p>'.esc_html($msg).'</p></div>';
  }

  /** Read the first worksheet from an XLSX file without requiring third-party libraries. */
  private function read_xlsx_rows($path) {
    if (!class_exists('ZipArchive') || !class_exists('DOMDocument')) {
      return new WP_Error('ej_xlsx_support', 'Serverdə XLSX oxumaq üçün ZipArchive və DOM XML modulları aktiv olmalıdır. CSV faylını da yükləyə bilərsiniz.');
    }
    $zip = new ZipArchive();
    if ($zip->open($path) !== true) return new WP_Error('ej_xlsx_open', 'Excel faylını açmaq mümkün olmadı.');
    $shared = [];
    $shared_xml = $zip->getFromName('xl/sharedStrings.xml');
    if ($shared_xml !== false) {
      $dom = new DOMDocument();
      if (@$dom->loadXML($shared_xml, LIBXML_NONET)) {
        $xp = new DOMXPath($dom);
        foreach ($xp->query('//*[local-name()="si"]') as $si) {
          $v = ''; foreach ($xp->query('.//*[local-name()="t"]', $si) as $t) $v .= $t->textContent;
          $shared[] = $v;
        }
      }
    }
    $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
    if ($sheet === false) { $zip->close(); return new WP_Error('ej_xlsx_sheet', 'Excel faylında ilk iş vərəqi tapılmadı.'); }
    $dom = new DOMDocument();
    if (!@$dom->loadXML($sheet, LIBXML_NONET)) { $zip->close(); return new WP_Error('ej_xlsx_xml', 'Excel faylının quruluşu oxunmadı.'); }
    $xp = new DOMXPath($dom); $rows = [];
    foreach ($xp->query('//*[local-name()="sheetData"]/*[local-name()="row"]') as $rowNode) {
      $row = [];
      foreach ($xp->query('./*[local-name()="c"]', $rowNode) as $cell) {
        $ref = $cell->getAttribute('r'); preg_match('/^([A-Z]+)/i', $ref, $m); $col = 0;
        if (!empty($m[1])) { foreach (str_split(strtoupper($m[1])) as $ch) $col = $col * 26 + ord($ch) - 64; $col--; }
        $type = $cell->getAttribute('t'); $value = '';
        if ($type === 'inlineStr') { foreach ($xp->query('.//*[local-name()="t"]', $cell) as $t) $value .= $t->textContent; }
        else { $v = $xp->query('./*[local-name()="v"]', $cell)->item(0); $value = $v ? $v->textContent : ''; if ($type === 's') $value = $shared[intval($value)] ?? ''; }
        $row[$col] = trim((string)$value);
      }
      if ($row) { ksort($row); $max = max(array_keys($row)); $filled = []; for ($i=0; $i<=$max; $i++) $filled[] = $row[$i] ?? ''; $rows[] = $filled; }
    }
    $zip->close(); return $rows;
  }

  private function normalize_import_header($value) {
    $value = trim((string)$value, " \t\n\r\0\x0B\xEF\xBB\xBF");
    $value = function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
    $value = strtr($value, ['ə'=>'e','ı'=>'i','ö'=>'o','ü'=>'u','ğ'=>'g','ş'=>'s','ç'=>'c']);
    return preg_replace('/[^a-z0-9]+/', '', $value);
  }

  private function action_import_roster_excel() {
    if (!current_user_can('manage_options')) wp_die('Bu əməliyyat yalnız administrator üçündür.');
    if (empty($_FILES['ej_roster_file']['tmp_name']) || !is_uploaded_file($_FILES['ej_roster_file']['tmp_name'])) $this->redirect_back(['ej_msg'=>'Excel faylı seçilməyib.']);
    $file = $_FILES['ej_roster_file'];
    if (!empty($file['error'])) $this->redirect_back(['ej_msg'=>'Fayl yüklənərkən xəta baş verdi.']);
    if (!empty($file['size']) && $file['size'] > 8 * 1024 * 1024) $this->redirect_back(['ej_msg'=>'Fayl 8 MB-dan kiçik olmalıdır.']);
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($ext === 'xlsx') $rows = $this->read_xlsx_rows($file['tmp_name']);
    elseif ($ext === 'csv') {
      $rows = []; $fh = fopen($file['tmp_name'], 'r');
      if ($fh) { $first = fgets($fh); if ($first !== false) { $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ','; rewind($fh); while (($r = fgetcsv($fh, 0, $delimiter)) !== false) $rows[] = $r; } fclose($fh); }
    } else $this->redirect_back(['ej_msg'=>'Yalnız .xlsx və ya .csv faylı qəbul edilir.']);
    if (is_wp_error($rows)) $this->redirect_back(['ej_msg'=>$rows->get_error_message()]);
    if (count($rows) < 2) $this->redirect_back(['ej_msg'=>'Faylda başlıq və ən azı bir tələbə sətri olmalıdır.']);

    $headers = array_map([$this, 'normalize_import_header'], $rows[0]);
    $col = ['group'=>-1,'first'=>-1,'last'=>-1,'fullname'=>-1,'father'=>-1,'note'=>-1,'address'=>-1,'phone'=>-1,'subject'=>-1,'teacher'=>-1,'wp'=>-1,'code'=>-1];
    foreach ($headers as $i=>$h) {
      if (in_array($h, ['qrup','qruplar','group','groupname','qrupadi'], true)) $col['group']=$i;
      elseif (in_array($h, ['ad','adlar','telebeadi','telebeadlari','firstname'], true)) $col['first']=$i;
      elseif (in_array($h, ['soyad','soyadlar','soyadi','soyadlari','lastname','surname'], true)) $col['last']=$i;
      elseif (in_array($h, ['ataadi','ataninadi','fathername','fathersname','ata'], true)) $col['father']=$i;
      elseif (in_array($h, ['elaveqeyd','qeyd','note','notes','comment','comments'], true)) $col['note']=$i;
      elseif (in_array($h, ['unvan','address','yasayisunvani'], true)) $col['address']=$i;
      elseif (in_array($h, ['telefon','telefonnomresi','telefonnummer','phone','phonenumber','mobile','mobil'], true)) $col['phone']=$i;
      elseif (in_array($h, ['fen','fenler','fenn','subject','subjectname','fennadi'], true)) $col['subject']=$i;
      elseif (in_array($h, ['muellim','muellimler','muellimadi','teacher','teachername','müəllim'], true)) $col['teacher']=$i;
      elseif (in_array($h, ['telebeadsoyad','adsoyad','fullname','telebeninadisoyadi','telebeadlarisoyadlari'], true)) $col['fullname']=$i;
      elseif (in_array($h, ['telebekodu','kod','studentcode','studentidcode'], true)) $col['code']=$i;
      elseif (strpos($h, 'wp') !== false && (strpos($h, 'id') !== false || strpos($h, 'istifadeci') !== false || strpos($h, 'user') !== false)) $col['wp']=$i;
    }
    if (($col['first'] < 0 || $col['last'] < 0) && $col['fullname'] < 0) {
      $this->redirect_back(['ej_msg'=>'Ən azı Ad və Soyad (və ya Ad Soyad) sütunları tələb olunur. Qrup, ata adı, ünvan, telefon, fənn və müəllim sütunları boş qala bilər.']);
    }

    global $wpdb; $gt=$wpdb->prefix.'ej_groups'; $st=$wpdb->prefix.'ej_students'; $gst=$wpdb->prefix.'ej_group_students';
    $subt=$wpdb->prefix.'ej_subjects'; $gsub=$wpdb->prefix.'ej_group_subjects'; $tsub=$wpdb->prefix.'ej_teacher_subjects';
    $created_groups=0; $created_students=0; $assigned=0; $created_subjects=0; $mapped=0; $skipped=0; $errors=0;
    $group_cache=[]; $subject_cache=[]; $teacher_cache=[];
    foreach (array_slice($rows,1) as $row) {
      $val = function($key) use ($row,$col) { return $col[$key] >= 0 ? trim((string)($row[$col[$key]] ?? '')) : ''; };
      $group_name = sanitize_text_field($val('group'));
      $subject_name = sanitize_text_field($val('subject'));
      $teacher_name = sanitize_text_field($val('teacher'));
      $father = sanitize_text_field($val('father'));
      $note = sanitize_textarea_field($val('note'));
      $address = sanitize_textarea_field($val('address'));
      $phone = sanitize_text_field($val('phone'));
      $code = sanitize_text_field($val('code'));
      if ($col['fullname'] >= 0) {
        $full = sanitize_text_field($val('fullname')); $parts = preg_split('/\s+/u', $full, -1, PREG_SPLIT_NO_EMPTY);
        if (count($parts) < 2) { if (!$group_name && !$full && !$subject_name && !$teacher_name) continue; $skipped++; continue; }
        $first = array_shift($parts); $last = implode(' ', $parts);
      } else { $first = sanitize_text_field($val('first')); $last = sanitize_text_field($val('last')); }
      $wpid = $col['wp'] >= 0 ? absint($val('wp')) : 0;
      if (!$first || !$last) { if (implode('', array_map('trim', $row)) === '') continue; $skipped++; continue; }

      $gid = 0;
      if ($group_name !== '') {
        if (!isset($group_cache[$group_name])) {
          $gid = (int)$wpdb->get_var($wpdb->prepare("SELECT id FROM $gt WHERE name=%s ORDER BY id ASC LIMIT 1", $group_name));
          if (!$gid) { $ok=$wpdb->insert($gt,['name'=>$group_name,'year'=>null,'teacher_user_id'=>null]); if (!$ok) { $errors++; continue; } $gid=(int)$wpdb->insert_id; $created_groups++; }
          $group_cache[$group_name]=$gid;
        }
        $gid=(int)$group_cache[$group_name];
      }

      $student_id = $wpid ? (int)$wpdb->get_var($wpdb->prepare("SELECT id FROM $st WHERE wp_user_id=%d LIMIT 1",$wpid)) : 0;
      if (!$student_id && $code !== '') $student_id=(int)$wpdb->get_var($wpdb->prepare("SELECT id FROM $st WHERE student_code=%s LIMIT 1",$code));
      if (!$student_id) $student_id=(int)$wpdb->get_var($wpdb->prepare("SELECT id FROM $st WHERE first_name=%s AND last_name=%s LIMIT 1",$first,$last));
      $student_data=['first_name'=>$first,'last_name'=>$last,'father_name'=>$father ?: null,'note'=>$note ?: null,'address'=>$address ?: null,'phone'=>$phone ?: null,'student_code'=>$code ?: null,'wp_user_id'=>$wpid ?: null];
      if (!$student_id) { $student_data['id'] = $this->next_student_id(); $student_data['imported_via_excel']=1; if (!$wpdb->insert($st,$student_data)) { $errors++; continue; } $student_id=(int)$student_data['id']; $created_students++; }
      else {
        // Empty spreadsheet cells never erase existing data; non-empty cells update it.
        $update=[]; foreach (['first_name','last_name','father_name','note','address','phone','student_code','wp_user_id'] as $k) if ($student_data[$k] !== null && $student_data[$k] !== '') $update[$k]=$student_data[$k];
        if ($update) $wpdb->update($st,$update,['id'=>$student_id]);
      }
      if ($gid) { $exists=$wpdb->get_var($wpdb->prepare("SELECT id FROM $gst WHERE group_id=%d AND student_id=%d",$gid,$student_id)); if (!$exists) { if ($wpdb->insert($gst,['group_id'=>$gid,'student_id'=>$student_id])) $assigned++; else $errors++; } }

      $sid=0;
      if ($subject_name !== '') {
        if (!isset($subject_cache[$subject_name])) {
          $sid=(int)$wpdb->get_var($wpdb->prepare("SELECT id FROM $subt WHERE name=%s LIMIT 1",$subject_name));
          if (!$sid) { if ($wpdb->insert($subt,['name'=>$subject_name])) { $sid=(int)$wpdb->insert_id; $created_subjects++; } else { $errors++; continue; } }
          $subject_cache[$subject_name]=$sid;
        }
        $sid=(int)$subject_cache[$subject_name];
        if ($gid) { $exists=$wpdb->get_var($wpdb->prepare("SELECT id FROM $gsub WHERE group_id=%d AND subject_id=%d",$gid,$sid)); if (!$exists) $wpdb->insert($gsub,['group_id'=>$gid,'subject_id'=>$sid]); }
      }
      if ($teacher_name !== '') {
        if (!isset($teacher_cache[$teacher_name])) {
          $u=get_user_by('login',sanitize_user($teacher_name,true));
          if (!$u) { $u=get_users(['role'=>'ej_teacher','search'=>'*'.esc_attr($teacher_name).'*','search_columns'=>['display_name','user_login'],'number'=>1]); $u=$u ? $u[0] : false; }
          if (!$u) { $all=get_users(['role'=>'ej_teacher','number'=>-1]); foreach($all as $candidate) if (strcasecmp($candidate->display_name,$teacher_name)===0 || strcasecmp($candidate->user_login,$teacher_name)===0) { $u=$candidate; break; } }
          $teacher_cache[$teacher_name]=$u ? (int)$u->ID : 0;
        }
        $tid=(int)$teacher_cache[$teacher_name];
        if ($tid) {
          if ($gid) { $wpdb->insert($wpdb->prefix.'ej_teacher_groups',['teacher_user_id'=>$tid,'group_id'=>$gid],['%d','%d']); if (!$wpdb->get_var($wpdb->prepare("SELECT teacher_user_id FROM $gt WHERE id=%d",$gid))) $wpdb->update($gt,['teacher_user_id'=>$tid],['id'=>$gid]); }
          if ($sid) { $exists=$wpdb->get_var($wpdb->prepare("SELECT id FROM $tsub WHERE teacher_user_id=%d AND subject_id=%d",$tid,$sid)); if (!$exists) $wpdb->insert($tsub,['teacher_user_id'=>$tid,'subject_id'=>$sid]); }
        } else { $skipped++; }
      }
      $mapped++;
    }
    $message=sprintf('İdxal tamamlandı: %d yeni qrup, %d yeni tələbə, %d tələbə-qrup əlaqəsi, %d yeni fənn; %d sətir emal edildi.', $created_groups,$created_students,$assigned,$created_subjects,$mapped);
    if ($skipped) $message.=' Natamam sətirlər və ya tapılmayan müəllimlər: '.$skipped.'.';
    if ($errors) $message.=' Xətalı əməliyyatlar: '.$errors.'.';
    $this->redirect_back(['ej_ok'=>$message]);
  }

  public function page_import() {
    $this->ensure_access();
    $this->ensure_admin_only();
    if (!current_user_can('manage_options')) wp_die('Excel-dən idxal yalnız administrator üçün əlçatandır.');
    echo '<div class="wrap"><h1>Excel-dən tam məlumat idxalı</h1>';
    $this->notice_box();
    echo '<div class="ej-card" style="max-width:1000px"><p>Bir Excel sətrində bir tələbə qeyd edin. Ad və Soyad vacibdir; digər sütunlar, o cümlədən Qrup, Ata adı, Ünvan, Telefon, Fənn və Müəllim boş qala bilər. Boş xanalar mövcud məlumatları silmir və sonradan sistemdə əlavə edilə bilər.</p>';
    echo '<h2>Sütun başlıqları (bu adlardan istifadə edin)</h2><p><code>Qrup | Ad | Soyad | Ata adı | Əlavə qeyd | Ünvan | Telefon | Fənn | Müəllim | Tələbə kodu | WP User ID</code></p>';
    echo '<p>Nümunə: <code>1A | Aysel | Məmmədova | Rəşad | Qeyd yoxdur | Bakı, Nərimanov | 0501234567 | Riyaziyyat | Elvin Məmmədov | T-001 |</code></p>';
    echo '<ul><li>Qrup yoxdursa avtomatik yaradılır; boşdursa tələbə qrupa bağlanmır.</li><li>Fənn yoxdursa avtomatik yaradılır; qrup göstərilibsə həmin qrupa bağlanır.</li><li>Müəllim sütununda mövcud müəllimin giriş kodunu və ya sistemdəki adını yazın. Tapılarsa qrup və fənn təyinatı yaradılır.</li><li>Əlavə qeyd sütunu istəyə bağlıdır. Bu versiyada idxal olunan tələbələr işarələnir ki, aşağıdakı düymə ilə onları ayrıca silmək mümkün olsun.</li><li>Köhnə versiyada idxal edilmiş tələbələr ayrıca işarələnmədiyindən bu düymə onları avtomatik tanımaya bilər.</li><li>Qəbul edilən formatlar: <code>.xlsx</code> və <code>.csv</code>. Fayl 8 MB-dan kiçik olmalıdır.</li></ul>';
    echo '<form method="post" enctype="multipart/form-data">';
    wp_nonce_field('ej_action_nonce');
    echo '<input type="hidden" name="ej_action" value="import_roster_excel"><input type="hidden" name="MAX_FILE_SIZE" value="8388608"><input type="file" name="ej_roster_file" accept=".xlsx,.csv" required> ';
    submit_button('Faylı yüklə və bütün məlumatları idxal et','primary','submit',false);
    echo '</form><hr><form method="post" onsubmit="return confirm(\'Əvvəlki Excel idxalı ilə əlavə edilmiş tələbələr və onların davamiyyət/qiymət qeydləri silinsin? Bu əməliyyat geri qaytarılmır.\')">';
    wp_nonce_field('ej_action_nonce');
    echo '<input type="hidden" name="ej_action" value="delete_previous_import_students">';
    submit_button('Əvvəlki yüklənənləri sil','delete','submit',false);
    echo '</form></div></div>';
  }

  // ===== Pages =====
  public function page_dashboard() {
    $this->ensure_access();
    echo '<div class="wrap"><h1>Elektron Jurnal <span style="font-size:12px;opacity:.7">v1.7.6</span></h1>';
    $this->notice_box();
    echo '<div class="ej-grid">';
    echo '<div class="ej-card"><h2>Tez keçid</h2><ul>';
    echo '<li><a href="'.esc_url(admin_url('admin.php?page=ej_attendance')).'">Davamiyyət</a></li>';
    if ($this->is_admin_user()) {
      echo '<li><a href="'.esc_url(admin_url('admin.php?page=ej_groups')).'">Qruplar</a></li>';
      echo '<li><a href="'.esc_url(admin_url('admin.php?page=ej_students')).'">Tələbələr</a></li>';
      echo '<li><a href="'.esc_url(admin_url('admin.php?page=ej_subjects')).'">Fənlər</a></li>';
      echo '<li><a href="'.esc_url(admin_url('admin.php?page=ej_grades')).'">Qiymətlər</a></li>';
      echo '<li><a href="'.esc_url(admin_url('admin.php?page=ej_reports')).'">Hesabatlar</a></li>';
      echo '<li><a href="'.esc_url(admin_url('admin.php?page=ej_import')).'">Excel-dən idxal</a></li>';
    }
    echo '</ul></div>';
    echo '<div class="ej-card"><h2>Məlumat</h2>
      <p><b>1.3.0</b>: müəllim filtr + tələbə paneli + qrup-fənn əlaqəsi (fənn seçimi qrupa görə).</p>
      <p><code>[ej_student_dashboard]</code> shortcode-u ilə tələbə yalnız öz davamiyyət/qiymətini görür (wp_user_id bağlı olmalıdır).</p>
    </div>';
    echo '</div></div>';
  }

  public function page_groups() {
    $this->ensure_access();
    $this->ensure_admin_only();
    $groups = $this->get_groups();
    $edit_group_id = isset($_GET['edit_group_id']) ? intval($_GET['edit_group_id']) : 0;
    $edit_group = null;
    if ($edit_group_id) {
      global $wpdb;
      $edit_group = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}ej_groups WHERE id=%d", $edit_group_id));
      if ($edit_group && !$this->owns_group($edit_group_id)) $edit_group = null;
    }

    echo '<div class="wrap"><h1>Qruplar</h1>';
    $this->notice_box();

    if ($edit_group) {
      echo '<div class="ej-card ej-full"><h2>Qrup düzəlişi</h2><form method="post">';
      wp_nonce_field('ej_action_nonce');
      echo '<input type="hidden" name="ej_action" value="update_group">';
      echo '<input type="hidden" name="group_id" value="'.intval($edit_group->id).'">';
      echo '<div class="ej-row"><div><label>Qrup adı</label><br><input class="regular-text" name="name" value="'.esc_attr($edit_group->name).'" required></div>';
      echo '<div><label>İl (opsional)</label><br><input class="small-text" type="number" name="year" min="2000" max="2100" value="'.esc_attr($edit_group->year).'"></div>';
      echo '<div class="ej-row-btn"><br><button class="button button-primary">Yadda saxla</button> ';
      echo '<a class="button" href="'.esc_url(admin_url('admin.php?page=ej_groups')).'">Ləğv et</a></div></div></form></div>';
    }

    echo '<div class="ej-grid">';
    echo '<div class="ej-card">';
    echo '<h2>Yeni qrup</h2>';
    echo '<form method="post">';
    wp_nonce_field('ej_action_nonce');
    echo '<input type="hidden" name="ej_action" value="create_group"/>';
    echo '<p><label>Qrup adı</label><br><input class="regular-text" name="name" required></p>';
    echo '<p><label>İl (opsional)</label><br><input class="small-text" name="year" type="number" min="2000" max="2100"></p>';
    submit_button('Yarat', 'primary', 'submit', false);
    echo '</form>';
    echo '</div>';

    echo '<div class="ej-card">';
    echo '<h2>Qruplar siyahısı</h2>';
    if (!$groups) {
      echo '<p>Hələ qrup yoxdur.</p>';
    } else {
      echo '<form method="post" onsubmit="return confirm(\'Seçilmiş qruplar silinsin?\')"><input type="hidden" name="ej_action" value="bulk_delete_groups">'; wp_nonce_field('ej_action_nonce'); echo '<table class="widefat striped"><thead><tr><th><input type="checkbox" class="ej-select-all"></th><th>ID</th><th>Ad</th><th>İl</th><th>Əməliyyat</th></tr></thead><tbody>';
      foreach ($groups as $g) {
        echo '<tr>';
        echo '<td><input type="checkbox" name="group_ids[]" value="'.intval($g->id).'"></td>';
        echo '<td>'.intval($g->id).'</td>';
        echo '<td>'.esc_html($g->name).'</td>';
        echo '<td>'.($g->year ? intval($g->year) : '—').'</td>';
        echo '<td><a class="button button-small" href="'.esc_url(admin_url('admin.php?page=ej_groups&edit_group_id='.intval($g->id))).'">Düzəliş et</a> ';
        echo '<a class="button button-secondary" href="'.esc_url(admin_url('admin.php?page=ej_students&group_id='.intval($g->id))).'">Tələbələr</a>
          <a class="button" href="'.esc_url(admin_url('admin.php?page=ej_groups&group_id='.intval($g->id))).'">Fənlər</a></td>';
        echo '</tr>';
      }
      echo '</tbody></table>'; submit_button('Seçilmiş qrupları sil','delete','submit',false); echo '</form>';
    }
    // Qrup fənləri (qrup seçilibsə)
    $selected_group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
    if ($selected_group_id) {
      if ($selected_group_id) $this->ensure_group_access($selected_group_id);
      global $wpdb;
      $all_subjects = $this->get_subjects();
      $gs_table = $wpdb->prefix.'ej_group_subjects';
      $selected = $wpdb->get_col($wpdb->prepare("SELECT subject_id FROM $gs_table WHERE group_id=%d", $selected_group_id));
      $selected = array_map('intval', $selected);

      echo '<div class="ej-card ej-full">';
      echo '<h2>Qrup fənləri</h2>';
      echo '<p class="description">Seçilmiş qrup: <b>'.esc_html($selected_group_id).'</b>. Bu qrupa aid fənləri seç.</p>';
      if (!$all_subjects) {
        echo '<p>Əvvəl fənn yaradın.</p>';
      } else {
        echo '<form method="post">';
        wp_nonce_field('ej_action_nonce');
        echo '<input type="hidden" name="ej_action" value="save_group_subjects"/>';
        echo '<input type="hidden" name="group_id" value="'.intval($selected_group_id).'"/>';
        echo '<div style="columns:2;max-width:800px">';
        foreach ($all_subjects as $s) {
          $sid = intval($s->id);
          $chk = in_array($sid, $selected, true);
          echo '<label style="display:block;margin:6px 0"><input type="checkbox" name="subject_ids[]" value="'.$sid.'" '.checked($chk,true,false).'> '.esc_html($s->name).'</label>';
        }
        echo '</div>';
        submit_button('Yadda saxla', 'primary');
        echo '</form>';
      }
      echo '</div>';
    }

    echo '</div>';
    echo '</div></div>';
  }
  private function students_page_url($extra = '') {
    $url = admin_url('admin.php?page=ej_students');
    if ($extra) $url .= $extra;
    return $url;
  }



  public function page_students() {
    $this->ensure_access();
    $this->ensure_admin_only();

    $selected_group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
    $edit_student_id = isset($_GET['edit_student_id']) ? intval($_GET['edit_student_id']) : 0;
    if ($selected_group_id) $this->ensure_group_access($selected_group_id);

    $groups = $this->get_groups();
    $students = $this->get_students();
    $available_students = $this->get_students_not_in_group($selected_group_id);

    $edit_student = null;
    if (!empty($edit_student_id)) {
      global $wpdb;
      $st_table = $wpdb->prefix.'ej_students';
      $edit_student = $wpdb->get_row($wpdb->prepare("SELECT * FROM $st_table WHERE id=%d", $edit_student_id));
    }

    echo '<div class="wrap"><h1>Tələbələr</h1>';
    $this->notice_box();


    if (!empty($edit_student_id) && $edit_student) {
      echo '<div class="ej-card ej-full">';
      echo '<h2>Tələbə düzəlişi</h2>';
      echo '<form method="post">';
      wp_nonce_field('ej_action_nonce');
      echo '<input type="hidden" name="ej_action" value="update_student">';
      echo '<input type="hidden" name="student_id" value="'.intval($edit_student->id).'">';

      echo '<div class="ej-row">';
      echo '<div><label>Ad</label><br><input class="regular-text" name="first_name" value="'.esc_attr($edit_student->first_name).'" required></div>';
      echo '<div><label>Soyad</label><br><input class="regular-text" name="last_name" value="'.esc_attr($edit_student->last_name).'" required></div>';
      echo '<div><label>Ata adı</label><br><input class="regular-text" name="father_name" value="'.esc_attr($edit_student->father_name ?? '').'"></div>';
      echo '<div><label>Əlavə qeyd</label><br><textarea class="regular-text" name="note" rows=2>'.esc_textarea($edit_student->note ?? '').'</textarea></div>';
      echo '<div><label>Ünvan</label><br><input class="regular-text" name="address" value="'.esc_attr($edit_student->address ?? '').'"></div>';
      echo '<div><label>Telefon</label><br><input class="regular-text" name="phone" value="'.esc_attr($edit_student->phone ?? '').'"></div>';
      echo '<div><label>Tələbə kodu</label><br><input class="regular-text" name="student_code" value="'.esc_attr($edit_student->student_code).'" placeholder="opsional"></div>';
      echo '<div><label>WP User ID</label><br><input class="regular-text" name="wp_user_id" type="number" min="1" value="'.esc_attr($edit_student->wp_user_id).'" placeholder="opsional"></div>';
      echo '<div class="ej-row-btn"><br><button class="button button-primary">Yadda saxla</button> ';
      echo '<a class="button" href="'.esc_url(admin_url('admin.php?page=ej_students')).'">Ləğv et</a></div>';
      echo '</div>';

      echo '</form>';
      echo '</div>';
    }



    echo '<div class="ej-grid">';
    echo '<div class="ej-card">';
    echo '<h2>Yeni tələbə</h2>';
    echo '<form method="post">';
    wp_nonce_field('ej_action_nonce');
    echo '<input type="hidden" name="ej_action" value="create_student"/>';
    echo '<p><label>Ad</label><br><input class="regular-text" name="first_name" required></p>';
    echo '<p><label>Soyad</label><br><input class="regular-text" name="last_name" required></p>';
    echo '<p><label>Ata adı</label><br><input class="regular-text" name="father_name"></p>';
    echo '<p><label>Əlavə qeyd</label><br><textarea class="regular-text" name="note" rows=3 placeholder="Əlavə məlumat"></textarea></p>';
    echo '<p><label>Ünvan</label><br><textarea class="regular-text" name="address" rows=2></textarea></p>';
    echo '<p><label>Telefon</label><br><input class="regular-text" name="phone" placeholder="0501234567"></p>';
    echo '<p><label>Kod (opsional)</label><br><input class="regular-text" name="student_code"></p>';
    echo '<p><label>WP istifadəçi ID (opsional)</label><br><input class="small-text" name="wp_user_id" type="number" min="1" placeholder="məs: 12"></p>';
    submit_button('Yarat', 'primary', 'submit', false);
    echo '</form>';
    echo '</div>';

    echo '<div class="ej-card">';
    echo '<h2>Qrupa tələbə əlavə et</h2>';
    if (!$groups) {
      echo '<p>Əvvəl qrup yaradın.</p>';
    } elseif (!$available_students) {
      echo '<p>Bu qrup üçün əlavə ediləcək yeni tələbə yoxdur.</p>';
    } else {
      echo '<form method="post">';
      wp_nonce_field('ej_action_nonce');
      echo '<input type="hidden" name="ej_action" value="assign_student_to_group"/>';
      echo '<p><label>Qrup</label><br><select name="group_id" required>';
      echo '<option value="">Seç</option>';
      foreach ($groups as $g) echo '<option value="'.intval($g->id).'" '.selected($selected_group_id, $g->id, false).'>'.esc_html($g->name).'</option>';
      echo '</select></p>';

      echo '<p><label>Tələbə</label><br><select name="student_id" required>';
      echo '<option value="">Seç</option>';
      foreach ($available_students as $s) echo '<option value="'.intval($s->id).'">'.esc_html($s->first_name.' '.$s->last_name.($s->student_code ? ' ('.$s->student_code.')' : '')).'</option>';
      echo '</select></p>';
      submit_button('Əlavə et', 'secondary', 'submit', false);
      echo '</form>';
    }
    echo '</div>';

    global $wpdb;
    $student_group_names = [];
    if ($students) {
      $gs_table = $wpdb->prefix.'ej_group_students';
      $g_table = $wpdb->prefix.'ej_groups';
      $rows = $wpdb->get_results("SELECT gs.student_id, GROUP_CONCAT(g.name ORDER BY g.name SEPARATOR ', ') AS group_names FROM $gs_table gs JOIN $g_table g ON g.id=gs.group_id GROUP BY gs.student_id");
      foreach ($rows as $row) $student_group_names[(int)$row->student_id] = $row->group_names;
    }

    echo '<div class="ej-card ej-full">';
    echo '<h2>Tələbələr siyahısı</h2>';
    if (!$students) {
      echo '<p>Hələ tələbə yoxdur.</p>';
    } else {
      echo '<form method="post" onsubmit="return confirm(\'Seçilmiş tələbələr silinsin?\')"><input type="hidden" name="ej_action" value="bulk_delete_students">'; wp_nonce_field('ej_action_nonce');
      echo '<table class="widefat striped"><thead><tr><th><input type="checkbox" class="ej-select-all" aria-label="Hamısını seç"></th><th>ID</th><th>Ad</th><th>Soyad</th><th>Ata adı</th><th>Əlavə qeyd</th><th>Ünvan</th><th>Telefon</th><th>Qruplar</th><th>Kod</th><th>WP User ID</th><th>Əməliyyat</th></tr></thead><tbody>';
      foreach ($students as $s) {
        echo '<tr>';
        echo '<td><input type="checkbox" name="student_ids[]" value="'.intval($s->id).'"></td>';
        echo '<td>'.intval($s->id).'</td>';
        echo '<td class="ej-student-name">'.esc_html($s->first_name).'</td>';
        echo '<td class="ej-student-surname">'.esc_html($s->last_name).'</td>';
        echo '<td class="ej-student-father">'.esc_html($s->father_name ?? '').'</td><td>'.esc_html($s->note ?? '').'</td><td>'.esc_html($s->address ?? '').'</td><td>'.esc_html($s->phone ?? '').'</td>';
        echo '<td>'.(!empty($student_group_names[(int)$s->id]) ? esc_html($student_group_names[(int)$s->id]) : '<span class="description">Qrup təyin edilməyib</span>').'</td>';
        echo '<td>'.esc_html($s->student_code).'</td>';
        echo '<td>'.esc_html($s->wp_user_id).'</td>';
        echo '<td>';
        echo '<a class="button button-small" href="'.esc_url(admin_url('admin.php?page=ej_students&edit_student_id='.intval($s->id))).'">Düzəliş et</a> ';
        echo '</td>';
        echo '</tr>';
      }
      echo '</tbody></table>'; submit_button('Seçilən tələbələri sil','delete','submit',false); echo '</form>';
    }
    echo '</div>';

    if ($selected_group_id) {
      $roster = $this->get_group_students($selected_group_id);
      echo '<div class="ej-card ej-full">';
      echo '<h2>Seçilmiş qrupun tələbələri</h2>';
      if (!$roster) {
        echo '<p>Bu qrupda tələbə yoxdur.</p>';
      } else {
        echo '<table class="widefat striped"><thead><tr><th>ID</th><th>Ad Soyad</th><th>Kod</th><th>WP User ID</th><th>Əməliyyat</th></tr></thead><tbody>';
        foreach ($roster as $r) {
          echo '<tr>';
          echo '<td>'.intval($r->id).'</td>';
          echo '<td>'.esc_html($r->first_name.' '.$r->last_name).'</td>';
          echo '<td>'.esc_html($r->student_code).'</td>';
          echo '<td>'.esc_html($r->wp_user_id).'</td>';
          echo '<td>
            <form method="post" onsubmit="return confirm(\'Qrupdan çıxarılsın?\');" style="display:inline-block;">';
          wp_nonce_field('ej_action_nonce');
          echo '<input type="hidden" name="ej_action" value="remove_student_from_group"/>
                <input type="hidden" name="group_id" value="'.intval($selected_group_id).'"/>
                <input type="hidden" name="student_id" value="'.intval($r->id).'"/>
                <button class="button">Çıxar</button></form>
          </td>';
          echo '</tr>';
        }
        echo '</tbody></table>';
      }
      echo '</div>';
    }

    echo '</div></div>';
  }

  public function page_subjects() {
    $this->ensure_access();
    $this->ensure_admin_only();
    $selected_group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
    if ($selected_group_id) $this->ensure_group_access($selected_group_id);
    $edit_subject_id = isset($_GET['edit_subject_id']) ? intval($_GET['edit_subject_id']) : 0;
    $edit_subject = null;
    if ($edit_subject_id) {
      global $wpdb;
      $edit_subject = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->prefix}ej_subjects WHERE id=%d", $edit_subject_id));
      if (!$edit_subject) $edit_subject_id = 0;
    }
    $subjects = $selected_group_id ? $this->get_subjects_for_group($selected_group_id) : $this->get_subjects();

    echo '<div class="wrap"><h1>Fənlər</h1>';
    $this->notice_box();

    echo '<div class="ej-grid">';
    echo '<div class="ej-card">';
    if ($edit_subject) {
      echo '<h2>Fənn düzəlişi</h2>';
      echo '<form method="post">';
      wp_nonce_field('ej_action_nonce');
      echo '<input type="hidden" name="ej_action" value="update_subject"/>';
      echo '<input type="hidden" name="subject_id" value="'.intval($edit_subject->id).'"/>';
      if ($selected_group_id) echo '<input type="hidden" name="group_id" value="'.intval($selected_group_id).'">';
      $return_url = admin_url('admin.php?page=ej_subjects'.($selected_group_id ? '&group_id='.intval($selected_group_id) : ''));
      echo '<input type="hidden" name="ej_return_url" value="'.esc_url($return_url).'"/>';
      echo '<p><label>Fənn adı</label><br><input class="regular-text" name="name" value="'.esc_attr($edit_subject->name).'" required></p>';
      submit_button('Yadda saxla', 'primary', 'submit', false);
      echo ' <a class="button" href="'.esc_url($return_url).'">Ləğv et</a>';
      echo '</form>';
    } else {
      echo '<h2>Yeni fənn</h2>';
      echo '<form method="post">';
      wp_nonce_field('ej_action_nonce');
      echo '<input type="hidden" name="ej_action" value="create_subject"/>';
      if ($selected_group_id) echo '<input type="hidden" name="group_id" value="'.intval($selected_group_id).'">';
      echo '<p><label>Fənn adı</label><br><input class="regular-text" name="name" required></p>';
      submit_button('Yarat', 'primary', 'submit', false);
      echo '</form>';
    }
    echo '</div>';

    echo '<div class="ej-card">';
    echo '<h2>Fənlər siyahısı</h2>';
    if (!$subjects) echo '<p>Hələ fənn yoxdur.</p>';
    else {
      echo '<form method="post" onsubmit="return confirm(\'Seçilmiş fənlər silinsin?\')"><input type="hidden" name="ej_action" value="bulk_delete_subjects">'; wp_nonce_field('ej_action_nonce');
      echo '<table class="widefat striped"><thead><tr><th><input type="checkbox" class="ej-select-all" aria-label="Hamısını seç"></th><th>ID</th><th>Ad</th><th>Əməliyyat</th></tr></thead><tbody>';
      foreach ($subjects as $s) {
        $edit_url = admin_url('admin.php?page=ej_subjects&edit_subject_id='.intval($s->id).($selected_group_id ? '&group_id='.intval($selected_group_id) : ''));
        echo '<tr><td><input type="checkbox" name="subject_ids[]" value="'.intval($s->id).'"></td><td>'.intval($s->id).'</td><td>'.esc_html($s->name).'</td><td>';
        echo '<a class="button button-small" href="'.esc_url($edit_url).'">Düzəliş</a></td></tr>';
      }
      echo '</tbody></table>'; submit_button('Seçilmiş fənləri sil','delete','submit',false); echo '</form>';
    }
    echo '</div>';
    echo '</div></div>';
  }

  private function filter_bar($selected_group_id, $selected_subject_id, $selected_date) {
    $groups = $this->get_groups();
    $subjects = $selected_group_id ? $this->get_subjects_for_group($selected_group_id) : $this->get_subjects();

    echo '<div class="ej-card ej-full">';
    echo '<h2>Filtr</h2>';
    echo '<form method="get">';
    echo '<input type="hidden" name="page" value="'.esc_attr($_GET['page']).'"/>';
    echo '<div class="ej-row">';
    echo '<div><label>Qrup</label><br><select name="group_id" required><option value="">Seç</option>';
    foreach ($groups as $g) echo '<option value="'.intval($g->id).'" '.selected($selected_group_id, $g->id, false).'>'.esc_html($g->name).'</option>';
    echo '</select></div>';

    echo '<div><label>Fənn</label><br><select name="subject_id" required><option value="">Seç</option>';
    if ($subjects) {
      foreach ($subjects as $s) echo '<option value="'.intval($s->id).'" '.selected($selected_subject_id, $s->id, false).'>'.esc_html($s->name).'</option>';
    }
    echo '</select>';
    if ($selected_group_id && !$subjects) echo '<p class="description" style="color:#b32d2e;margin:6px 0 0">Bu qrupa fənn təyin edilməyib. Qruplar → Fənlər bölməsindən seçin.</p>';
    echo '</div>';

    echo '<div><label>Tarix</label><br><input type="date" name="lesson_date" value="'.esc_attr($selected_date).'"></div>';
    echo '<div class="ej-row-btn"><br><button class="button button-primary">Göstər</button></div>';
    echo '</div>';
    echo '</form>';
    echo '</div>';
  }

  public function page_attendance() {
    $this->ensure_access();

    $group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
    $this->ensure_group_access($group_id);
    $subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;
    $lesson_date = isset($_GET['lesson_date']) ? $this->date($_GET['lesson_date']) : current_time('Y-m-d');
    $lesson_hour = max(1, min(12, intval($_GET['lesson_hour'] ?? 1)));
    $attendance_locked = !$this->is_admin_user() && ($lesson_date < current_time('Y-m-d') || $this->teacher_attendance_time_locked($lesson_date, $lesson_hour));
    $slot_window = $this->attendance_window($lesson_hour);

    echo '<div class="wrap"><h1>Davamiyyət</h1>';
    if ($attendance_locked) { $lock_msg = ($lesson_date !== current_time('Y-m-d')) ? 'Müəllim davamiyyəti yalnız dərsin keçirildiyi gün yaza bilər; bu tarix üçün qeyd bağlıdır.' : ('Bu dərs saatının davamiyyət vaxtı bitib. Təyin edilmiş vaxt: '.($slot_window['start'] ?: 'təyin edilməyib').'–'.($slot_window['end'] ?: 'təyin edilməyib').'.'); echo '<div class="notice notice-warning"><p>'.esc_html($lock_msg).' Cədvəl yalnız oxumaq üçündür.</p></div>'; }
    elseif (!$this->is_admin_user() && $slot_window['configured']) echo '<div class="notice notice-info"><p>Davamiyyət üçün vaxt pəncərəsi: '.esc_html($slot_window['start'].'–'.$slot_window['end']).'.</p></div>';
    $this->notice_box();

    echo '<div class="ej-grid">';
    $this->filter_bar($group_id, $subject_id, $lesson_date);
    echo '<form method="get" style="margin:8px 0"><input type="hidden" name="page" value="ej_attendance"><input type="hidden" name="group_id" value="'.intval($group_id).'"><input type="hidden" name="subject_id" value="'.intval($subject_id).'"><input type="hidden" name="lesson_date" value="'.esc_attr($lesson_date).'"><label>Dərs saatı: <select name="lesson_hour">'; for ($h=1;$h<=12;$h++) echo '<option value="'.$h.'" '.selected($lesson_hour,$h,false).'>'.$h.'-ci saat</option>'; echo '</select></label> <button class="button">Saatı aç</button></form>';

    if ($group_id && $subject_id && $lesson_date) {
      $students = $this->get_group_students($group_id);
      if (!$students) {
        echo '<div class="ej-card ej-full"><p>Bu qrupda tələbə yoxdur.</p></div>';
      } else {
        $lesson_id = $this->get_lesson_id($group_id, $subject_id, $lesson_date, 0, $lesson_hour);
        $att_map = $lesson_id ? $this->get_attendance_map($lesson_id) : [];

        echo '<div class="ej-card ej-full">';
        echo '<h2>Qeyd et — '.$lesson_hour.'-ci saat</h2><p class="description"><strong>Seçilmiş dərs saatı: '.$lesson_hour.'-ci saat</strong> · '.esc_html($lesson_date).'</p>';
        echo '<form method="post">';
        wp_nonce_field('ej_action_nonce');
        echo '<input type="hidden" name="ej_action" value="save_attendance"/>';
        echo '<input type="hidden" name="group_id" value="'.intval($group_id).'"/>';
        echo '<input type="hidden" name="subject_id" value="'.intval($subject_id).'"/>';
        echo '<input type="hidden" name="lesson_date" value="'.esc_attr($lesson_date).'"/>';
        echo '<p><label>Dərs saatı: <select name="lesson_hour">'; for ($h=1;$h<=12;$h++) echo '<option value="'.$h.'" '.selected($lesson_hour,$h,false).'>'.$h.'-ci saat</option>'; echo '</select></label></p>';
        $lesson_topic = '';
        if ($lesson_id) { global $wpdb; $lesson_topic = (string)$wpdb->get_var($wpdb->prepare("SELECT title FROM {$wpdb->prefix}ej_lessons WHERE id=%d", $lesson_id)); }
        echo '<p><label><strong>Keçilən mövzu</strong><br><input type="text" name="lesson_topic" maxlength="200" class="regular-text" style="width:100%;max-width:650px" value="'.esc_attr($lesson_topic).'" placeholder="Bu dərs saatında keçiləcək mövzunu yazın" '.disabled($attendance_locked, true, false).'></label></p>';

        echo '<table class="widefat striped ej-attendance-grid"><thead><tr><th>Tələbə</th><th>Davamiyyət</th><th>Qayıb səbəbi</th><th>Tələbə üçün qeyd</th></tr></thead><tbody>';
        foreach ($students as $s) {
          $sid = intval($s->id);
          $checked = isset($att_map[$sid]) ? ($att_map[$sid] == 1) : true;
          echo '<tr>';
          echo '<td>'.esc_html($s->first_name.' '.$s->last_name).'</td>';
          $record = $att_map[$sid] ?? null;
          $note = ''; $reason = 'unexcused';
          if ($lesson_id) { global $wpdb; $record = $wpdb->get_row($wpdb->prepare("SELECT note, absence_reason FROM {$wpdb->prefix}ej_attendance WHERE lesson_id=%d AND student_id=%d", $lesson_id, $sid)); if ($record) { $note = $record->note; $reason = $record->absence_reason ?: 'unexcused'; } }
          echo '<td><label><input type="checkbox" name="present[]" value="'.$sid.'" '.checked($checked, true, false).' '.disabled($attendance_locked, true, false).'> iştirak edib</label></td>';
          echo '<td><select name="absence_reason['.$sid.']" '.disabled(($checked || $attendance_locked), true, false).'><option value="excused" '.selected($reason,'excused',false).'>Üzürlü</option><option value="unexcused" '.selected($reason,'unexcused',false).'>Üzürsüz</option></select></td>';
          echo '<td><textarea name="student_note['.$sid.']" rows="1" style="width:100%" placeholder="Qeyd..." '.disabled($attendance_locked, true, false).'>'.esc_textarea($note).'</textarea></td>';
          echo '</tr>';
        }
        echo '</tbody></table>';
        if (!$attendance_locked) echo '<script>(function(){function toggleReason(box){var row=box.closest("tr");if(!row)return;var reason=row.querySelector("select[name^=\\"absence_reason\\"]");if(reason){reason.disabled=box.checked; if(box.checked) reason.value="unexcused";}}document.querySelectorAll("input[name=\\"present[]\\"]").forEach(function(box){toggleReason(box);box.addEventListener("change",function(){toggleReason(box);});});})();</script>';
        if (!$attendance_locked) submit_button('Yadda saxla', 'primary');
        echo '</form></div>';

        // Daily overview: each lesson hour has separate present/excused/unexcused columns.
        global $wpdb;
        $lessons_table = $wpdb->prefix.'ej_lessons';
        $attendance_table = $wpdb->prefix.'ej_attendance';
        $daily_lessons = $wpdb->get_results($wpdb->prepare(
          "SELECT l.id,l.lesson_hour,a.student_id,a.present,a.absence_reason FROM $lessons_table l LEFT JOIN $attendance_table a ON a.lesson_id=l.id WHERE l.group_id=%d AND l.subject_id=%d AND l.lesson_date=%s AND l.is_exam=0 ORDER BY l.lesson_hour",
          $group_id, $subject_id, $lesson_date
        ));
        $daily_map = [];
        foreach ($daily_lessons as $r) if ($r->student_id) $daily_map[intval($r->student_id)][intval($r->lesson_hour)] = ['present'=>intval($r->present), 'reason'=>$r->absence_reason];
        echo '<div class="ej-card ej-full"><h2>Davamiyyət qeydlərini toplu sil</h2><form method="post" onsubmit="return confirm(\'Seçilmiş dərslərin davamiyyəti silinsin?\')">'; wp_nonce_field('ej_action_nonce'); echo '<input type="hidden" name="ej_action" value="bulk_delete_attendance">';
        $shown_lesson_ids=[]; foreach($daily_lessons as $lesson_row) { $lid=(int)$lesson_row->id; if(isset($shown_lesson_ids[$lid])) continue; $shown_lesson_ids[$lid]=true; echo '<label style="display:inline-block;margin:6px 12px 6px 0"><input type="checkbox" name="lesson_ids[]" value="'.$lid.'"> '.intval($lesson_row->lesson_hour).'-ci saat</label>'; }
        submit_button('Seçilmiş davamiyyəti sil','delete','submit',false); echo '</form></div>';
        echo '<div class="ej-card ej-full"><h2>Gündəlik davamiyyət cədvəli — '.esc_html($lesson_date).'</h2><div style="overflow-x:auto"><table class="widefat striped"><thead><tr><th rowspan="2">Tələbə</th>';
        for ($h=1;$h<=12;$h++) echo '<th colspan="3" style="text-align:center">'.$h.'-ci saat</th>';
        echo '</tr><tr>';
        for ($h=1;$h<=12;$h++) echo '<th>İştirak edib</th><th>Üzürlü</th><th>Üzürsüz</th>';
        echo '</tr></thead><tbody>';
        foreach ($students as $st) {
          $sid=intval($st->id); echo '<tr><th>'.esc_html($st->last_name.' '.$st->first_name).'</th>';
          for ($h=1;$h<=12;$h++) {
            $rec=$daily_map[$sid][$h] ?? null;
            echo '<td style="text-align:center">'.($rec && $rec['present'] ? '✓' : '—').'</td>';
            echo '<td style="text-align:center">'.($rec && !$rec['present'] && $rec['reason']==='excused' ? '✓' : '—').'</td>';
            echo '<td style="text-align:center">'.($rec && !$rec['present'] && $rec['reason']!=='excused' ? '✓' : '—').'</td>';
          }
          echo '</tr>';
        }
        echo '</tbody></table></div><p class="description">Saat üçün davamiyyət qeyd edilməyibsə, həmin xanalar “—” kimi görünür.</p></div>';
      }
    } else {
      echo '<div class="ej-card ej-full"><p>Qrup və fənn seç.</p></div>';
    }

    echo '</div></div>';
  }

  public function page_grades() {
    $this->ensure_access();

    $group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
    $this->ensure_group_access($group_id);
    $subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;
    $lesson_date = isset($_GET['lesson_date']) ? $this->date($_GET['lesson_date']) : current_time('Y-m-d');
    if ($group_id && !$this->owns_group($group_id)) wp_die('Bu qrupa giriş icazəniz yoxdur.', 'Giriş qadağandır', ['response' => 403]);
    if (!$this->is_admin_user() && $group_id && $subject_id && !$this->teacher_subject_allowed_for_group($this->teacher_user_id(), $group_id, $subject_id)) {
      wp_die('Bu fənn sizə təyin edilməyib və ya seçilmiş qrupa bağlı deyil.', 'Giriş qadağandır', ['response' => 403]);
    }

    echo '<div class="wrap"><h1>Qiymətlər (imtahan)</h1>';
    $this->notice_box();

    echo '<div class="ej-grid">';
    $this->filter_bar($group_id, $subject_id, $lesson_date);

    if ($group_id && $subject_id && $lesson_date) {
      $students = $this->get_group_students($group_id);
      if (!$students) {
        echo '<div class="ej-card ej-full"><p>Bu qrupda tələbə yoxdur.</p></div>';
      } else {
        $lesson_id = $this->get_lesson_id($group_id, $subject_id, $lesson_date, 1);
        $grade_map = $lesson_id ? $this->get_grades_map($lesson_id) : [];

        echo '<div class="ej-card ej-full">';
        echo '<h2>Qiymət yaz</h2>';
        echo '<form method="post">';
        wp_nonce_field('ej_action_nonce');
        echo '<input type="hidden" name="ej_action" value="save_grades"/>';
        echo '<input type="hidden" name="group_id" value="'.intval($group_id).'"/>';
        echo '<input type="hidden" name="subject_id" value="'.intval($subject_id).'"/>';
        echo '<input type="hidden" name="lesson_date" value="'.esc_attr($lesson_date).'"/>';

        echo '<table class="widefat striped"><thead><tr><th>Tələbə</th><th>Qiymət (0-100)</th><th>Qeyd</th></tr></thead><tbody>';
        foreach ($students as $s) {
          $sid = intval($s->id);
          $g = isset($grade_map[$sid]) ? $grade_map[$sid]['grade'] : '';
          $n = isset($grade_map[$sid]) ? $grade_map[$sid]['note'] : '';
          echo '<tr>';
          echo '<td>'.esc_html($s->first_name.' '.$s->last_name).'</td>';
          echo '<td><input class="small-text" type="number" step="0.01" min="0" max="100" name="grade['.$sid.']" value="'.esc_attr($g).'"></td>';
          echo '<td><input class="regular-text" name="note['.$sid.']" value="'.esc_attr($n).'"></td>';
          echo '</tr>';
        }
        echo '</tbody></table>';
        submit_button('Yadda saxla', 'primary');
        echo '</form></div>';
      }
    } else {
      echo '<div class="ej-card ej-full"><p>Qrup və fənn seç.</p></div>';
    }

    echo '</div></div>';
  }

  public function page_reports() {
    $this->ensure_access();
    $this->ensure_admin_only();
    global $wpdb;

    $group_id = isset($_GET['group_id']) ? intval($_GET['group_id']) : 0;
    if ($group_id) $this->ensure_group_access($group_id);

    $subject_id = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;

    // report_type: summary | daily
    $report_type = isset($_GET['report_type']) ? sanitize_text_field($_GET['report_type']) : 'summary';

    // Date range controls
    $range = isset($_GET['range']) ? sanitize_text_field($_GET['range']) : 'month';
    $today = date('Y-m-d');

    $end = (isset($_GET['end']) && $this->date($_GET['end'])) ? $_GET['end'] : $today;
    $start = (isset($_GET['start']) && $this->date($_GET['start'])) ? $_GET['start'] : '';

    // If start not provided, derive from range
    if (!$start) {
      $end_dt = new DateTime($end);
      $start_dt = clone $end_dt;
      if ($range === 'day') $start_dt = clone $end_dt;
      elseif ($range === 'week') $start_dt->modify('-6 days');
      elseif ($range === 'year') $start_dt->modify('-364 days');
      else $start_dt->modify('-29 days'); // month default
      $start = $start_dt->format('Y-m-d');
    }

    // Safety: if start > end, swap
    if ($start > $end) { $tmp = $start; $start = $end; $end = $tmp; }

    echo '<div class="wrap"><h1>Hesabatlar</h1>';
    $this->notice_box();

    $groups = $this->get_groups(); // müəllim üçün avtomatik filtr
    $subjects = $group_id ? $this->get_subjects_for_group($group_id) : $this->get_subjects();

    echo '<div class="ej-card">';
    echo '<form method="get">';
    echo '<input type="hidden" name="page" value="ej_reports"/>';
    echo '<div class="ej-row">';
    echo '<div><label>Qrup</label><br><select name="group_id"><option value="">Bütün qruplar</option>';
    foreach ($groups as $g) echo '<option value="'.intval($g->id).'" '.selected($group_id, $g->id, false).'>'.esc_html($g->name).'</option>';
    echo '</select></div>';

    echo '<div><label>Fənn (opsional)</label><br><select name="subject_id"><option value="">Hamısı</option>';
    if ($subjects) {
      foreach ($subjects as $s) echo '<option value="'.intval($s->id).'" '.selected($subject_id, $s->id, false).'>'.esc_html($s->name).'</option>';
    }
    echo '</select>';
    if ($group_id && !$subjects) echo '<p class="description" style="color:#b32d2e;margin:6px 0 0">Bu qrupa fənn təyin edilməyib. Qruplar → Fənlər bölməsindən seçin.</p>';
    echo '</div>';

    echo '<div><label>Hesabat növü</label><br><select name="report_type">
      <option value="summary" '.selected($report_type,'summary',false).'>Ümumi</option>
      <option value="daily" '.selected($report_type,'daily',false).'>Günlük</option>
    </select></div>';

    echo '<div><label>Hazır period</label><br><select name="range">
      <option value="day" '.selected($range,'day',false).'>Gün</option>
      <option value="week" '.selected($range,'week',false).'>Həftə</option>
      <option value="month" '.selected($range,'month',false).'>Ay</option>
      <option value="year" '.selected($range,'year',false).'>İl</option>
      <option value="custom" '.selected($range,'custom',false).'>Xüsusi</option>
    </select></div>';

    echo '<div><label>Başlanğıc</label><br><input type="date" name="start" value="'.esc_attr($start).'"></div>';
    echo '<div><label>Son</label><br><input type="date" name="end" value="'.esc_attr($end).'"></div>';

    echo '<div class="ej-row-btn"><br><button class="button button-primary">Çıxar</button></div>';
    echo '</div></form>';
    echo '<p class="description">Aralıq: <b>'.esc_html($start).' → '.esc_html($end).'</b></p>';
    $export_url = add_query_arg(['ej_export_attendance'=>1,'group_id'=>$group_id,'subject_id'=>$subject_id,'start'=>$start,'end'=>$end], admin_url('admin.php'));
    $export_url = wp_nonce_url($export_url, 'ej_export_attendance');
    echo '<p><a class="button button-primary" href="'.esc_url($export_url).'">Davamiyyət hesabatını Excel faylına (.xls) ixrac et</a></p>';
    // Tələbə üzrə iştirak və üzürlü/üzürsüz qayıb cəmləri.
    $student_sql = "SELECT g.name AS group_name, s.id AS student_id, s.last_name, s.first_name,
      SUM(a.present=1) AS present_count, SUM(a.present=0) AS absent_count,
      SUM(a.present=0 AND a.absence_reason='excused') AS excused_count,
      SUM(a.present=0 AND a.absence_reason='unexcused') AS unexcused_count
      FROM {$wpdb->prefix}ej_attendance a
      JOIN {$wpdb->prefix}ej_lessons l ON l.id=a.lesson_id
      JOIN {$wpdb->prefix}ej_groups g ON g.id=l.group_id
      JOIN {$wpdb->prefix}ej_students s ON s.id=a.student_id
      WHERE l.is_exam=0 AND l.lesson_date BETWEEN %s AND %s";
    $student_args = [$start, $end];
    if ($group_id) { $student_sql .= ' AND l.group_id=%d'; $student_args[]=$group_id; }
    if ($subject_id) { $student_sql .= ' AND l.subject_id=%d'; $student_args[]=$subject_id; }
    if (!$this->is_admin_user()) { $student_sql .= ' AND EXISTS (SELECT 1 FROM '.$wpdb->prefix.'ej_teacher_groups tg WHERE tg.group_id=g.id AND tg.teacher_user_id=%d)'; $student_args[]=$this->teacher_user_id(); }
    $student_sql .= ' GROUP BY g.id,s.id ORDER BY g.name,s.last_name,s.first_name';
    $student_rows = $wpdb->get_results($wpdb->prepare($student_sql, $student_args));
    echo '<h2>Tələbələr üzrə davamiyyət cəmi</h2><p class="description">Seçilmiş tarix aralığında hər dərs saatı ayrıca hesablanır.</p>';
    echo '<table class="widefat striped"><thead><tr><th>Qrup</th><th>Tələbə</th><th>İştirak etdiyi saat</th><th>Ümumi qayıb</th><th>Üzürlü qayıb</th><th>Üzürsüz qayıb</th></tr></thead><tbody>';
    if ($student_rows) { foreach ($student_rows as $sr) echo '<tr><td>'.esc_html($sr->group_name).'</td><td>'.esc_html($sr->first_name.' '.$sr->last_name).'</td><td>'.intval($sr->present_count).'</td><td>'.intval($sr->absent_count).'</td><td>'.intval($sr->excused_count).'</td><td>'.intval($sr->unexcused_count).'</td></tr>'; }
    else echo '<tr><td colspan="6">Seçilmiş aralıqda davamiyyət qeydi yoxdur.</td></tr>';
    echo '</tbody></table>';

    echo '</div>';

    $lessons = $wpdb->prefix.'ej_lessons';
    $attendance = $wpdb->prefix.'ej_attendance';
    $grades = $wpdb->prefix.'ej_grades';
    $subject_filter_sql = $subject_id ? $wpdb->prepare("AND l.subject_id=%d", $subject_id) : "";
    $exam_count_expr = $subject_id ? 'COUNT(*)' : 'COUNT(DISTINCT g.student_id)';

    // ===== Günlük hesabat (interval daxilində gün-gün) =====
    if ($report_type === 'daily') {
      // build list of days
      $days = [];
      $d1 = new DateTime($start);
      $d2 = new DateTime($end);
      while ($d1 <= $d2) { $days[] = $d1->format('Y-m-d'); $d1->modify('+1 day'); }

      echo '<h2>Günlük hesabat</h2>';

      // If no group selected -> totals across all accessible groups
      if (!$group_id) {
        if (!$groups) { echo '<p>Qrup yoxdur.</p></div>'; return; }

        echo '<table class="widefat striped"><thead><tr>
          <th>Tarix</th>
          <th>İştirak</th>
          <th>Qaib</th>
          <th>Davamiyyət %</th>
          <th>İmtahan orta</th>
          <th>İmtahan sayı</th>
        </tr></thead><tbody>';

        foreach ($days as $day) {
          $present = intval($wpdb->get_var(
            "SELECT SUM(t.p_day=1) FROM (
               SELECT a.student_id, MAX(a.present) AS p_day
               FROM $attendance a
               JOIN $lessons l ON l.id=a.lesson_id
               WHERE l.is_exam=0 AND l.lesson_date='{$day}' $subject_filter_sql
               GROUP BY a.student_id
             ) t"
          ));
          $absent = intval($wpdb->get_var(
            "SELECT SUM(t.p_day=0) FROM (
               SELECT a.student_id, MAX(a.present) AS p_day
               FROM $attendance a
               JOIN $lessons l ON l.id=a.lesson_id
               WHERE l.is_exam=0 AND l.lesson_date='{$day}' $subject_filter_sql
               GROUP BY a.student_id
             ) t"
          ));
          $den = $present + $absent;
          $pct = $den ? round(($present / $den) * 100, 1) : 0;

          $avg = $wpdb->get_var(
            "SELECT AVG(g.grade) FROM $grades g
             JOIN $lessons l ON l.id=g.lesson_id
             WHERE l.is_exam=1 AND l.lesson_date='{$day}' $subject_filter_sql
               AND g.grade IS NOT NULL"
          );
          $cnt = intval($wpdb->get_var(
            "SELECT $exam_count_expr FROM $grades g
             JOIN $lessons l ON l.id=g.lesson_id
             WHERE l.is_exam=1 AND l.lesson_date='{$day}' $subject_filter_sql
               AND g.grade IS NOT NULL"
          ));
          $avg_disp = ($avg !== null) ? round(floatval($avg), 2) : '-';

          echo '<tr><td>'.esc_html($day).'</td><td>'.$present.'</td><td>'.$absent.'</td><td>'.$pct.'%</td><td>'.$avg_disp.'</td><td>'.$cnt.'</td></tr>';
        }
        echo '</tbody></table>';
        echo '</div>';
        return;
      }

      // Group selected -> daily totals for that group
      echo '<table class="widefat striped"><thead><tr>
        <th>Tarix</th>
        <th>İştirak</th>
        <th>Qaib</th>
        <th>Davamiyyət %</th>
        <th>İmtahan orta</th>
        <th>İmtahan sayı</th>
      </tr></thead><tbody>';

      foreach ($days as $day) {
        $present = intval($wpdb->get_var($wpdb->prepare(
          "SELECT SUM(t.p_day=1) FROM (
             SELECT a.student_id, MAX(a.present) AS p_day
             FROM $attendance a
             JOIN $lessons l ON l.id=a.lesson_id
             WHERE l.group_id=%d AND l.is_exam=0 AND l.lesson_date=%s $subject_filter_sql
             GROUP BY a.student_id
           ) t",
          $group_id, $day
        )));
        $absent = intval($wpdb->get_var($wpdb->prepare(
          "SELECT SUM(t.p_day=0) FROM (
             SELECT a.student_id, MAX(a.present) AS p_day
             FROM $attendance a
             JOIN $lessons l ON l.id=a.lesson_id
             WHERE l.group_id=%d AND l.is_exam=0 AND l.lesson_date=%s $subject_filter_sql
             GROUP BY a.student_id
           ) t",
          $group_id, $day
        )));
        $den = $present + $absent;
        $pct = $den ? round(($present / $den) * 100, 1) : 0;

        $avg = $wpdb->get_var($wpdb->prepare(
          "SELECT AVG(g.grade) FROM $grades g
           JOIN $lessons l ON l.id=g.lesson_id
           WHERE l.group_id=%d AND l.is_exam=1 AND l.lesson_date=%s $subject_filter_sql AND g.grade IS NOT NULL",
          $group_id, $day
        ));
        $cnt = intval($wpdb->get_var($wpdb->prepare(
          "SELECT $exam_count_expr FROM $grades g
           JOIN $lessons l ON l.id=g.lesson_id
           WHERE l.group_id=%d AND l.is_exam=1 AND l.lesson_date=%s $subject_filter_sql AND g.grade IS NOT NULL",
          $group_id, $day
        )));
        $avg_disp = ($avg !== null) ? round(floatval($avg), 2) : '-';

        echo '<tr><td>'.esc_html($day).'</td><td>'.$present.'</td><td>'.$absent.'</td><td>'.$pct.'%</td><td>'.$avg_disp.'</td><td>'.$cnt.'</td></tr>';
      }
      echo '</tbody></table>';
      echo '</div>';
      return;
    }

    // ===== Ümumi hesabat (mövcud) =====

    // Bütün qruplar (ümumi)
    if (!$group_id) {
      if (!$groups) { echo '<p>Qrup yoxdur.</p></div>'; return; }

      echo '<h2>Bütün qrupların ümumi nəticələri</h2>';
      echo '<table class="widefat striped"><thead><tr>
        <th>Qrup</th>
        <th>İştirak</th>
        <th>Qaib</th>
        <th>Davamiyyət %</th>
        <th>İmtahan orta</th>
        <th>İmtahan sayı</th>
      </tr></thead><tbody>';

      $tot_present = 0; $tot_absent = 0;
      $tot_exam_sum = 0.0; $tot_exam_cnt = 0;

      foreach ($groups as $g) {
        $gid = intval($g->id);

        $present = intval($wpdb->get_var($wpdb->prepare(
          "SELECT COUNT(*) FROM (
             SELECT a.student_id, l.lesson_date, MAX(a.present) AS p_day
             FROM $attendance a
             JOIN $lessons l ON l.id=a.lesson_id
             WHERE l.group_id=%d AND l.is_exam=0 AND l.lesson_date BETWEEN %s AND %s $subject_filter_sql
             GROUP BY a.student_id, l.lesson_date
             HAVING MAX(a.present)=1
           ) t",
          $gid, $start, $end
        )));
        $absent = intval($wpdb->get_var($wpdb->prepare(
          "SELECT COUNT(*) FROM (
             SELECT a.student_id, l.lesson_date, MAX(a.present) AS p_day
             FROM $attendance a
             JOIN $lessons l ON l.id=a.lesson_id
             WHERE l.group_id=%d AND l.is_exam=0 AND l.lesson_date BETWEEN %s AND %s $subject_filter_sql
             GROUP BY a.student_id, l.lesson_date
             HAVING MAX(a.present)=0
           ) t",
          $gid, $start, $end
        )));
        $den = $present + $absent;
        $pct = $den ? round(($present / $den) * 100, 1) : 0;

        $avg = $wpdb->get_var($wpdb->prepare(
          "SELECT AVG(g.grade) FROM $grades g
           JOIN $lessons l ON l.id=g.lesson_id
           WHERE l.group_id=%d AND l.is_exam=1 AND l.lesson_date BETWEEN %s AND %s $subject_filter_sql
             AND g.grade IS NOT NULL",
          $gid, $start, $end
        ));
        $cnt = intval($wpdb->get_var($wpdb->prepare(
          "SELECT $exam_count_expr FROM $grades g
           JOIN $lessons l ON l.id=g.lesson_id
           WHERE l.group_id=%d AND l.is_exam=1 AND l.lesson_date BETWEEN %s AND %s $subject_filter_sql
             AND g.grade IS NOT NULL",
          $gid, $start, $end
        )));
        $avg_disp = ($avg !== null) ? round(floatval($avg), 2) : '-';

        if ($avg !== null && $cnt > 0) { $tot_exam_sum += floatval($avg) * $cnt; $tot_exam_cnt += $cnt; }
        $tot_present += $present;
        $tot_absent += $absent;

        echo '<tr>
          <td>'.esc_html($g->name).'</td>
          <td>'.$present.'</td>
          <td>'.$absent.'</td>
          <td>'.$pct.'%</td>
          <td>'.$avg_disp.'</td>
          <td>'.$cnt.'</td>
        </tr>';
      }

      $tot_den = $tot_present + $tot_absent;
      $tot_pct = $tot_den ? round(($tot_present / $tot_den) * 100, 1) : 0;
      $tot_exam_avg = $tot_exam_cnt ? round(($tot_exam_sum / $tot_exam_cnt), 2) : '-';

      echo '</tbody><tfoot><tr>
        <th>Cəmi</th>
        <th>'.$tot_present.'</th>
        <th>'.$tot_absent.'</th>
        <th>'.$tot_pct.'%</th>
        <th>'.$tot_exam_avg.'</th>
        <th>'.$tot_exam_cnt.'</th>
      </tr></tfoot></table>';

      echo '</div>';
      return;
    }

    // Seçilmiş qrup (tələbə üzrə)
    $students = $this->get_group_students($group_id);
    if (!$students) { echo '<p>Bu qrupda tələbə yoxdur.</p></div>'; return; }

    echo '<h2>Davamiyyət (tələbə üzrə)</h2>';
    echo '<table class="widefat striped"><thead><tr><th>Tələbə</th><th>İştirak</th><th>Qaib</th><th>Faiz</th></tr></thead><tbody>';

    foreach ($students as $s) {
      $present = intval($wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM (
           SELECT l.lesson_date, MAX(a.present) AS p_day
           FROM $attendance a
           JOIN $lessons l ON l.id=a.lesson_id
           WHERE l.group_id=%d AND l.is_exam=0 AND l.lesson_date BETWEEN %s AND %s $subject_filter_sql
             AND a.student_id=%d
           GROUP BY l.lesson_date
           HAVING MAX(a.present)=1
         ) t",
        $group_id, $start, $end, $s->id
      )));
      $absent = intval($wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM (
           SELECT l.lesson_date, MAX(a.present) AS p_day
           FROM $attendance a
           JOIN $lessons l ON l.id=a.lesson_id
           WHERE l.group_id=%d AND l.is_exam=0 AND l.lesson_date BETWEEN %s AND %s $subject_filter_sql
             AND a.student_id=%d
           GROUP BY l.lesson_date
           HAVING MAX(a.present)=0
         ) t",
        $group_id, $start, $end, $s->id
      )));
      $den = ($present + $absent);
      $pct = $den ? round(($present / $den) * 100, 1) : 0;

      echo '<tr><td>'.esc_html($s->first_name.' '.$s->last_name).'</td>
        <td>'.$present.'</td><td>'.$absent.'</td><td>'.$pct.'%</td></tr>';
    }
    echo '</tbody></table>';

    echo '<h2>İmtahan qiymətləri (orta)</h2>';
    echo '<table class="widefat striped"><thead><tr><th>Tələbə</th><th>Orta</th><th>Say</th></tr></thead><tbody>';
    foreach ($students as $s) {
      $avg = $wpdb->get_var($wpdb->prepare(
        "SELECT AVG(g.grade) FROM $grades g
         JOIN $lessons l ON l.id=g.lesson_id
         WHERE l.group_id=%d AND l.is_exam=1 AND l.lesson_date BETWEEN %s AND %s $subject_filter_sql
           AND g.student_id=%d AND g.grade IS NOT NULL",
        $group_id, $start, $end, $s->id
      ));
      $cnt = intval($wpdb->get_var($wpdb->prepare(
        "SELECT COUNT(*) FROM $grades g
         JOIN $lessons l ON l.id=g.lesson_id
         WHERE l.group_id=%d AND l.is_exam=1 AND l.lesson_date BETWEEN %s AND %s $subject_filter_sql
           AND g.student_id=%d AND g.grade IS NOT NULL",
        $group_id, $start, $end, $s->id
      )));
      $avg_disp = ($avg !== null) ? round(floatval($avg), 2) : '-';
      echo '<tr><td>'.esc_html($s->first_name.' '.$s->last_name).'</td><td>'.$avg_disp.'</td><td>'.$cnt.'</td></tr>';
    }
    echo '</tbody></table>';

    echo '</div>';
  }
  public function page_wp_user_lookup() {
    $this->ensure_access();

    $wp_user_id = isset($_POST['wp_user_id']) ? intval($_POST['wp_user_id']) : 0;
    $submitted = isset($_POST['ej_wp_lookup_submit']);
    if ($submitted && !wp_verify_nonce($_POST['_wpnonce'] ?? '', 'ej_wp_lookup')) {
      echo '<div class="wrap"><h1>WP User ID ilə axtar</h1><div class="notice notice-error"><p>Təhlükəsizlik xətası. Yenidən cəhd edin.</p></div></div>';
      return;
    }

    echo '<div class="wrap"><h1>WP User ID ilə axtar</h1>';
    echo '<div class="ej-card"><form method="post">';
    wp_nonce_field('ej_wp_lookup');
    echo '<label><b>WP User ID</b></label><br>';
    echo '<input type="number" min="1" class="regular-text" name="wp_user_id" value="'.($wp_user_id?esc_attr($wp_user_id):'').'" placeholder="məs: 12" required> ';
    echo '<button class="button button-primary" name="ej_wp_lookup_submit" value="1">Bax</button>';
    echo '</form></div>';

    if ($submitted && $wp_user_id) {
      global $wpdb;
      $st_table = $wpdb->prefix.'ej_students';
      $student = $wpdb->get_row($wpdb->prepare("SELECT * FROM $st_table WHERE wp_user_id=%d", $wp_user_id));
      if (!$student) {
        echo '<div class="ej-card"><p>Bu WP User ID ilə tələbə tapılmadı.</p></div>';
      } else {
        echo $this->render_student_panel($student);
      }
    }

    echo '</div>';
  }



  private function action_teacher_create() {
    $name = $this->s($_POST['teacher_name'] ?? '');
    $code = sanitize_user($_POST['teacher_code'] ?? '', true);
    $pass = (string)($_POST['teacher_password'] ?? '');
    if (!$name || !$code || strlen($pass) < 8 || username_exists($code)) $this->redirect_back(['ej_msg'=>'Ad və unikal giriş kodu daxil edin; parol ən azı 8 simvol olmalıdır.']);
    $uid = wp_insert_user(['user_login'=>$code,'user_pass'=>$pass,'display_name'=>$name,'nickname'=>$name,'role'=>'ej_teacher']);
    if (is_wp_error($uid)) $this->redirect_back(['ej_msg'=>'Müəllim yaradıla bilmədi: '.$uid->get_error_message()]);
    update_user_meta($uid,'ej_teacher_active','1');
    $this->redirect_back(['ej_ok'=>'Müəllim yaradıldı. Giriş kodu: '.$code]);
  }

  private function action_teacher_update() {
    $uid = absint($_POST['teacher_id'] ?? 0);
    $name = $this->s($_POST['teacher_name'] ?? '');
    $pass = (string)($_POST['teacher_password'] ?? '');
    if (!$uid || !get_user_by('id',$uid) || !in_array('ej_teacher',(array)get_userdata($uid)->roles,true)) $this->redirect_back(['ej_msg'=>'Müəllim tapılmadı.']);
    $data=['ID'=>$uid,'display_name'=>$name,'nickname'=>$name];
    if ($pass !== '') { if (strlen($pass)<8) $this->redirect_back(['ej_msg'=>'Parol ən azı 8 simvol olmalıdır.']); $data['user_pass']=$pass; }
    $r=wp_update_user($data);
    if (is_wp_error($r)) $this->redirect_back(['ej_msg'=>'Məlumat yenilənmədi.']);
    update_user_meta($uid,'ej_teacher_active',isset($_POST['active'])?'1':'0');
    $this->redirect_back(['ej_ok'=>'Müəllim məlumatları yeniləndi.']);
  }

  private function action_teacher_delete() {
    require_once ABSPATH.'wp-admin/includes/user.php';
    $uid=absint($_POST['teacher_id'] ?? 0);
    if ($uid && $uid!==get_current_user_id() && ($u=get_userdata($uid)) && in_array('ej_teacher',(array)$u->roles,true)) {
      global $wpdb;
      $wpdb->update($wpdb->prefix.'ej_groups',['teacher_user_id'=>null],['teacher_user_id'=>$uid]);
      $wpdb->delete($wpdb->prefix.'ej_teacher_groups',['teacher_user_id'=>$uid]);
      $wpdb->delete($wpdb->prefix.'ej_teacher_subjects',['teacher_user_id'=>$uid]);
      wp_delete_user($uid);
    }
    $this->redirect_back(['ej_ok'=>'Müəllim silindi; qruplar təyinatsız edildi.']);
  }

  private function action_teacher_groups() {
    global $wpdb;
    $uid=absint($_POST['teacher_id'] ?? 0);
    if (!$uid || !($u=get_userdata($uid)) || !in_array('ej_teacher',(array)$u->roles,true)) $this->redirect_back(['ej_msg'=>'Müəllim tapılmadı.']);
    $table = $wpdb->prefix.'ej_teacher_groups';
    $wpdb->delete($table, ['teacher_user_id'=>$uid], ['%d']);
    $ids=array_values(array_unique(array_filter(array_map('absint',(array)($_POST['group_ids'] ?? [])))));
    foreach($ids as $gid) {
      if ($wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}ej_groups WHERE id=%d", $gid))) {
        $wpdb->insert($table,['teacher_user_id'=>$uid,'group_id'=>$gid],['%d','%d']);
        // Legacy field is retained for compatibility only; the pivot table is authoritative.
        if (!$wpdb->get_var($wpdb->prepare("SELECT teacher_user_id FROM {$wpdb->prefix}ej_groups WHERE id=%d",$gid))) $wpdb->update($wpdb->prefix.'ej_groups',['teacher_user_id'=>$uid],['id'=>$gid]);
      }
    }
    $this->redirect_back(['ej_ok'=>'Müəllimin qrup təyinatları yadda saxlanıldı.']);
  }

  private function action_teacher_subjects() {
    global $wpdb;
    $uid = absint($_POST['teacher_id'] ?? 0);
    $user = $uid ? get_userdata($uid) : false;
    if (!$user || !in_array('ej_teacher', (array)$user->roles, true)) $this->redirect_back(['ej_msg' => 'Müəllim tapılmadı.']);
    $table = $wpdb->prefix.'ej_teacher_subjects';
    $wpdb->delete($table, ['teacher_user_id' => $uid], ['%d']);
    $ids = array_unique(array_filter(array_map('absint', (array)($_POST['subject_ids'] ?? []))));
    $subject_table = $wpdb->prefix.'ej_subjects';
    foreach ($ids as $sid) {
      if ($wpdb->get_var($wpdb->prepare("SELECT id FROM $subject_table WHERE id=%d", $sid))) {
        $wpdb->insert($table, ['teacher_user_id' => $uid, 'subject_id' => $sid], ['%d','%d']);
      }
    }
    $this->redirect_back(['ej_ok' => 'Müəllimə təyin edilmiş fənlər yeniləndi.']);
  }

  public function page_settings() {
    $this->ensure_access();
    $this->ensure_admin_only();
    echo '<div class="wrap"><h1>Ayarlar → Müəllimlər</h1>';
    $this->notice_box();
    if (!$this->is_admin_user()) { echo '<div class="notice notice-info"><p>Müəllim hesablarını yalnız administrator idarə edə bilər.</p></div></div>'; return; }
    $attendance_windows = get_option('ej_attendance_time_windows', []);
    echo '<div class="ej-card ej-full"><h2>Davamiyyət üçün vaxt cədvəli</h2><p>Hər dərs saatı üçün davamiyyət yazılmasına icazə verilən başlanğıc və bitmə vaxtını təyin edin. Vaxtı boş saxlanan saatlarda məhdudiyyət tətbiq edilmir. Müəllim vaxt bitdikdən sonra davamiyyət yaza bilməz; administratorun girişi məhdudlaşdırılmır.</p><form method="post">';
    wp_nonce_field('ej_action_nonce'); echo '<input type="hidden" name="ej_action" value="save_attendance_windows"><table class="widefat striped"><thead><tr><th>Dərs saatı</th><th>Başlama</th><th>Bitmə</th></tr></thead><tbody>';
    for ($h=1;$h<=12;$h++) { $w=$attendance_windows[$h] ?? []; $st=esc_attr($w['start'] ?? ''); $en=esc_attr($w['end'] ?? ''); echo '<tr><td>'.$h.'-ci saat</td><td><input type="time" name="attendance_start['.$h.']" value="'.$st.'"></td><td><input type="time" name="attendance_end['.$h.']" value="'.$en.'"></td></tr>'; }
    echo '</tbody></table><p>'; submit_button('Davamiyyət vaxtlarını yadda saxla','primary','submit',false); echo '</p></form></div>';
    $teachers=get_users(['role'=>'ej_teacher','orderby'=>'display_name','order'=>'ASC']);
    global $wpdb;
    $groups=$wpdb->get_results("SELECT id,name,teacher_user_id FROM {$wpdb->prefix}ej_groups ORDER BY name ASC");
    $subjects=$wpdb->get_results("SELECT id,name FROM {$wpdb->prefix}ej_subjects ORDER BY name ASC");
    echo '<div class="ej-grid"><div class="ej-card"><h2>Yeni müəllim</h2><form method="post">';
    wp_nonce_field('ej_action_nonce');
    echo '<input type="hidden" name="ej_action" value="teacher_create"><p><label>Ad, soyad</label><br><input class="regular-text" name="teacher_name" required></p><p><label>Giriş kodu</label><br><input name="teacher_code" required autocomplete="off"></p><p><label>Parol (ən azı 8 simvol)</label><br><input type="password" name="teacher_password" minlength="8" required autocomplete="new-password"></p>';
    submit_button('Müəllim əlavə et','primary','submit',false); echo '</form></div><div class="ej-card"><h2>İstifadə qaydası</h2><p>Müəllim WordPress giriş səhifəsinə öz kodu və parolu ilə daxil olur. Deaktiv hesab daxil ola bilməz. Administrator bütün qrupları görə və idarə edə bilər.</p></div></div>';
    if ($teachers) { echo '<div class="ej-card ej-full"><h2>Müəllimləri toplu sil</h2><form method="post" onsubmit="return confirm(\'Seçilmiş müəllimlər silinsin?\')">'; wp_nonce_field('ej_action_nonce'); echo '<input type="hidden" name="ej_action" value="bulk_delete_teachers">'; foreach($teachers as $teacher_row) echo '<label style="display:inline-block;margin:6px 12px 6px 0"><input type="checkbox" name="teacher_ids[]" value="'.intval($teacher_row->ID).'"> '.esc_html($teacher_row->display_name).'</label>'; submit_button('Seçilmiş müəllimləri sil','delete','submit',false); echo '</form></div>'; }
    foreach($teachers as $t) {
      $active=get_user_meta($t->ID,'ej_teacher_active',true)!=='0';
      $assigned=array_map('intval',$wpdb->get_col($wpdb->prepare("SELECT group_id FROM {$wpdb->prefix}ej_teacher_groups WHERE teacher_user_id=%d",$t->ID))); if (!$assigned) $assigned=array_map('intval',$wpdb->get_col($wpdb->prepare("SELECT id FROM {$wpdb->prefix}ej_groups WHERE teacher_user_id=%d",$t->ID)));
      echo '<div class="ej-card ej-full"><h2>'.esc_html($t->display_name).' <small>(kod: '.esc_html($t->user_login).')</small></h2><div class="ej-grid"><div><form method="post">';
      wp_nonce_field('ej_action_nonce'); echo '<input type="hidden" name="ej_action" value="teacher_update"><input type="hidden" name="teacher_id" value="'.intval($t->ID).'"><p><label>Ad, soyad</label><br><input class="regular-text" name="teacher_name" value="'.esc_attr($t->display_name).'" required></p><p><label>Yeni parol (dəyişməyəcəksə boş saxlayın)</label><br><input type="password" name="teacher_password" minlength="8" autocomplete="new-password"></p><p><label><input type="checkbox" name="active" value="1" '.checked($active,true,false).'> Aktiv</label></p>';
      submit_button('Məlumatları saxla','secondary','submit',false); echo '</form><form method="post" onsubmit="return confirm(\'Müəllim silinsin?\')">'; wp_nonce_field('ej_action_nonce'); echo '<input type="hidden" name="ej_action" value="teacher_delete"><input type="hidden" name="teacher_id" value="'.intval($t->ID).'">'; submit_button('Müəllimi sil','delete','submit',false); echo '</form></div><div><form method="post">'; wp_nonce_field('ej_action_nonce'); echo '<input type="hidden" name="ej_action" value="teacher_groups"><input type="hidden" name="teacher_id" value="'.intval($t->ID).'"><details class="ej-assignment-dropdown"><summary><strong>Təyin edilmiş qruplar (bir və ya bir neçə)</strong></summary><p class="description">Bir qrupu bir neçə müəllimə təyin etmək mümkündür.</p><p><button type="button" class="button ej-check-all">Hamısını seç</button> <button type="button" class="button ej-clear-all">Seçimi təmizlə</button></p><div class="ej-assignment-list" style="max-height:240px;overflow:auto;padding:10px;border:1px solid #dcdcde;border-radius:6px;">';
      foreach($groups as $g) echo '<p style="margin:5px 0"><label><input type="checkbox" name="group_ids[]" value="'.intval($g->id).'" '.checked(in_array((int)$g->id,$assigned,true),true,false).'> '.esc_html($g->name).'</label></p>';
      echo '</div></details>'; submit_button('Qrupları yadda saxla','primary','submit',false); echo '</form><hr><form method="post">';
      wp_nonce_field('ej_action_nonce');
      $assigned_subjects=array_map('intval',$wpdb->get_col($wpdb->prepare("SELECT subject_id FROM {$wpdb->prefix}ej_teacher_subjects WHERE teacher_user_id=%d",$t->ID)));
      echo '<input type="hidden" name="ej_action" value="teacher_subjects"><input type="hidden" name="teacher_id" value="'.intval($t->ID).'"><details class="ej-assignment-dropdown"><summary><strong>Təyin edilmiş fənlər (bir və ya bir neçə)</strong></summary><p class="description">Bir neçə fən seçmək mümkündür. Müəllim yalnız təyin edilmiş fənləri və ona bağlanmış qrupları üzrə işləyə bilər.</p><p><button type="button" class="button ej-check-all">Hamısını seç</button> <button type="button" class="button ej-clear-all">Seçimi təmizlə</button></p><div class="ej-assignment-list" style="max-height:240px;overflow:auto;padding:10px;border:1px solid #dcdcde;border-radius:6px;">';
      if (!$subjects) echo '<p>Əvvəlcə administrator fənn yaratmalıdır.</p>';
      foreach($subjects as $sub) echo '<p style="margin:5px 0"><label><input type="checkbox" name="subject_ids[]" value="'.intval($sub->id).'" '.checked(in_array((int)$sub->id,$assigned_subjects,true),true,false).'> '.esc_html($sub->name).'</label></p>';
      echo '</div></details>'; submit_button('Fənləri yadda saxla','primary','submit',false); echo '</form></div></div></div>';
    }
    echo '<script>(function(){document.querySelectorAll(".ej-assignment-list").forEach(function(list){var form=list.closest("form");if(!form)return;var all=form.querySelector(".ej-check-all"),clear=form.querySelector(".ej-clear-all");if(all)all.addEventListener("click",function(){list.querySelectorAll("input[type=checkbox]").forEach(function(c){c.checked=true;});});if(clear)clear.addEventListener("click",function(){list.querySelectorAll("input[type=checkbox]").forEach(function(c){c.checked=false;});});});})();</script>';
    echo '</div>';
  }

  // ===== Student panel (shortcode) =====
  // Usage: [ej_student_dashboard]
  private function render_student_panel($student) {
    global $wpdb;
    $sid = intval($student->id);
    $name = esc_html(trim($student->first_name.' '.$student->last_name));
    $lessons=$wpdb->prefix.'ej_lessons'; $att=$wpdb->prefix.'ej_attendance'; $gr=$wpdb->prefix.'ej_grades'; $groups=$wpdb->prefix.'ej_groups'; $subjects=$wpdb->prefix.'ej_subjects';
    $end=$this->date(sanitize_text_field(wp_unslash($_REQUEST['ej_end_date'] ?? ''))) ?: current_time('Y-m-d');
    $start=$this->date(sanitize_text_field(wp_unslash($_REQUEST['ej_start_date'] ?? ''))) ?: date('Y-m-d',strtotime('-29 days',strtotime($end)));
    if($start>$end){$tmp=$start;$start=$end;$end=$tmp;}
    $present=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $att a JOIN $lessons l ON l.id=a.lesson_id WHERE a.student_id=%d AND l.is_exam=0 AND l.lesson_date BETWEEN %s AND %s AND a.present=1",$sid,$start,$end));
    $absent=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $att a JOIN $lessons l ON l.id=a.lesson_id WHERE a.student_id=%d AND l.is_exam=0 AND l.lesson_date BETWEEN %s AND %s AND a.present=0",$sid,$start,$end));
    $total=$present+$absent; $pct=$total?round($present/$total*100,1):0;
    $rows=$wpdb->get_results($wpdb->prepare("SELECT l.lesson_date,l.lesson_hour,l.title lesson_topic,g.name group_name,s.name subject_name,a.present,a.absence_reason,a.note FROM $att a JOIN $lessons l ON l.id=a.lesson_id LEFT JOIN $groups g ON g.id=l.group_id LEFT JOIN $subjects s ON s.id=l.subject_id WHERE a.student_id=%d AND l.is_exam=0 AND l.lesson_date BETWEEN %s AND %s ORDER BY l.lesson_date DESC,l.lesson_hour",$sid,$start,$end));
    $grades=$wpdb->get_results($wpdb->prepare("SELECT l.lesson_date,g.name group_name,s.name subject_name,gr.grade,gr.note FROM $gr gr JOIN $lessons l ON l.id=gr.lesson_id LEFT JOIN $groups g ON g.id=l.group_id LEFT JOIN $subjects s ON s.id=l.subject_id WHERE gr.student_id=%d AND l.is_exam=1 AND l.lesson_date BETWEEN %s AND %s ORDER BY l.lesson_date DESC",$sid,$start,$end));
    ob_start(); ?>
    <div class="ej-student ej-student-modern" style="color:#172033"><style>.ej-student-modern .ej-hero{background:linear-gradient(120deg,#4f46e5,#0891b2);color:#fff;border-radius:18px;padding:24px;margin:16px 0;box-shadow:0 10px 26px #33415522}.ej-student-modern .ej-statrow{display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:12px;margin:14px 0}.ej-student-modern .ej-stat{border-radius:14px;padding:18px;background:linear-gradient(145deg,#fff,#eef6ff);border:1px solid #dbeafe;box-shadow:0 5px 18px #0f172a0c}.ej-student-modern .ej-stat b{font-size:25px;display:block;color:#4338ca}.ej-student-modern .ej-card{border-radius:15px;border:1px solid #e2e8f0;padding:18px;margin:14px 0;background:#fff}.ej-student-modern .ej-filter{display:flex;gap:12px;align-items:end;flex-wrap:wrap;background:#f0fdfa;padding:15px;border-radius:12px}.ej-student-modern table{width:100%;border-collapse:collapse}.ej-student-modern th{background:#eef2ff;color:#3730a3}.ej-student-modern th,.ej-student-modern td{padding:10px;border-bottom:1px solid #e5e7eb;text-align:left}.ej-student-modern .ej-badge{padding:4px 9px;border-radius:99px;background:#dcfce7;color:#166534;font-weight:600}.ej-student-modern .ej-badge.absent{background:#fee2e2;color:#991b1b}</style>
    <div class="ej-hero"><h2 style="color:white;margin-top:0">🎓 Tələbə kabineti</h2><div style="font-size:20px;font-weight:700"><?php echo $name; ?></div><div>Davamiyyət və qiymətlər — seçilmiş tarix aralığı</div></div>
    <div class="ej-card"><form method="get" class="ej-filter"><input type="hidden" name="ej_wp_user_id_dash" value="<?php echo (int)$student->wp_user_id; ?>"><label>Başlanğıc tarix<br><input type="date" name="ej_start_date" value="<?php echo esc_attr($start); ?>"></label><label>Son tarix<br><input type="date" name="ej_end_date" value="<?php echo esc_attr($end); ?>"></label><button class="button button-primary" type="submit">Tarix aralığını göstər</button></form></div>
    <div class="ej-statrow"><div class="ej-stat">İştirak saatları<b><?php echo $present; ?></b></div><div class="ej-stat">Qaib saatları<b><?php echo $absent; ?></b></div><div class="ej-stat">İştirak faizi<b><?php echo esc_html($pct); ?>%</b></div><div class="ej-stat">Qiymət qeydləri<b><?php echo count($grades); ?></b></div></div>
    <div class="ej-card"><h3>📅 Davamiyyət detalları</h3><p><?php echo esc_html($start.' — '.$end); ?></p><?php if(!$rows): ?><p>Bu tarix aralığında davamiyyət qeydi yoxdur.</p><?php else: ?><div style="overflow-x:auto"><table><thead><tr><th>Tarix</th><th>Dərs saatı</th><th>Fənn</th><th>Keçilən mövzu</th><th>Davamiyyət statusu</th><th>Qaib səbəbi</th></tr></thead><tbody><?php foreach($rows as $r): ?><tr><td><?php echo esc_html($r->lesson_date); ?></td><td><?php echo esc_html(intval($r->lesson_hour).'-ci saat'); ?></td><td><?php echo esc_html($r->subject_name ?: 'Fənn təyin edilməyib'); ?></td><td><?php echo esc_html($r->lesson_topic ?: '—'); ?></td><td><?php if($r->present): ?><span class="ej-badge">İştirak</span><?php else: ?><span class="ej-badge absent">Qaib</span><?php endif; ?></td><td><?php if($r->present): ?>—<?php else: ?><?php echo $r->absence_reason==='excused'?'Üzürlü':'Üzürsüz'; ?><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
    <div class="ej-card"><h3>🏅 Qiymətlər</h3><?php if(!$grades): ?><p>Bu tarix aralığında qiymət tapılmadı.</p><?php else: ?><div style="overflow-x:auto"><table><thead><tr><th>Tarix</th><th>Qrup</th><th>Fənn</th><th>Qiymət</th><th>Qeyd</th></tr></thead><tbody><?php foreach($grades as $r): ?><tr><td><?php echo esc_html($r->lesson_date); ?></td><td><?php echo esc_html($r->group_name); ?></td><td><?php echo esc_html($r->subject_name); ?></td><td><strong><?php echo esc_html($r->grade); ?></strong></td><td><?php echo esc_html($r->note); ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div></div>
    <?php return ob_get_clean();
  }

  public function shortcode_student_dashboard($atts = []) {
    // Müəllim hesabları tələbə qiymət/davamiyyət panellərindən və axtarışından istifadə edə bilməz.
    if (is_user_logged_in() && in_array('ej_teacher', (array)wp_get_current_user()->roles, true)) {
      return '<div class="ej-card"><p>Bu bölməyə müəllim hesabı ilə giriş icazəsi yoxdur.</p></div>';
    }
    wp_enqueue_style('ej_frontend_css', plugins_url('assets/frontend.css', __FILE__), [], self::VERSION);
    $atts = shortcode_atts(['wp_user_id' => 0], $atts, 'ej_student_dashboard');
    $forced_wp_user_id = intval($atts['wp_user_id']);

    $current_user_id = is_user_logged_in() ? get_current_user_id() : 0;
    $is_manager = current_user_can('manage_options') || current_user_can('ej_manage') || current_user_can('ej_teacher');
    $can_lookup = true; // WP ID axtarışı hamıya açıq

    $lookup_wp_user_id = 0;
    if ($forced_wp_user_id > 0) $lookup_wp_user_id = $forced_wp_user_id;

    if (isset($_GET['ej_wp_user_id_dash'])) $lookup_wp_user_id = intval($_GET['ej_wp_user_id_dash']);

    if (isset($_POST['ej_lookup_submit_dash'])) {
      // Bu forma yalnız WP User ID üzrə oxu əməliyyatı edir; server/page cache
      // səbəbindən köhnəlmiş nonce axtarışı bloklamasın. Heç bir məlumat dəyişdirilmir.
      $lookup_wp_user_id = absint(wp_unslash($_POST['ej_wp_user_id_dash'] ?? 0));
    }

    global $wpdb;
    $st_table = $wpdb->prefix.'ej_students';

    if ($can_lookup) {
      ob_start();
      echo '<div class="ej-card"><h3>WP User ID ilə axtar</h3><form method="post">';
      wp_nonce_field('ej_student_lookup_dash');
      echo '<input type="number" min="1" name="ej_wp_user_id_dash" class="regular-text" placeholder="məs: 12" value="'.esc_attr($lookup_wp_user_id).'"> ';
      echo '<button class="button button-primary" name="ej_lookup_submit_dash" value="1">Bax</button>';
      echo '</form></div>';

      if ($lookup_wp_user_id > 0) {
        $student = $wpdb->get_row($wpdb->prepare("SELECT * FROM $st_table WHERE wp_user_id=%d", $lookup_wp_user_id));
        if (!$student) {
          echo '<div class="ej-card"><p>Bu WP User ID ilə tələbə tapılmadı.</p></div>';
        } else {
          echo $this->render_student_panel($student);
        }
      } else {
        echo '<div class="ej-card"><p>Axtarış üçün WP User ID daxil edin.</p></div>';
      }
      return ob_get_clean();
    }

    if ($current_user_id <= 0) {
      // Login olmadan yalnız WP User ID ilə baxış
      ob_start();
      echo '<div class="ej-card"><h3>WP User ID ilə baxış</h3>';
      echo '<form method="get" class="ej-form-row" style="gap:10px;display:flex;flex-wrap:wrap;align-items:flex-end;">';
      echo '<label style="display:flex;flex-direction:column;gap:6px;"><span>WP User ID</span>';
      echo '<input type="number" name="wp_user_id" value="" min="1" style="min-width:160px;" required></label>';
      echo '<button class="button button-primary" type="submit">Axtar</button>';
      echo '</form>';
      echo '<p style="margin-top:10px;">Daxil olmadan baxmaq üçün yuxarıya <b>WP User ID</b> yazın.</p></div>';
      return ob_get_clean();
    }

    $student = $wpdb->get_row($wpdb->prepare("SELECT * FROM $st_table WHERE wp_user_id=%d", $current_user_id));
    if (!$student) {
      return '<div class="ej-card"><p>Bu istifadəçi üçün tələbə profili tapılmadı. Admin/müəllim “Tələbələr” bölməsində həmin tələbəyə <b>WP istifadəçi ID</b> əlavə etməlidir.</p></div>';
    }

    return $this->render_student_panel($student);
  }


public function shortcode_student_panel($atts = []) {
    wp_enqueue_style('ej_frontend_css', plugins_url('assets/frontend.css', __FILE__), [], self::VERSION);

    $atts = shortcode_atts(['title' => 'Tələbə Paneli'], $atts, 'ej_student_panel');
    $title = esc_html($atts['title']);

    $wp_user_id = isset($_POST['ej_wp_user_id']) ? intval($_POST['ej_wp_user_id']) : 0;
    $submitted = isset($_POST['ej_lookup_submit']);

    // Nonce check only when form submitted
    if ($submitted && !wp_verify_nonce($_POST['_wpnonce'] ?? '', 'ej_student_lookup')) {
      return '<div class="ej-card"><p>Form təhlükəsizlik xətası. Səhifəni yeniləyib yenidən cəhd edin.</p></div>';
    }

    ob_start();
    echo '<div class="ej-student">';
    echo '<div class="ej-card">';
    echo '<h2>'.$title.'</h2>';
    echo '<form method="post">';
    wp_nonce_field('ej_student_lookup');
    echo '<label><b>WP istifadəçi ID</b></label><br>';
    echo '<input type="number" min="1" name="ej_wp_user_id" value="'.($wp_user_id ? esc_attr($wp_user_id) : '').'" class="regular-text" placeholder="məs: 12" required>';
    echo '<br><br><button class="button button-primary" name="ej_lookup_submit" value="1">Bax</button>';
    echo '<p class="description">Qeyd: Müəllim “Jurnal → Tələbələr” bölməsində tələbənin WP user ID-sini düzgün bağlamalıdır.</p>';
    echo '</form>';
    echo '</div>';

    if ($submitted && $wp_user_id) {
      global $wpdb;
      $st_table = $wpdb->prefix.'ej_students';
      $student = $wpdb->get_row($wpdb->prepare("SELECT * FROM $st_table WHERE wp_user_id=%d", $wp_user_id));

      if (!$student) {
        echo '<div class="ej-card"><p>Bu ID ilə tələbə tapılmadı. WP user ID düzgün deyil və ya tələbəyə bağlanmayıb.</p></div>';
      } else {
        echo $this->render_student_panel($student);
      }
    }

    echo '</div>';
    return ob_get_clean();
  }

  private function action_save_group_subjects() {
    global $wpdb;

    // Ensure tables exist (upgrade safety)
    $this->create_tables();

    $group_id = $this->int($_POST['group_id'] ?? 0);
    if (!$group_id) $this->redirect_back(['ej_msg' => 'Qrup seçilməlidir.']);
    if (!$this->owns_group($group_id)) $this->redirect_back(['ej_msg' => 'Bu qrupa giriş icazəniz yoxdur.']);

    $selected = isset($_POST['subject_ids']) && is_array($_POST['subject_ids'])
      ? array_map('intval', $_POST['subject_ids'])
      : [];

    $table = $wpdb->prefix.'ej_group_subjects';

    // Reset and insert selected subjects for this group
    $wpdb->delete($table, ['group_id' => $group_id]);
    foreach ($selected as $sid) {
      if ($sid) $wpdb->insert($table, ['group_id' => $group_id, 'subject_id' => $sid]);
    }

    $this->redirect_back(['ej_ok' => 'Qrup fənləri yadda saxlanıldı.']);
  }

}

new EJ_ElektronJurnal();
