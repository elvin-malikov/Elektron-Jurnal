package com.example.data.repository

import com.example.data.api.ApiClient
import com.example.data.model.*
import com.example.data.storage.SessionManager
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.withContext
import java.text.SimpleDateFormat
import java.util.*

class JournalRepository(
    private val sessionManager: SessionManager,
    private val apiClient: ApiClient
) {

    private val _currentUser = MutableStateFlow<User?>(sessionManager.getUser())
    val currentUser: StateFlow<User?> = _currentUser.asStateFlow()

    // In-memory demo/offline dataset matching exact WordPress DB structure
    private val demoTeachers = mutableListOf(
        Teacher(id = 2L, name = "Aygün Məmmədova", code = "aygun_m", email = "aygun@mekteb.edu.az", active = true, groupsCount = 2, subjectsCount = 2),
        Teacher(id = 3L, name = "Rəşad Əliyev", code = "reshad_e", email = "reshad@mekteb.edu.az", active = true, groupsCount = 1, subjectsCount = 1),
        Teacher(id = 4L, name = "Leyla Qasımova", code = "leyla_q", email = "leyla@mekteb.edu.az", active = false, groupsCount = 0, subjectsCount = 1)
    )

    private val demoSubjects = mutableListOf(
        Subject(id = 1L, name = "Riyaziyyat"),
        Subject(id = 2L, name = "Azərbaycan dili"),
        Subject(id = 3L, name = "İnformatika"),
        Subject(id = 4L, name = "Fizika"),
        Subject(id = 5L, name = "İngilis dili")
    )

    private val demoGroups = mutableListOf(
        Group(id = 1L, name = "10A", year = 2026, teacherUserId = 2L, teacherName = "Aygün Məmmədova", studentsCount = 4, subjects = listOf(Subject(1L, "Riyaziyyat"), Subject(3L, "İnformatika"))),
        Group(id = 2L, name = "10B", year = 2026, teacherUserId = 2L, teacherName = "Aygün Məmmədova", studentsCount = 3, subjects = listOf(Subject(1L, "Riyaziyyat"), Subject(4L, "Fizika"))),
        Group(id = 3L, name = "11A", year = 2026, teacherUserId = 3L, teacherName = "Rəşad Əliyev", studentsCount = 3, subjects = listOf(Subject(2L, "Azərbaycan dili")))
    )

    private val demoStudents = mutableListOf(
        Student(id = 1L, firstName = "Murad", lastName = "Həsənov", fatherName = "İlqar", phone = "+994501234567", address = "Bakı ş., Nizami r.", studentCode = "STD-1001", wpUserId = 101L, groupId = 1L, groupName = "10A"),
        Student(id = 2L, firstName = "Fidan", lastName = "Əliyeva", fatherName = "Vüqar", phone = "+994559876543", address = "Bakı ş., Yasamal r.", studentCode = "STD-1002", wpUserId = 102L, groupId = 1L, groupName = "10A"),
        Student(id = 3L, firstName = "Kənan", lastName = "Babayev", fatherName = "Samir", phone = "+994703214567", address = "Bakı ş., Nərimanov r.", studentCode = "STD-1003", wpUserId = 103L, groupId = 1L, groupName = "10A"),
        Student(id = 4L, firstName = "Nərgiz", lastName = "Quliyeva", fatherName = "Elçin", phone = "+994507778899", address = "Bakı ş., Xətai r.", studentCode = "STD-1004", wpUserId = 104L, groupId = 1L, groupName = "10A"),
        Student(id = 5L, firstName = "Tural", lastName = "Rzayev", fatherName = "Anar", phone = "+994553334455", address = "Sumqayıt ş.", studentCode = "STD-2001", wpUserId = 201L, groupId = 2L, groupName = "10B"),
        Student(id = 6L, firstName = "Aysel", lastName = "Məlikova", fatherName = "Zaur", phone = "+994776665544", address = "Bakı ş., Səbail r.", studentCode = "STD-2002", wpUserId = 202L, groupId = 2L, groupName = "10B"),
        Student(id = 7L, firstName = "Emin", lastName = "Cəfərov", fatherName = "Namiq", phone = "+994502221100", address = "Bakı ş., Binəqədi r.", studentCode = "STD-2003", wpUserId = 203L, groupId = 2L, groupName = "10B"),
        Student(id = 8L, firstName = "Zəhra", lastName = "Nəzərova", fatherName = "Kamran", phone = "+994558889900", address = "Bakı ş., Nəsimi r.", studentCode = "STD-3001", wpUserId = 301L, groupId = 3L, groupName = "11A"),
        Student(id = 9L, firstName = "Cavid", lastName = "Sadıqov", fatherName = "Rəşid", phone = "+994504443322", address = "Bakı ş., Xətai r.", studentCode = "STD-3002", wpUserId = null, groupId = 3L, groupName = "11A"),
        Student(id = 10L, firstName = "Aytən", lastName = "İsmayılova", fatherName = "Tofiq", phone = "+994709990011", address = "Bakı ş., Sabunçu r.", studentCode = "STD-3003", wpUserId = 303L, groupId = 3L, groupName = "11A")
    )

    // Key: "groupId_subjectId_date_hour" -> Map<studentId, AttendanceStudentItem> + topic
    private val demoAttendanceStore = mutableMapOf<String, Pair<String, MutableMap<Long, AttendanceStudentItem>>>()

    // Key: "groupId_subjectId_date" -> Map<studentId, GradeStudentItem>
    private val demoGradesStore = mutableMapOf<String, MutableMap<Long, GradeStudentItem>>()

    // Historical lesson topics
    private val demoLessonTopics = mutableListOf(
        LessonTopicItem(1L, "2026-10-28", 1, "Kvadrat tənliklər və Viyet teoremi", 0, "10A", "Riyaziyyat", "Aygün Məmmədova"),
        LessonTopicItem(2L, "2026-10-28", 2, "Həndəsi silsilə düsturları", 0, "10A", "Riyaziyyat", "Aygün Məmmədova"),
        LessonTopicItem(3L, "2026-10-27", 1, "Alqoritm anlayışı və blok-sxemlər", 0, "10A", "İnformatika", "Aygün Məmmədova"),
        LessonTopicItem(4L, "2026-10-27", 3, "Mürəkkəb cümlələrin sintaksisi", 0, "11A", "Azərbaycan dili", "Rəşad Əliyev")
    )

    init {
        // Seed today's attendance in demo store
        val today = SimpleDateFormat("yyyy-MM-dd", Locale.getDefault()).format(Date())
        val key1 = "1_1_${today}_1"
        val attMap1 = mutableMapOf<Long, AttendanceStudentItem>()
        attMap1[1L] = AttendanceStudentItem(1L, "Murad", "Həsənov", "İlqar", "STD-1001", 1, "unexcused", "", 101L)
        attMap1[2L] = AttendanceStudentItem(2L, "Fidan", "Əliyeva", "Vüqar", "STD-1002", 1, "unexcused", "", 102L)
        attMap1[3L] = AttendanceStudentItem(3L, "Kənan", "Babayev", "Samir", "STD-1003", 0, "excused", "Xəstəlik arayışı təqdim edildi", 103L)
        attMap1[4L] = AttendanceStudentItem(4L, "Nərgiz", "Quliyeva", "Elçin", "STD-1004", 1, "unexcused", "", 104L)
        demoAttendanceStore[key1] = Pair("Kvadrat tənliklər və diskriminant", attMap1)
    }

    // ===== AUTHENTICATION =====

    suspend fun login(username: String, password: String): Result<User> = withContext(Dispatchers.IO) {
        // Enforce student rejection rule
        if (username.lowercase().startsWith("student") || username.lowercase().startsWith("telebe")) {
            return@withContext Result.failure(Exception("Tələbə kabineti mobil tətbiqdə dəstəklənmir. Yalnız Administrator və Müəllim hesabları daxil ola bilər."))
        }

        if (sessionManager.isDemoMode) {
            // Local fast verification for demo preview mode
            val user = when {
                username.equals("admin", ignoreCase = true) -> {
                    User(id = 1L, username = "admin", displayName = "Sistem Administratoru", email = "admin@mekteb.edu.az", role = "administrator", isAdmin = true)
                }
                username.equals("aygun_m", ignoreCase = true) || username.equals("muellim", ignoreCase = true) -> {
                    User(id = 2L, username = "aygun_m", displayName = "Aygün Məmmədova", email = "aygun@mekteb.edu.az", role = "ej_teacher", isAdmin = false)
                }
                username.equals("reshad_e", ignoreCase = true) -> {
                    User(id = 3L, username = "reshad_e", displayName = "Rəşad Əliyev", email = "reshad@mekteb.edu.az", role = "ej_teacher", isAdmin = false)
                }
                username.equals("leyla_q", ignoreCase = true) -> {
                    return@withContext Result.failure(Exception("Müəllim hesabı deaktiv edilib. Administratorla əlaqə saxlayın."))
                }
                else -> {
                    // If credentials are admin / teacher like
                    if (username.contains("admin", ignoreCase = true)) {
                        User(id = 1L, username = username, displayName = "Administrator", role = "administrator", isAdmin = true)
                    } else {
                        User(id = 2L, username = username, displayName = username.replaceFirstChar { it.uppercase() }, role = "ej_teacher", isAdmin = false)
                    }
                }
            }

            val fakeToken = "ej_demo_token_" + UUID.randomUUID().toString()
            sessionManager.saveUser(user, fakeToken)
            _currentUser.value = user
            return@withContext Result.success(user)
        } else {
            // Real network call to configured WordPress server
            try {
                val api = apiClient.getService()
                val response = api.login(mapOf("username" to username, "password" to password))
                if (response.isSuccessful && response.body()?.success == true) {
                    val body = response.body()!!
                    val user = body.user ?: throw Exception("İstifadəçi məlumatları tapılmadı.")
                    sessionManager.saveUser(user, body.token)
                    _currentUser.value = user
                    Result.success(user)
                } else {
                    val rawErr = response.errorBody()?.string()
                    val err = com.example.data.api.WordPressErrorParser.parse(
                        code = response.code(),
                        errorBody = rawErr,
                        fallbackMessage = response.body()?.message ?: "Giriş uğursuz oldu."
                    )
                    Result.failure(Exception(err))
                }
            } catch (e: Exception) {
                val formatted = com.example.data.api.WordPressErrorParser.formatException(e)
                Result.failure(Exception("Server bağlantı xətası: $formatted"))
            }
        }
    }

    suspend fun logout(): Result<Unit> = withContext(Dispatchers.IO) {
        if (!sessionManager.isDemoMode) {
            try {
                apiClient.getService().logout()
            } catch (_: Exception) {}
        }
        sessionManager.clearSession()
        _currentUser.value = null
        Result.success(Unit)
    }

    suspend fun testServerConnection(): Result<String> {
        return apiClient.testServerConnection()
    }

    // ===== ADMIN SERVICES =====

    suspend fun getAdminDashboard(): Result<DashboardStats> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            val stats = DashboardStats(
                teachersCount = demoTeachers.size,
                activeTeachersCount = demoTeachers.count { it.active },
                groupsCount = demoGroups.size,
                studentsCount = demoStudents.size,
                subjectsCount = demoSubjects.size,
                lessonsToday = 2,
                attendanceToday = 8,
                recentActivities = demoLessonTopics.take(5).map {
                    RecentActivityItem(it.id, it.lessonDate, it.lessonHour, it.topic, it.groupName, it.subjectName)
                }
            )
            return@withContext Result.success(stats)
        }

        try {
            val res = apiClient.getService().getAdminDashboard()
            if (res.isSuccessful && res.body()?.data != null) {
                Result.success(res.body()!!.data!!)
            } else {
                Result.failure(Exception(res.message()))
            }
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun getTeachers(): Result<List<Teacher>> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            return@withContext Result.success(demoTeachers.toList())
        }
        try {
            val res = apiClient.getService().getTeachers()
            if (res.isSuccessful && res.body()?.data != null) {
                Result.success(res.body()!!.data!!)
            } else {
                Result.failure(Exception(res.message()))
            }
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun createTeacher(name: String, code: String, pass: String): Result<Unit> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            val newTeacher = Teacher(
                id = (demoTeachers.maxOfOrNull { it.id } ?: 0L) + 1L,
                name = name,
                code = code,
                active = true
            )
            demoTeachers.add(newTeacher)
            return@withContext Result.success(Unit)
        }
        try {
            val res = apiClient.getService().createTeacher(mapOf("name" to name, "code" to code, "password" to pass))
            if (res.isSuccessful && res.body()?.success == true) Result.success(Unit)
            else Result.failure(Exception(res.body()?.message ?: "Xəta baş verdi"))
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun updateTeacher(id: Long, name: String, pass: String, active: Boolean): Result<Unit> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            val index = demoTeachers.indexOfFirst { it.id == id }
            if (index != -1) {
                val t = demoTeachers[index]
                demoTeachers[index] = t.copy(name = name, active = active)
            }
            return@withContext Result.success(Unit)
        }
        try {
            val map = mutableMapOf<String, Any>("name" to name, "active" to active)
            if (pass.isNotBlank()) map["password"] = pass
            val res = apiClient.getService().updateTeacher(id, map)
            if (res.isSuccessful && res.body()?.success == true) Result.success(Unit)
            else Result.failure(Exception(res.body()?.message ?: "Xəta"))
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun deleteTeacher(id: Long): Result<Unit> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            demoTeachers.removeAll { it.id == id }
            demoGroups.forEachIndexed { i, g ->
                if (g.teacherUserId == id) {
                    demoGroups[i] = g.copy(teacherUserId = null, teacherName = "Təyin edilməyib")
                }
            }
            return@withContext Result.success(Unit)
        }
        try {
            val res = apiClient.getService().deleteTeacher(id)
            if (res.isSuccessful && res.body()?.success == true) Result.success(Unit)
            else Result.failure(Exception(res.body()?.message ?: "Xəta"))
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun assignTeacherGroups(teacherId: Long, groupIds: List<Long>): Result<Unit> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            val teacherName = demoTeachers.firstOrNull { it.id == teacherId }?.name ?: ""
            demoGroups.forEachIndexed { i, g ->
                if (groupIds.contains(g.id)) {
                    demoGroups[i] = g.copy(teacherUserId = teacherId, teacherName = teacherName)
                } else if (g.teacherUserId == teacherId) {
                    demoGroups[i] = g.copy(teacherUserId = null, teacherName = "Təyin edilməyib")
                }
            }
            return@withContext Result.success(Unit)
        }
        try {
            val res = apiClient.getService().assignTeacherGroups(teacherId, mapOf("group_ids" to groupIds))
            if (res.isSuccessful && res.body()?.success == true) Result.success(Unit)
            else Result.failure(Exception(res.body()?.message ?: "Xəta"))
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun assignTeacherSubjects(teacherId: Long, subjectIds: List<Long>): Result<Unit> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            val index = demoTeachers.indexOfFirst { it.id == teacherId }
            if (index != -1) {
                demoTeachers[index] = demoTeachers[index].copy(subjectsCount = subjectIds.size)
            }
            return@withContext Result.success(Unit)
        }
        try {
            val res = apiClient.getService().assignTeacherSubjects(teacherId, mapOf("subject_ids" to subjectIds))
            if (res.isSuccessful && res.body()?.success == true) Result.success(Unit)
            else Result.failure(Exception(res.body()?.message ?: "Xəta"))
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun getGroups(): Result<List<Group>> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            return@withContext Result.success(demoGroups.toList())
        }
        try {
            val res = apiClient.getService().getGroups()
            if (res.isSuccessful && res.body()?.data != null) {
                Result.success(res.body()!!.data!!)
            } else {
                Result.failure(Exception(res.message()))
            }
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun createGroup(name: String, year: Int, teacherId: Long?, subjectIds: List<Long>): Result<Unit> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            val tName = demoTeachers.firstOrNull { it.id == teacherId }?.name
            val subs = demoSubjects.filter { subjectIds.contains(it.id) }
            val newGroup = Group(
                id = (demoGroups.maxOfOrNull { it.id } ?: 0L) + 1L,
                name = name,
                year = year,
                teacherUserId = teacherId,
                teacherName = tName ?: "Təyin edilməyib",
                studentsCount = 0,
                subjects = subs
            )
            demoGroups.add(newGroup)
            return@withContext Result.success(Unit)
        }
        try {
            val map = mutableMapOf<String, Any>("name" to name, "year" to year, "subject_ids" to subjectIds)
            if (teacherId != null) map["teacher_user_id"] = teacherId
            val res = apiClient.getService().createGroup(map)
            if (res.isSuccessful && res.body()?.success == true) Result.success(Unit)
            else Result.failure(Exception(res.body()?.message ?: "Xəta"))
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun deleteGroup(id: Long): Result<Unit> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            demoGroups.removeAll { it.id == id }
            demoStudents.forEachIndexed { index, st ->
                if (st.groupId == id) {
                    demoStudents[index] = st.copy(groupId = null, groupName = null)
                }
            }
            return@withContext Result.success(Unit)
        }
        try {
            val res = apiClient.getService().deleteGroup(id)
            if (res.isSuccessful && res.body()?.success == true) Result.success(Unit)
            else Result.failure(Exception(res.body()?.message ?: "Xəta"))
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun getStudents(search: String? = null, groupId: Long? = null): Result<List<Student>> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            var list = demoStudents.asSequence()
            if (groupId != null && groupId > 0) {
                list = list.filter { it.groupId == groupId }
            }
            if (!search.isNullOrBlank()) {
                val q = search.trim().lowercase()
                list = list.filter {
                    it.firstName.lowercase().contains(q) ||
                    it.lastName.lowercase().contains(q) ||
                    (it.studentCode?.lowercase()?.contains(q) == true) ||
                    (it.phone?.contains(q) == true)
                }
            }
            return@withContext Result.success(list.toList())
        }
        try {
            val res = apiClient.getService().getStudents(search, groupId)
            if (res.isSuccessful && res.body()?.data != null) {
                Result.success(res.body()!!.data!!)
            } else {
                Result.failure(Exception(res.message()))
            }
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun createStudent(first: String, last: String, father: String, phone: String, code: String, note: String, groupId: Long?): Result<Unit> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            val gName = demoGroups.firstOrNull { it.id == groupId }?.name
            val newStudent = Student(
                id = (demoStudents.maxOfOrNull { it.id } ?: 0L) + 1L,
                firstName = first,
                lastName = last,
                fatherName = father.ifBlank { null },
                phone = phone.ifBlank { null },
                studentCode = code.ifBlank { null },
                note = note.ifBlank { null },
                groupId = groupId,
                groupName = gName
            )
            demoStudents.add(newStudent)
            // Update group student count
            if (groupId != null) {
                val gIdx = demoGroups.indexOfFirst { it.id == groupId }
                if (gIdx != -1) {
                    demoGroups[gIdx] = demoGroups[gIdx].copy(studentsCount = demoGroups[gIdx].studentsCount + 1)
                }
            }
            return@withContext Result.success(Unit)
        }
        try {
            val map = mutableMapOf<String, Any>("first_name" to first, "last_name" to last)
            if (father.isNotBlank()) map["father_name"] = father
            if (phone.isNotBlank()) map["phone"] = phone
            if (code.isNotBlank()) map["student_code"] = code
            if (note.isNotBlank()) map["note"] = note
            if (groupId != null) map["group_id"] = groupId

            val res = apiClient.getService().createStudent(map)
            if (res.isSuccessful && res.body()?.success == true) Result.success(Unit)
            else Result.failure(Exception(res.body()?.message ?: "Xəta"))
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun deleteStudent(id: Long): Result<Unit> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            val st = demoStudents.firstOrNull { it.id == id }
            if (st?.groupId != null) {
                val gIdx = demoGroups.indexOfFirst { it.id == st.groupId }
                if (gIdx != -1) {
                    demoGroups[gIdx] = demoGroups[gIdx].copy(studentsCount = maxOf(0, demoGroups[gIdx].studentsCount - 1))
                }
            }
            demoStudents.removeAll { it.id == id }
            return@withContext Result.success(Unit)
        }
        try {
            val res = apiClient.getService().deleteStudent(id)
            if (res.isSuccessful && res.body()?.success == true) Result.success(Unit)
            else Result.failure(Exception(res.body()?.message ?: "Xəta"))
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun getSubjects(): Result<List<Subject>> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            return@withContext Result.success(demoSubjects.toList())
        }
        try {
            val res = apiClient.getService().getSubjects()
            if (res.isSuccessful && res.body()?.data != null) {
                Result.success(res.body()!!.data!!)
            } else {
                Result.failure(Exception(res.message()))
            }
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun createSubject(name: String): Result<Unit> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            val newSub = Subject(
                id = (demoSubjects.maxOfOrNull { it.id } ?: 0L) + 1L,
                name = name
            )
            demoSubjects.add(newSub)
            return@withContext Result.success(Unit)
        }
        try {
            val res = apiClient.getService().createSubject(mapOf("name" to name))
            if (res.isSuccessful && res.body()?.success == true) Result.success(Unit)
            else Result.failure(Exception(res.body()?.message ?: "Xəta"))
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun deleteSubject(id: Long): Result<Unit> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            demoSubjects.removeAll { it.id == id }
            return@withContext Result.success(Unit)
        }
        try {
            val res = apiClient.getService().deleteSubject(id)
            if (res.isSuccessful && res.body()?.success == true) Result.success(Unit)
            else Result.failure(Exception(res.body()?.message ?: "Xəta"))
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    // ===== ATTENDANCE & LESSON TOPICS =====

    suspend fun getAttendance(groupId: Long, subjectId: Long, date: String, hour: Int, isAdmin: Boolean): Result<AttendanceResponseData> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            val key = "${groupId}_${subjectId}_${date}_$hour"
            val stored = demoAttendanceStore[key]
            val topic = stored?.first ?: ""
            val storedMap = stored?.second ?: emptyMap()

            val studentsInGroup = demoStudents.filter { it.groupId == groupId }
            val records = studentsInGroup.map { st ->
                val existing = storedMap[st.id]
                if (existing != null) {
                    existing.copy(wpUserId = st.wpUserId ?: existing.wpUserId)
                } else {
                    AttendanceStudentItem(
                        studentId = st.id,
                        firstName = st.firstName,
                        lastName = st.lastName,
                        fatherName = st.fatherName,
                        studentCode = st.studentCode,
                        present = 1,
                        absenceReason = "unexcused",
                        note = "",
                        wpUserId = st.wpUserId
                    )
                }
            }

            val today = SimpleDateFormat("yyyy-MM-dd", Locale.getDefault()).format(Date())
            val isLocked = if (isAdmin) false else (date < today || stored != null)

            val data = AttendanceResponseData(
                success = true,
                lessonTopic = topic,
                isLocked = isLocked,
                groupId = groupId,
                subjectId = subjectId,
                lessonDate = date,
                lessonHour = hour,
                records = records
            )
            return@withContext Result.success(data)
        }

        try {
            val res = if (isAdmin) {
                apiClient.getService().getAdminAttendance(groupId, subjectId, date, hour)
            } else {
                apiClient.getService().getTeacherAttendance(groupId, subjectId, date, hour)
            }

            if (res.isSuccessful && res.body() != null) {
                Result.success(res.body()!!)
            } else {
                Result.failure(Exception(res.message()))
            }
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun saveAttendance(
        groupId: Long,
        subjectId: Long,
        date: String,
        hour: Int,
        topic: String,
        records: List<AttendanceStudentItem>,
        isAdmin: Boolean
    ): Result<Unit> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            val today = SimpleDateFormat("yyyy-MM-dd", Locale.getDefault()).format(Date())
            val key = "${groupId}_${subjectId}_${date}_$hour"

            // Check lock rule for teachers
            if (!isAdmin) {
                if (date < today) {
                    return@withContext Result.failure(Exception("Müəllim əvvəlki günlərin davamiyyətini dəyişə bilməz."))
                }
                if (demoAttendanceStore.containsKey(key)) {
                    return@withContext Result.failure(Exception("Bu dərsin davamiyyəti artıq qeyd edilib və kilidlənib. Düzəliş üçün administratora müraciət edin."))
                }
            }

            val attMap = mutableMapOf<Long, AttendanceStudentItem>()
            records.forEach { attMap[it.studentId] = it }
            demoAttendanceStore[key] = Pair(topic, attMap)

            // Also record into lesson topics
            val groupName = demoGroups.firstOrNull { it.id == groupId }?.name ?: ""
            val subjectName = demoSubjects.firstOrNull { it.id == subjectId }?.name ?: ""
            val teacherName = _currentUser.value?.displayName ?: "Müəllim"

            demoLessonTopics.add(
                0,
                LessonTopicItem(
                    id = (demoLessonTopics.maxOfOrNull { it.id } ?: 0L) + 1L,
                    lessonDate = date,
                    lessonHour = hour,
                    topic = topic,
                    isExam = 0,
                    groupName = groupName,
                    subjectName = subjectName,
                    teacherName = teacherName
                )
            )

            return@withContext Result.success(Unit)
        }

        try {
            val payload = AttendancePayload(
                groupId = groupId,
                subjectId = subjectId,
                lessonDate = date,
                lessonHour = hour,
                lessonTopic = topic,
                records = records.map {
                    AttendanceRecordItem(it.studentId, it.present, it.absenceReason, it.note)
                }
            )

            val res = if (isAdmin) {
                apiClient.getService().saveAdminAttendance(payload)
            } else {
                apiClient.getService().saveTeacherAttendance(payload)
            }

            if (res.isSuccessful && res.body()?.success == true) Result.success(Unit)
            else Result.failure(Exception(res.body()?.message ?: "Yadda saxlanılmadı"))
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun getLessonTopics(search: String? = null, date: String? = null, groupId: Long? = null, subjectId: Long? = null): Result<List<LessonTopicItem>> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            var list = demoLessonTopics.asSequence()
            if (!date.isNullOrBlank()) list = list.filter { it.lessonDate == date }
            if (!search.isNullOrBlank()) {
                val q = search.trim().lowercase()
                list = list.filter { it.topic?.lowercase()?.contains(q) == true }
            }
            return@withContext Result.success(list.toList())
        }
        try {
            val res = apiClient.getService().getAdminLessonTopics(date, groupId, subjectId, search)
            if (res.isSuccessful && res.body()?.data != null) {
                Result.success(res.body()!!.data!!)
            } else {
                Result.failure(Exception(res.message()))
            }
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    // ===== GRADES =====

    suspend fun getGrades(groupId: Long, subjectId: Long, date: String, isAdmin: Boolean): Result<GradeResponseData> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            val key = "${groupId}_${subjectId}_$date"
            val stored = demoGradesStore[key] ?: emptyMap()
            val studentsInGroup = demoStudents.filter { it.groupId == groupId }

            val records = studentsInGroup.map { st ->
                val existing = stored[st.id]
                if (existing != null) {
                    existing.copy(wpUserId = st.wpUserId ?: existing.wpUserId)
                } else {
                    GradeStudentItem(
                        studentId = st.id,
                        firstName = st.firstName,
                        lastName = st.lastName,
                        wpUserId = st.wpUserId,
                        grade = null,
                        note = ""
                    )
                }
            }

            val data = GradeResponseData(
                success = true,
                isLocked = !isAdmin && stored.isNotEmpty(),
                groupId = groupId,
                records = records
            )
            return@withContext Result.success(data)
        }

        try {
            val res = if (isAdmin) {
                apiClient.getService().getAdminGrades(groupId, subjectId, date)
            } else {
                apiClient.getService().getTeacherGrades(groupId, subjectId, date)
            }
            if (res.isSuccessful && res.body() != null) {
                Result.success(res.body()!!)
            } else {
                Result.failure(Exception(res.message()))
            }
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun saveGrades(
        groupId: Long,
        subjectId: Long,
        date: String,
        records: List<GradeStudentItem>,
        isAdmin: Boolean
    ): Result<Unit> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            val key = "${groupId}_${subjectId}_$date"
            if (!isAdmin && demoGradesStore.containsKey(key)) {
                return@withContext Result.failure(Exception("Bu dərsin qiymətləri artıq saxlanılıb və kilidlənib."))
            }

            val gMap = mutableMapOf<Long, GradeStudentItem>()
            records.forEach { gMap[it.studentId] = it }
            demoGradesStore[key] = gMap
            return@withContext Result.success(Unit)
        }

        try {
            val payload = GradePayload(
                groupId = groupId,
                subjectId = subjectId,
                lessonDate = date,
                records = records.map { GradeRecordItem(it.studentId, it.grade, it.note) }
            )
            val res = if (isAdmin) {
                apiClient.getService().saveAdminGrades(payload)
            } else {
                apiClient.getService().saveTeacherGrades(payload)
            }
            if (res.isSuccessful && res.body()?.success == true) Result.success(Unit)
            else Result.failure(Exception(res.body()?.message ?: "Xəta"))
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    // ===== TEACHER SPECIFIC =====

    suspend fun getTeacherDashboard(): Result<TeacherDashboardStats> = withContext(Dispatchers.IO) {
        val user = _currentUser.value ?: return@withContext Result.failure(Exception("İstifadəçi tapılmadı."))
        if (sessionManager.isDemoMode) {
            val myGroups = demoGroups.filter { it.teacherUserId == user.id }
            val stats = TeacherDashboardStats(
                teacherName = user.displayName,
                groupsCount = myGroups.size,
                subjectsCount = 2,
                studentsCount = demoStudents.count { st -> myGroups.any { it.id == st.groupId } },
                todayLessonsCount = 2,
                groups = myGroups.map { AssignedItem(it.id, it.name) },
                subjects = listOf(AssignedItem(1L, "Riyaziyyat"), AssignedItem(3L, "İnformatika")),
                todayLessons = demoLessonTopics.take(2).map {
                    RecentActivityItem(it.id, it.lessonDate, it.lessonHour, it.topic, it.groupName, it.subjectName)
                }
            )
            return@withContext Result.success(stats)
        }

        try {
            val res = apiClient.getService().getTeacherDashboard()
            if (res.isSuccessful && res.body()?.data != null) {
                Result.success(res.body()!!.data!!)
            } else {
                Result.failure(Exception(res.message()))
            }
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun getTeacherGroups(): Result<List<Group>> = withContext(Dispatchers.IO) {
        val user = _currentUser.value ?: return@withContext Result.failure(Exception("İstifadəçi daxil olmayıb."))
        if (sessionManager.isDemoMode) {
            val myGroups = demoGroups.filter { it.teacherUserId == user.id }
            return@withContext Result.success(myGroups)
        }
        try {
            val res = apiClient.getService().getTeacherGroups()
            if (res.isSuccessful && res.body()?.data != null) {
                Result.success(res.body()!!.data!!)
            } else {
                Result.failure(Exception(res.message()))
            }
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun getTeacherSubjects(): Result<List<Subject>> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            return@withContext Result.success(listOf(Subject(1L, "Riyaziyyat"), Subject(3L, "İnformatika")))
        }
        try {
            val res = apiClient.getService().getTeacherSubjects()
            if (res.isSuccessful && res.body()?.data != null) {
                Result.success(res.body()!!.data!!)
            } else {
                Result.failure(Exception(res.message()))
            }
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun getTeacherStudents(groupId: Long? = null): Result<List<Student>> = withContext(Dispatchers.IO) {
        val user = _currentUser.value
        if (sessionManager.isDemoMode) {
            val myGroupIds = demoGroups.filter { it.teacherUserId == user?.id }.map { it.id }.toSet()
            var list = demoStudents.filter { it.groupId != null && it.groupId in myGroupIds }
            if (groupId != null && groupId > 0) {
                list = list.filter { it.groupId == groupId }
            }
            return@withContext Result.success(list)
        }
        try {
            val res = apiClient.getService().getTeacherStudents(groupId)
            if (res.isSuccessful && res.body()?.data != null) {
                Result.success(res.body()!!.data!!)
            } else {
                Result.failure(Exception(res.message()))
            }
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun getTeacherLessonTopics(date: String? = null): Result<List<LessonTopicItem>> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            var list = demoLessonTopics.asSequence()
            if (!date.isNullOrBlank()) list = list.filter { it.lessonDate == date }
            return@withContext Result.success(list.toList())
        }
        try {
            val res = apiClient.getService().getTeacherLessonTopics(date)
            if (res.isSuccessful && res.body()?.data != null) {
                Result.success(res.body()!!.data!!)
            } else {
                Result.failure(Exception(res.message()))
            }
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun getNotifications(): Result<List<AppNotification>> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            val list = listOf(
                AppNotification(1L, "Elektron Jurnal Aktivdir", "Bütün qruplar, müəllimlər və dərslər sinxronlaşdırılır.", "info", "28.10.2026"),
                AppNotification(2L, "Davamiyyət xatırlatması", "Hər dərs saatı üzrə keçilən mövzunu və davamiyyəti vaxtında daxil edin.", "reminder", "28.10.2026")
            )
            return@withContext Result.success(list)
        }
        try {
            val res = apiClient.getService().getNotifications()
            if (res.isSuccessful && res.body()?.data != null) {
                Result.success(res.body()!!.data!!)
            } else {
                Result.failure(Exception(res.message()))
            }
        } catch (e: Exception) {
            Result.failure(e)
        }
    }

    suspend fun getTeacherReports(): Result<TeacherReportData> = withContext(Dispatchers.IO) {
        val user = _currentUser.value ?: return@withContext Result.failure(Exception("İstifadəçi daxil olmayıb."))
        if (sessionManager.isDemoMode) {
            val myGroups = demoGroups.filter { it.teacherUserId == user.id }
            val groupReports = myGroups.map { g ->
                val students = demoStudents.filter { it.groupId == g.id }
                val studentStats = students.map { st ->
                    StudentReportItem(
                        studentId = st.id,
                        fullName = st.fullName,
                        studentCode = st.studentCode ?: "STD-${st.id}",
                        wpUserId = st.wpUserId,
                        presentHours = 18,
                        absentExcused = if (st.id == 3L) 2 else 0,
                        absentUnexcused = if (st.id == 1L) 1 else 0,
                        totalAbsent = if (st.id == 3L) 2 else if (st.id == 1L) 1 else 0,
                        attendancePercentage = if (st.id == 3L) 90.0 else if (st.id == 1L) 94.7 else 100.0,
                        averageGrade = if (st.id == 1L) 92.5 else if (st.id == 2L) 88.0 else 85.0
                    )
                }
                GroupReportItem(
                    groupId = g.id,
                    groupName = g.name,
                    lessonsCount = 20,
                    presentCount = studentStats.sumOf { it.presentHours },
                    absentCount = studentStats.sumOf { it.totalAbsent },
                    excusedCount = studentStats.sumOf { it.absentExcused },
                    unexcusedCount = studentStats.sumOf { it.absentUnexcused },
                    attendancePercentage = 95.2,
                    students = studentStats
                )
            }

            val report = TeacherReportData(
                teacherName = user.displayName,
                totalGroups = myGroups.size,
                totalLessons = groupReports.sumOf { it.lessonsCount },
                totalPresent = groupReports.sumOf { it.presentCount },
                totalAbsent = groupReports.sumOf { it.absentCount },
                totalExcused = groupReports.sumOf { it.excusedCount },
                totalUnexcused = groupReports.sumOf { it.unexcusedCount },
                overallPercentage = 95.2,
                groups = groupReports
            )
            return@withContext Result.success(report)
        }

        try {
            val res = apiClient.getService().getTeacherReports()
            if (res.isSuccessful && res.body()?.data != null) {
                Result.success(res.body()!!.data!!)
            } else {
                Result.failure(Exception(res.message()))
            }
        } catch (e: Exception) {
            Result.failure(Exception(com.example.data.api.WordPressErrorParser.formatException(e)))
        }
    }

    suspend fun getAdminReports(
        groupId: Long? = null,
        startDate: String? = null,
        endDate: String? = null,
        subjectId: Long? = null
    ): Result<TeacherReportData> = withContext(Dispatchers.IO) {
        if (sessionManager.isDemoMode) {
            val allGroups = if (groupId != null) demoGroups.filter { it.id == groupId } else demoGroups
            val groupReports = allGroups.map { g ->
                val students = demoStudents.filter { it.groupId == g.id }
                val studentStats = students.map { st ->
                    val isKenan = st.id == 3L
                    val isMurad = st.id == 1L
                    val excused = if (isKenan) 2 else 0
                    val unexcused = if (isMurad) 1 else 0
                    val totalAb = excused + unexcused
                    val attPct = if (totalAb > 0) ((20.0 - totalAb) / 20.0 * 100.0) else 100.0
                    StudentReportItem(
                        studentId = st.id,
                        fullName = st.fullName,
                        studentCode = st.studentCode ?: "STD-${st.id}",
                        wpUserId = st.wpUserId,
                        presentHours = 20 - totalAb,
                        absentExcused = excused,
                        absentUnexcused = unexcused,
                        totalAbsent = totalAb,
                        attendancePercentage = attPct,
                        averageGrade = if (isMurad) 92.5 else if (st.id == 2L) 88.0 else 85.0
                    )
                }
                GroupReportItem(
                    groupId = g.id,
                    groupName = g.name,
                    lessonsCount = 20,
                    presentCount = studentStats.sumOf { it.presentHours },
                    absentCount = studentStats.sumOf { it.totalAbsent },
                    excusedCount = studentStats.sumOf { it.absentExcused },
                    unexcusedCount = studentStats.sumOf { it.absentUnexcused },
                    attendancePercentage = if (studentStats.isNotEmpty()) studentStats.map { it.attendancePercentage }.average() else 100.0,
                    students = studentStats
                )
            }

            val totalLessons = groupReports.sumOf { it.lessonsCount }
            val totalPresent = groupReports.sumOf { it.presentCount }
            val totalAbsent = groupReports.sumOf { it.absentCount }
            val totalExcused = groupReports.sumOf { it.excusedCount }
            val totalUnexcused = groupReports.sumOf { it.unexcusedCount }
            val overall = if (totalLessons > 0) (totalPresent.toDouble() / (totalPresent + totalAbsent).coerceAtLeast(1) * 100.0) else 100.0

            val report = TeacherReportData(
                teacherName = "Bütün Müəssisə (Admin İcmalı)",
                totalGroups = allGroups.size,
                totalLessons = totalLessons,
                totalPresent = totalPresent,
                totalAbsent = totalAbsent,
                totalExcused = totalExcused,
                totalUnexcused = totalUnexcused,
                overallPercentage = overall,
                groups = groupReports
            )
            return@withContext Result.success(report)
        }

        try {
            val res = apiClient.getService().getAdminReports(groupId, startDate, endDate, subjectId)
            if (res.isSuccessful && res.body()?.data != null) {
                Result.success(res.body()!!.data!!)
            } else {
                val fallbackRes = apiClient.getService().getTeacherReports(groupId, startDate, endDate)
                if (fallbackRes.isSuccessful && fallbackRes.body()?.data != null) {
                    Result.success(fallbackRes.body()!!.data!!)
                } else {
                    Result.failure(Exception(res.message()))
                }
            }
        } catch (e: Exception) {
            Result.failure(Exception(com.example.data.api.WordPressErrorParser.formatException(e)))
        }
    }
}
