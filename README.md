Elektron Jurnal v1.8.8 — bütün xüsusiyyətlərin ətraflı təsviri
Aşağıdakı təsvir son versiya olan v1.8.8 faylının içindəki kod və sənədlər əsasında hazırlanıb. Burada mövcud funksiyaları, istifadəçi rollarını, idarəetmə imkanlarını və məhdudiyyətləri ayrı-ayrılıqda göstərirəm.

1. Sistem və istifadəçi rolları
Elektron Jurnal WordPress üzərində işləyən tədris idarəetmə sistemidir. Əsas idarəetmə bölmələri WordPress-in sol menyusunda Jurnal başlığı altında yerləşir.

Sistemdə iki əsas idarəçi rolu nəzərdə tutulub:
- Administrator: Qrupları, tələbələri, fənləri, müəllimləri, davamiyyəti, qiymətləri, hesabatları və digər parametrləri idarə edir.
- Müəllim: Özünə təyin edilmiş qruplar və fənlər çərçivəsində davamiyyət və qiymətləndirmə əməliyyatlarını yerinə yetirir.
Müəllimin icazələri yalnız menyunun gizlədilməsi ilə məhdudlaşmır: kodda qrup və fənn üzrə giriş yoxlamaları da var.
2. Administrator paneli
Jurnal menyusundakı əsas bölmələr:
Bölmə	Təyinatı
İdarə paneli	Əsas səhifə və sürətli keçidlər
Davamiyyət	Tələbələrin dərsə davamiyyətinin qeydiyyatı
Qruplar	Qrupların yaradılması və idarə olunması
Tələbələr	Tələbə məlumatlarının idarə edilməsi
Fənlər	Fənlərin yaradılması və redaktəsi
Qiymətlər	İmtahan qiymətlərinin qeydiyyatı
Hesabatlar	Davamiyyət üzrə hesabatlar
Ayarlar	Müəllim və davamiyyət vaxtı parametrləri
Excel-dən idxal 	Tələbə məlumatlarının fayldan yüklənməsi

Müəllim menyusunda isə əsasən Davamiyyət və Qiymətlər bölmələri nəzərdə tutulub.
3. Qrupların idarə edilməsi
Administrator aşağıdakı əməliyyatları edə bilər:
- Yeni qrup yaratmaq.
- Qrupun adını dəyişmək.
- Qrupun il məlumatını daxil etmək.
- Mövcud qrupların siyahısına baxmaq.
- Qrupun tələbələrinə keçid etmək.
- Qrupa aid fənləri seçmək.
- Bir neçə qrupu checkbox vasitəsilə seçərək toplu silmək.
Qrup yaradılarkən ad məcburidir, il isə istəyə bağlıdır.

Qrup–fənn əlaqəsi: Administrator hər qrup üçün bir və ya bir neçə fənn seçə bilər. Beləliklə, davamiyyət və qiymətləndirmə zamanı həmin qrupun fənləri əsas götürülür.
4. Tələbələrin idarə edilməsi
Tələbə kartında aşağıdakı məlumat sahələri mövcuddur:
- Ad
- Soyad
- Ata adı
- Əlavə qeyd
- Ünvan
- Telefon
- Tələbə kodu
- WordPress User ID
Administrator tələbə yarada, məlumatlarını dəyişə və tələbəni silə bilər. Tələbəni qrupa əlavə etmək və qrupdan çıxarmaq funksiyaları da mövcuddur.

Tələbə siyahısı və qrup üzrə tələbə idarəetməsi ayrıca aparılır. Bir qrup üçün tələbə seçimi zamanı həmin qrupa daxil olmayan tələbələr də göstərilə bilir.

Toplu əməliyyat: Tələbələri checkbox ilə seçib toplu silmək mümkündür.
5. Fənlərin idarə edilməsi
Administrator:
- Yeni fənn yarada bilər.
- Fənnin adını dəyişə bilər.
- Fənni silə bilər.
- Fənni bir və ya bir neçə qrupa bağlaya bilər.
- Bir neçə fənni seçərək toplu silə bilər.
Fənn əvvəlcə ümumi siyahıda yaradılır, daha sonra müvafiq qruplara təyin olunur.
6. Müəllimlərin idarə edilməsi
Müəllim hesabları Jurnal → Ayarlar bölməsində idarə olunur.

Mövcud kodda müəllim üçün:
- Müəllim hesabı yaratmaq.
- Müəllimin adını və soyadını saxlamaq.
- Müəllimə giriş kodu və parol təyin etmək.
- Müəllim məlumatlarını redaktə etmək.
- Müəllimi silmək.
- Müəllimə bir və ya bir neçə qrup təyin etmək.
- Müəllimə bir və ya bir neçə fənn təyin etmək.
- Eyni qrupu bir neçə müəllimə təyin etmək
üçün mexanizmlər mövcuddur.

Müəllim–qrup və müəllim–fənn əlaqələri ayrıca cədvəllərdə saxlanılır. Bu, bir müəllimin bir neçə qrup və fənn üzrə işləməsinə, eyni qrupun isə bir neçə müəllimə bağlanmasına imkan verir.
Müəllimin giriş və icazələri
- Aktiv olmayan müəllimin sistemə girişinin bloklanması üçün yoxlama mövcuddur.
- Müəllim yalnız təyin edilmiş qruplara daxil ola bilər.
- Müəllim yalnız ona təyin edilmiş və seçilmiş qrupa bağlı olan fənn üzrə işləyə bilər.
- Müəllim qrup, tələbə və fənn idarəetmə bölmələrinə administrator kimi giriş əldə etmir.
- Müəllim davamiyyət və qiymətlər bölmələrindən istifadə edə bilər.
7. Davamiyyət sistemi
Davamiyyət bölməsi sistemin əsas funksiyalarından biridir.
Davamiyyət qeydiyyatı
Administrator və icazəsi olan müəllim:
1. Qrupu seçir.
2. Fənni seçir.
3. Tarixi seçir.
4. Dərs saatını seçir.
5. Tələbələrin iştirak vəziyyətini qeyd edir.
6. Qayıb varsa, səbəbini seçir.
7. Tələbə üçün əlavə qeyd yaza bilir.
8. Dərsdə keçilən mövzunu daxil edir.
9. Məlumatları yadda saxlayır.
Davamiyyət cədvəlində hər tələbə üçün aşağıdakılar göstərilir:
- Tələbənin adı və soyadı.
- İştirak edib-etməməsi.
- Qayıbın üzürlü və ya üzürsüz olması.
- Tələbə haqqında əlavə qeyd.
Dərs saatları
Sistem bir gün ərzində 1-dən 12-yə qədər dərs saatını dəstəkləyir. Hər dərs saatı ayrıca qeyd kimi saxlanılır.

Eyni qrup, fənn və tarix üçün müxtəlif dərs saatlarının davamiyyəti ayrıca idarə olunur.
Keçilən mövzu
Davamiyyət formasında “Keçilən mövzu” adlı sahə mövcuddur. Müəllim həmin dərs saatında keçilən mövzunu yaza bilər.

Mövzu məlumatı qrup, fənn, tarix və dərs saatı üzrə saxlanılır.
Müəllim üçün davamiyyət məhdudiyyətləri
- Müəllim əvvəlki günlərin davamiyyətini dəyişə bilməz.
- Müəllim davamiyyəti yalnız dərsin keçirildiyi gün qeyd edə bilər.
- Administrator hər zaman davamiyyətə düzəliş edə bilər.
- Müəllim davamiyyəti yadda saxladıqdan sonra həmin dərsin davamiyyət qeydləri kilidlənir.
- Kilidlənmiş davamiyyətə düzəliş etmək üçün administrator müdaxiləsi tələb olunur.
Bu məhdudiyyətlər yalnız form üzərində deyil, server tərəfində də yoxlanılır.
Saatlar üzrə vaxt məhdudiyyəti
Administrator Jurnal → Ayarlar bölməsində hər dərs saatı üçün:
- Başlama vaxtı.
- Bitmə vaxtı.
təyin edə bilər.

Məsələn, 1-ci dərs saatı üçün davamiyyət vaxtı 09:00–09:20 təyin edilərsə, müəllim həmin intervaldan kənarda davamiyyət yaza bilməz.

Vaxt sahələri boş saxlanarsa, həmin dərs saatı üçün vaxt məhdudiyyəti tətbiq edilmir. Administratorun davamiyyətə girişinə bu vaxt məhdudiyyəti şamil edilmir.
Gündəlik davamiyyət cədvəli
Sistem seçilmiş qrup, fənn və tarix üzrə gündəlik cədvəl yaradır.

Cədvəldə 12 dərs saatı üçün ayrıca sütunlar var:
- İştirak edib.
- Üzürlü.
- Üzürsüz.
Beləliklə, administrator hər tələbənin gün ərzində hansı saatlarda iştirak etdiyini və hansı saatlarda qayıb olduğunu görə bilir.
Davamiyyət qeydlərinin toplu silinməsi
Seçilmiş tarixdəki dərs saatlarının davamiyyət qeydlərini checkbox vasitəsilə seçib toplu silmək mümkündür.
8. Qiymətləndirmə sistemi
Qiymətlər bölməsi imtahan qiymətlərinin qeydiyyatı üçün nəzərdə tutulub.

Administrator və icazəsi olan müəllim:
- Qrup seçir.
- Fənn seçir.
- Tarix seçir.
- Tələbələrin siyahısını açır.
- Hər tələbə üçün qiymət daxil edir.
- Qiymətə əlavə qeyd yaza bilir.
- Məlumatları yadda saxlayır.
Qiymət sahəsi 0–100 aralığında, onluq kəsr dəstəyi ilə işləyir.
Qiymətlərin kilidlənməsi
Müəllim qiymətləri yadda saxladıqdan sonra həmin imtahan üzrə qiymət qeydləri kilidlənir. Müəllim onları yenidən dəyişə bilmir.

Administrator qiymətlərin idarə olunması və düzəlişi üçün nəzərdə tutulan səlahiyyətə malikdir.

Qeyd: Kodda qiymətlərin kilidlənməsi davamiyyət kilidi kimi ayrıca yoxlanılır. Müəllim üçün bu yoxlama eyni imtahan qeydləri üzrə artıq qiymət saxlanılıb-saxlanılmadığına əsaslanır.
9. Hesabatlar
Hesabatlar bölməsi administrator üçün nəzərdə tutulub.

Mövcud kodda hesabatın növü üçün iki seçim görünür:
- Ümumi hesabat (summary).
- Gündəlik hesabat (daily).
Hesabat filtrlərində:
- Qrup.
- Fənn.
- Başlanğıc tarix.
- Bitmə tarixi.
- Dövr seçimi.
istifadə olunur.

Dövr seçimləri gün, həftə və ay kimi müəyyənləşdirilir. Hesabatlar seçilmiş tarix aralığına uyğun hazırlanır.
10. Davamiyyətin Excel formatında ixracı
Administrator davamiyyət məlumatlarını Excel-in aça bildiyi .xls formatında ixrac edə bilər.

İxrac zamanı aşağıdakı məlumatlar cədvələ daxil edilir:
Sütun	Məzmun
Qrup	Tələbənin daxil olduğu qrup
Soyad	Tələbənin soyadı
Ad	Tələbənin adı
Fənn	Dərsin fənni
Tarix	Davamiyyətin tarixi
Saat	Dərsin saatı
Davamiyyəti qeyd edən müəllim	Qeydi aparan müəllimin adı
İştirak	İştirak edib və ya etməyib
Qayıb növü	Üzürlü və ya üzürsüz
Qeyd	Tələbə üçün yazılmış qeyd

İxrac zamanı qrup, fənn və tarix aralığı üzrə filtrlərdən istifadə edilir.
Müəllimin tam adının göstərilməsi — v1.8.8
Son versiyada müəllimin giriş kodu ilə tam adının qarışdırılması problemini aradan qaldırmaq üçün ayrıca ej_teacher_full_name məlumat sahəsi əlavə edilib.

Köhnə müəllim hesablarında bu sahənin düzgün doldurulması üçün müəllim məlumatlarını Ayarlar bölməsində yenidən yadda saxlamaq lazımdır.
11. Excel və CSV ilə məlumat idxalı
Excel-dən idxal bölməsi administratorun tələbə məlumatlarını toplu şəkildə sistemə daxil etməsi üçündür.

Dəstəklənən fayl formatları:
- .xlsx
- .csv
Faylın ölçüsü 8 MB-dan az olmalıdır.

*Ad və Soyad ayrı sütunlarda verilə bilər. Alternativ olaraq, bir Ad Soyad sütunundan da istifadə etmək mümkündür.
İdxal zamanı avtomatik əməliyyatlar
- Mövcud olmayan qrup avtomatik yaradılır.
- Mövcud olmayan fənn avtomatik yaradılır.
- Fənn göstərilmiş qrupa bağlanır.
- Müəllimin adı və ya giriş kodu sistemdə tapılarsa, müəllimə qrup və fənn təyinatı yaradılır.
- Tələbə WP User ID, tələbə kodu və ya ad-soyad əsasında mövcud qeydlərlə uyğunlaşdırıla bilər.
- Mövcud tələbənin boş sahələri Excel-də boş olduğu üçün silinmir.
- Excel-də yeni məlumat varsa, mövcud tələbə məlumatları yenilənə bilər.
- İdxal olunan tələbələr ayrıca işarələnir.
Əvvəlki yüklənənləri sil
“Əvvəlki yüklənənləri sil” düyməsi ilə Excel idxalı nəticəsində yaradılmış tələbələri və onlarla əlaqəli qrup, davamiyyət və qiymət qeydlərini silmək mümkündür.

12. Toplu silmə imkanları
Sistemdə checkbox əsasında bir neçə məlumatı eyni anda silmək funksiyaları var.
Məlumat	Toplu silmə
Qruplar	Var
Tələbələr	Var
Fənlər	Var
Müəllimlər	Var
Davamiyyət dərsləri	Var
Excel idxalı ilə gələn tələbələr	Ayrıca silmə düyməsi var

Bəzi silmə əməliyyatlarında əlaqəli məlumatlar da təmizlənir. Məsələn, qrup silindikdə həmin qrupa bağlı tələbə əlaqələri, dərslər, davamiyyət və qiymət qeydləri də silinir.
13. Tələbə paneli — v1.8.8-də  mövcuddur
Bu hissəni ayrıca vurğulayıram: v1.8.8 kodunda tələbə paneli funksiyaları hələ saxlanılıb.

Mövcud tələbə panelinin imkanları:
- WP User ID ilə tələbə axtarışı.
- Tələbənin davamiyyət məlumatlarına baxış.
- Tələbənin qiymətlərinə baxış.
- Tarix aralığı üzrə məlumatların göstərilməsi.
- Davamiyyət tarixinin və dərs saatının göstərilməsi.
- Fənn və keçilən mövzu məlumatlarının göstərilməsi.
- İştirak və ya qaib statusunun göstərilməsi.
- Qaibin üzürlü və ya üzürsüz olmasının göstərilməsi.
Bu funksiyalar [ej_student_dashboard] və [ej_student_panel] shortcode-ları ilə səhifələrə əlavə edilə bilir.

14. Təhlükəsizlik və giriş nəzarəti
Plugin kodunda aşağıdakı mexanizmlər mövcuddur:
- Administrator və müəllim üçün fərqli icazələr.
- Müəllimin yalnız təyin edilmiş qruplara giriş yoxlaması.
- Müəllimin yalnız təyin edilmiş fənlər üzrə işləməsi.
- Aktiv olmayan müəllimin girişinin bloklanması.
- Form əməliyyatlarında WordPress nonce yoxlamaları.
- Məlumatların emalında sanitizasiya.
- SQL sorğularında parametrli sorğulardan istifadə.
- Müəllimin əvvəlki günlərin davamiyyətini dəyişməsinin server tərəfində bloklanması.
- Davamiyyət və qiymət qeydlərinin müəllim tərəfindən təkrar dəyişdirilməsinin bloklanması.
15. Verilənlər bazasında saxlanılan məlumatlar
Plugin öz məlumatlarını WordPress verilənlər bazasında ayrıca cədvəllərdə saxlayır.
Cədvəl	Saxladığı məlumat
ej_groups	Qruplar
ej_students	Tələbələr
ej_group_students	Tələbə–qrup əlaqələri
ej_subjects	Fənlər
ej_group_subjects	Qrup–fənn əlaqələri
ej_teacher_groups	Müəllim–qrup əlaqələri
ej_teacher_subjects	Müəllim–fənn əlaqələri
ej_lessons	Dərslər, tarix, saat və mövzu
ej_attendance	Davamiyyət qeydləri
ej_grades	Qiymət qeydləri

Müəllim hesabları WordPress istifadəçi sistemi ilə əlaqələndirilir. Müəllimin tam adı və aktivlik vəziyyəti kimi əlavə məlumatlar WordPress user meta sahələrində saxlanılır.
16. Quraşdırma və texniki tələblər
Readme faylında göstərilən tələblər:
- WordPress 6.0 və daha yeni versiyalar.
- Test edilmiş WordPress versiyası: 6.8.
- Excel .xlsx faylının oxunması üçün serverdə ZipArchive və DOM XML dəstəyi.
- Alternativ olaraq .csv faylından istifadə.
Plugin aktivləşdirilərkən öz verilənlər bazası cədvəllərini yaradır və ya yeniləyir.

17. Ümumi nəticə
Elektron Jurnal v1.8.8-in əsas imkanları qrupların, tələbələrin, fənlərin və müəllimlərin idarə edilməsi; müəllimlərə qrup və fənn təyin edilməsi; dərs saatları üzrə davamiyyətin qeydiyyatı; keçilən mövzunun saxlanılması; imtahan qiymətlərinin daxil edilməsi; hesabatların hazırlanması; Excel/CSV idxalı və davamiyyətin Excel-ə ixracıdır.

Elektron Jurnal Android mobil tətbiqinin və onun WordPress Mobile API (elektron-jurnal-mobile-api v1.1.1) — Mobil Tətbiqin Detallı Xüsusiyyətləri
1. Ümumi Arxitektura və Platforma
•	Platforma: Android (Kotlin, Jetpack Compose, Material Design 3).
•	Arxitektura: MVVM (ViewModel + StateFlow), Retrofit / OkHttp REST API müştərisi, Moshi JSON serializasiyası.
•	Canlı Sinxronizasiya: Tətbiq birbaşa WordPress saytındakı Elektron Jurnal verilənlər bazasına (wp_ej_* cədvəlləri və WordPress istifadəçiləri) REST API vasitəsilə qoşulur. Saytda edilən dəyişikliklər tətbiqdə, tətbiqdə edilən qeydlər isə real vaxtda saytda əks olunur.
•	Sınaq (Demo) Rejimi yoxdur: Tətbiq yalnız canlı WordPress serveri ilə işləyir.
________________________________________
2. Giriş, Server Konfiqurasiyası və Təhlükəsizlik
•	WordPress Server Ünvanı: Giriş ekranında istənilən WordPress saytının ünvanı (https://saytiniz.az) daxil edilir və yadda saxlanılır; REST API yolu (/wp-json/elektron-jurnal/v1/) avtomatik qoşulur.
•	Server Əlaqəsini Yoxla (Connection Test): Daxil olmamışdan əvvəl serverin və Mobile API plugininin əlçatanlığını yoxlayan diaqnostika düyməsi mövcuddur.
•	Bearer Token Avtorizasiyası: Uğurlu giriş zamanı serverdə wp_ej_mobile_tokens cədvəlində müddətli sessiya açarı yaradılır və bütün sorğular Authorization: Bearer <token> başlığı ilə qorunur.
•	Sərt Rol Məhdudiyyəti:
o	Yalnız Administrator (administrator) və Müəllim (ej_teacher) hesabları daxil ola bilər.
o	Tələbə (ej_student) girişi tam qadağandır — həm tətbiq, həm də server tərəfindən rədd edilir.
o	Deaktiv edilmiş müəllimlər (ej_teacher_active = 0) sistemə daxil ola bilmir və aktiv sessiyaları bloklanır.
•	Çıxış (Logout): Sessiya tokenini həm cihazdan, həm də server bazasından silir.
________________________________________
3. Administrator Kabineti (6 Bölmə)
3.1. İdarə Paneli (Dashboard)
•	Ümumi sistem statistikası: müəllim sayı, qrup sayı, tələbə sayı, fənn sayı, keçilən dərslər və ümumi davamiyyət göstəriciləri.
•	Sistem bildirişlərinə baxış və yeniləmə.
3.2. Müəllimlərin İdarə Edilməsi
•	Siyahı və Axtarış: Bütün müəllimlərin adı, giriş kodu, aktivlik statusu, təyin edilmiş qrupları və fənləri ilə birlikdə göstərilməsi; ad və ya koda görə axtarış.
•	Yeni Müəllim Yaratma: Ad-soyad, unikal giriş kodu və ən azı 8 simvollu parol ilə yeni WordPress ej_teacher hesabı yaradılması.
•	Redaktə və Aktiv/Deaktiv Etmə: Müəllimin adını, parolunu dəyişmək və ya hesabını aktiv/deaktiv etmək.
•	Müəllimin Silinməsi: Müəllim hesabının və əlaqəli qrup/fənn təyinatlarının silinməsi.
•	İstənilən Sayda Qrup Təyin Etmə: Bir müəllimə istənilən sayda qrup qoşmaq və eyni qrupu bir neçə müəllimə təyin etmək mümkündür (ej_teacher_groups çoxdan-çoxa əlaqəsi dəstəklənir).
•	İstənilən Sayda Fənn Təyin Etmə: Bir müəllimə istənilən sayda fənn qoşmaq mümkündür (ej_teacher_subjects).
3.3. Qruplar, Tələbələr və Fənlər (3 Alt-Bölmə)
•	Qruplar:
o	Yeni qrup yaratmaq, mövcud qrupu redaktə etmək və silmək.
o	Hər qrupun tələbə siyahısına baxmaq, qrupa tələbə əlavə etmək və qrupdan çıxarmaq.
•	Tələbələr:
o	Bütün tələbələrin siyahısı, ad/kod/telefon üzrə axtarış.
o	Hər tələbə kartının altında qrup adı və WP User ID göstərilir (əgər WP User ID yoxdursa - göstərilir).
o	Yeni tələbə əlavə etmə, redaktə etmə (ad, soyad, ata adı, telefon, ünvan, kod, WP User ID, qeyd) və silmə.
•	Fənlər:
o	Bütün fənlərin siyahısı, yeni fənn əlavə etmə və fənni silmə.
3.4. Jurnal Bölməsi (3 Alt-Bölmə)
•	Davamiyyət (Limitsiz Admin Səlahiyyəti):
o	İstənilən qrup, fənn, tarix və dərs saatı (1–12) üzrə davamiyyətə baxa və düzəliş edə bilər.
o	Administrator üçün vaxt intervalı və ya gün məhdudiyyəti yoxdur — keçmiş tarixləri və artıq kilidlənmiş dərsləri istənilən vaxt redaktə edə bilər.
o	Hər tələbə üçün İştirak, Qaib — Üzürlü, Qaib — Üzürsüz seçimi, qeyd yazılması və Keçilən Mövzu daxil edilməsi.
•	Keçilən Mövzular:
o	Tarix, qrup, fənn və açar söz üzrə keçilmiş dərslərin mövzularını axtarmaq və izləmək (qrup, fənn, tarix, saat, müəllim və mövzu adı ilə).
•	Qiymətləndirmə:
o	Qrup, fənn və tarix seçərək tələbələrin imtahan/dərs qiymətlərini və qeydlərini daxil etmək və yeniləmək.
3.5. İnzibati Davamiyyət Hesabatları
•	Tarix Aralığı Filtrləri:
o	Hazır dövrlər: Bütün tarixlər, Bu gün, Son 7 gün, Bu ay.
o	Fərdi aralıq: Başlanğıc (YYYY-MM-DD) və Bitmə (YYYY-MM-DD) tarixlərini sərbəst seçərək istənilən dövrün hesabatını çıxarmaq.
•	Qrup Filtrləri: Bütün qruplar üzrə ümumi analiz və ya ayrı-ayrı qrup seçərək detallı baxış.
•	Ümumi KPI Kartları: Keçilən dərs saatlarının sayı, ümumi davamiyyət faizi (%), ümumi İştirak (+), Üzürlü (Ü) və Üzürsüz (Q) qayıb sayları.
•	Qruplar Üzrə Müqayisəli Analiz: Hər qrup üçün tələbə sayı, davamiyyət faizi proqres barı, dərs/iştirak/üzürlü/üzürsüz göstəriciləri və bir kliklə həmin qrupun təfərrüatına keçid.
•	Tələbələr Üzrə Detallı Cədvəl:
o	Tələbə adı və soyadına görə axtarış.
o	Status filtrləri: Bütün tələbələr, Çox qaib edənlər (<80%), Yalnız üzürsüz qaibi olanlar.
o	Hər tələbə üçün qrup adı, WP User ID, davamiyyət faizi (rəngli indikatorla), iştirak saatı, üzürlü saat, üzürsüz saat və orta bal.
3.6. Administrator Profili
•	İstifadəçi adı, rol, canlı WordPress server ünvanı, API versiyası və sistemdən çıxış düyməsi.
________________________________________
4. Müəllim Kabineti (5 Bölmə)
4.1. Əsas Səhifə (Dashboard)
•	Müəllimə təyin edilmiş qrupların, fənlərin, tələbələrin və son dərslərin xülasəsi.
•	Davamiyyət və Qiymətləndirmə bölmələrinə sürətli keçid düymələri.
4.2. Qruplarım
•	Müəllimə təyin olunmuş bütün qrupların siyahısı (bir qrup bir neçə müəllimə təyin edilibsə belə bütün təyin edilmiş müəllimlərdə görünür).
•	Seçilən qrupun daxilindəki tələbələr (WP User ID ilə birlikdə) və qoşulmuş fənlər göstərilir.
4.3. Davamiyyət və Dərsin Mövzusu
•	Qrup → Fənn → Tələbə İzolyasiyası:
o	Bir neçə qrupu olan müəllim hansı qrupu seçirsə, yalnız həmin qrupa qoşulmuş fənlər və yalnız həmin qrupun tələbələri göstərilir.
o	Qrupa fənn qoşulmayıbsa "Bu qrupa fənn qoşulmayıb", tələbə yoxdursa "Bu qrupda tələbə yoxdur" bildirişi çıxır.
•	Dərs Saatı Seçimi: Hər dərs saatı üçün ayrı davamiyyət və ayrı keçilən mövzu yazılır.
•	Keçilən Mövzu: Hər dərs saatı üçün mövzu sahəsinin doldurulması.
•	Tələbə Kartları:
o	Tələbənin Ad-Soyadı və altında WP User ID (Tələbələr Siyahısı ilə sinxron; yoxdursa -).
o	"Hamı iştirak edir" sürətli qeyd düyməsi.
o	Hər tələbə üçün İştirak / Qaib seçimi.
o	Qaib seçildikdə: Üzürlü / Üzürsüz seçimi, sərbəst səbəb qeydi sahəsi və sürətli hazır qeyd düymələri ("Səbəbsiz gəlmədi", "Valideyn xəbərdar edildi", "Dərsdən yayındı", "Zəngə cavab vermədi", "Xəstəlik arayışı var", "Ailə vəziyyəti ilə əlaqədar", "Rəsmi icazə alınıb").
4.4. Qiymətləndirmə və Dərs Tarixçəsi (2 Alt-Bölmə)
•	Qiymətləndirmə: Yalnız müəllimə təyin edilmiş qruplar və fənlər üzrə tələbələrə bal və qeyd daxil etmək; bir dəfə yadda saxlanıldıqdan sonra kilidlənir (düzəliş yalnız admin tərəfindən edilir).
•	Dərs Tarixçəsi: Müəllimin qrupları üzrə keçilmiş dərslərin, tarixlərin, saatların və mövzuların siyahısı.
4.5. Müəllim Profili
•	Müəllimin adı, rolu, giriş kodu, qoşulduğu canlı server məlumatı və çıxış düyməsi.
________________________________________
5. Davamiyyət Vaxt İntervalları, Kilidləmə və Excel Sinxronizasiyası
•	Yalnız Həmin Gün Qaydası: Müəllim yalnız cari server tarixinin (current_time('Y-m-d')) davamiyyətini yaza bilər; keçmiş və ya gələcək tarixlər server tərəfindən bloklanır (403).
•	WordPress Vaxt İntervalları (ej_attendance_time_windows):
o	Administratorun WordPress pluginində hər dərs saatı (1–12) üçün təyin etdiyi Başlama–Bitmə vaxt intervalları avtomatik olaraq mobil tətbiqdə də qüvvədədir.
o	Müəllim yalnız təyin olunmuş vaxt intervalı daxilində davamiyyət yaza bilər.
o	Vaxt başlamayıbsa və ya bitibsə həmin dərs saatı avtomatik bağlanır və server tərəfində də yadda saxlama bloklanır (heç bir davamiyyət qeyd olunmur).
o	Boş saxlanılan vaxt intervalları gün ərzində vaxt məhdudiyyəti olmadan işləyir.
o	Gecə yarısını keçən vaxt intervalları da dəstəklənir.
•	Tək Dəfəlik Qeyd Kilidi: Müəllim bir dərs saatının davamiyyətini yadda saxladıqdan sonra həmin saat kilidlənir; sonradan düzəlişi yalnız Administrator edə bilər.
•	Excel İxracı — "Davamiyyəti qeyd edən müəllim" Sütunu:
o	Mobil tətbiqdən davamiyyət (və qiymət) yadda saxlanılarkən Mobile API (v1.1.1) autentifikasiya olunmuş istifadəçini WordPress sessiyasına bağlayır və ej_attendance / ej_lessons cədvəllərindəki müəllim/qeyd edən sütunlarını avtomatik olaraq həmin müəllimin WordPress User ID-si və ya Ad-Soyadı ilə doldurur.
________________________________________
6. WordPress Mobile API Plugini (elektron-jurnal-mobile-api v1.1.1)
•	Avtomatik Cədvəl və Çox-Müəllimli Qrup Uyğunluğu: Həm ej_groups.teacher_user_id, həm ej_teacher_groups əlaqə cədvəli, həm də user meta üzərindən müəllim–qrup–fənn bağlarını tam dəstəkləyir.
•	LiteSpeed və Keş Qoruması: REST API cavablarına X-LiteSpeed-Cache-Control: no-cache və CORS başlıqları əlavə olunur ki, sorğular keşlənməsin.
•	Bildiriş Sistemi: Rol əsaslı bildirişlər (GET /notifications) və Administrator üçün toplu bildiriş göndərmə (POST /admin/broadcast-notification) endpoint-i mövcuddur.

Bu sistem və ideya tamamilə Elvin Məlikov-a məxsusdur.
