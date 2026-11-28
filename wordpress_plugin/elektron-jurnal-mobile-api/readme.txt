=== Elektron Jurnal Mobile API ===
Contributors: elvinmalikov
Tags: jurnal, attendance, mobile, api, rest, teachers, students
Requires at least: 6.0
Tested up to: 6.8
Stable tag: 1.0.0
License: GPLv2 or later

Elektron Jurnal məktəb və tədris idarəetmə sistemi üçün Android və iOS Mobil REST API Genişlənməsi.

== TƏSVİR ==
Bu modul mövcud "Elektron Jurnal" WordPress plugininin verilənlər bazası strukturu ilə birbaşa əlaqələndirilmişdir.
Tətbiqdə YALNIZ İKİ İSTİFADƏÇİ TƏRƏFİ DƏSTƏKLƏNİR:
1. Administrator
2. Müəllim

TƏLƏBƏ KABİNETİ VƏ GİRİŞİ YOXDUR (Tələbə məlumatları yalnız administrator və müəllim tərəfindən idarə olunur).

== REST API MARŞRUTLARI (Prefix: /wp-json/elektron-jurnal/v1) ==

1. Autentifikasiya:
- POST /auth/login (İstifadəçi adı / Müəllim kodu və parol)
- POST /auth/logout (Sessiyanı bağlayır)
- GET  /auth/me (Cari istifadəçi məlumatları)
- POST /auth/device-token (Push bildirişlər üçün FCM açarı)

2. Administrator:
- GET    /admin/dashboard (Göstəricilər və son fəaliyyət)
- GET    /admin/teachers (Müəllimlərin siyahısı)
- POST   /admin/teachers (Yeni müəllim: ad, unikal kod, min 8 simvol parol)
- PUT    /admin/teachers/{id} (Müəllimi redaktə et, aktiv/deaktiv et)
- DELETE /admin/teachers/{id} (Müəllimi sil)
- POST   /admin/teachers/{id}/groups (Qrup təyinatları)
- POST   /admin/teachers/{id}/subjects (Fənn təyinatları)
- GET    /admin/groups (Qruplar)
- POST   /admin/groups (Yeni qrup)
- PUT    /admin/groups/{id} (Qrupu yenilə)
- DELETE /admin/groups/{id} (Qrupu sil)
- GET    /admin/groups/{id}/students (Qrup tələbələri)
- POST   /admin/groups/{id}/students (Qrupa tələbə əlavə et)
- DELETE /admin/groups/{id}/students/{sid} (Qrupdan tələbə çıxar)
- GET    /admin/students (Tələbə siyahısı və axtarış)
- POST   /admin/students (Yeni tələbə)
- PUT    /admin/students/{id} (Tələbəni redaktə et)
- DELETE /admin/students/{id} (Tələbəni sil)
- GET    /admin/subjects (Fənlər)
- POST   /admin/subjects (Fənn yarat)
- PUT    /admin/subjects/{id} (Fənni yenilə)
- DELETE /admin/subjects/{id} (Fənni sil)
- GET    /admin/attendance (Davamiyyət və mövzu filtrləri)
- POST   /admin/attendance (Administrator davamiyyət və mövzu düzəlişi)
- GET    /admin/grades (Qiymətlər)
- POST   /admin/grades (Qiymətlərin saxlanılması)
- GET    /admin/lesson-topics (Bütün dərslərin mövzuları və axtarış)
- POST   /admin/lesson-topics (Mövzu redaktəsi)

3. Müəllim:
- GET  /teacher/dashboard (Müəllim göstəriciləri, bugünkü dərslər)
- GET  /teacher/groups (Yalnız müəllimə təyin edilmiş qruplar)
- GET  /teacher/subjects (Yalnız müəllimə təyin edilmiş fənlər)
- GET  /teacher/students (Müəllimin qruplarındakı tələbələr)
- GET  /teacher/attendance (Davamiyyət vəziyyəti)
- POST /teacher/attendance (Hər dərs saatı üçün davamiyyət və KEÇİLƏN MÖVZU)
- GET  /teacher/lesson-topics (Müəllimin keçdiyi mövzular)
- POST /teacher/lesson-topics (Keçilən mövzunun daxil edilməsi)
- GET  /teacher/grades (Qiymətləndirmə ekranı)
- POST /teacher/grades (Qiymətlərin daxil edilməsi)

== QURAŞDIRMA ==
1. `elektron-jurnal-mobile-api.zip` arxivini endirin.
2. WordPress İdarəetmə Paneli -> Pluginlər -> Yeni əlavə et -> Plugini yüklə (Upload Plugin).
3. Plugini aktivləşdirin.
4. Mobil tətbiqdə saytınızın ünvanını daxil edin (məs: https://saytiniz.az).
