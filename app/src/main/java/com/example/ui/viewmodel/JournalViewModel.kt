package com.example.ui.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.example.data.model.*
import com.example.data.repository.JournalRepository
import com.example.data.storage.SessionManager
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import java.text.SimpleDateFormat
import java.util.*

sealed interface AppScreen {
    object Login : AppScreen
    object AdminHome : AppScreen
    object TeacherHome : AppScreen
}

data class UiMessage(val message: String, val isError: Boolean = false)

class JournalViewModel(
    private val repository: JournalRepository,
    private val sessionManager: SessionManager
) : ViewModel() {

    private val _currentScreen = MutableStateFlow<AppScreen>(
        if (sessionManager.isLoggedIn) {
            if (sessionManager.isAdmin) AppScreen.AdminHome else AppScreen.TeacherHome
        } else {
            AppScreen.Login
        }
    )
    val currentScreen: StateFlow<AppScreen> = _currentScreen.asStateFlow()

    // Config & Credentials
    val serverUrl = MutableStateFlow(sessionManager.serverUrl)
    val isDemoMode = MutableStateFlow(sessionManager.isDemoMode)
    val loginUsername = MutableStateFlow("")
    val loginPassword = MutableStateFlow("")
    val isLoggingIn = MutableStateFlow(false)

    // Current User
    val currentUser = repository.currentUser

    // Notification / Toast message
    private val _uiMessage = MutableStateFlow<UiMessage?>(null)
    val uiMessage: StateFlow<UiMessage?> = _uiMessage.asStateFlow()

    fun clearUiMessage() {
        _uiMessage.value = null
    }

    fun showMessage(msg: String, isError: Boolean = false) {
        _uiMessage.value = UiMessage(msg, isError)
    }

    // ===== ADMIN DATA STATE =====
    val adminDashboard = MutableStateFlow<DashboardStats?>(null)
    val teachersList = MutableStateFlow<List<Teacher>>(emptyList())
    val groupsList = MutableStateFlow<List<Group>>(emptyList())
    val studentsList = MutableStateFlow<List<Student>>(emptyList())
    val subjectsList = MutableStateFlow<List<Subject>>(emptyList())
    val lessonTopicsList = MutableStateFlow<List<LessonTopicItem>>(emptyList())
    val notificationsList = MutableStateFlow<List<AppNotification>>(emptyList())

    // Admin Attendance & Grades
    val adminAttendanceData = MutableStateFlow<AttendanceResponseData?>(null)
    val adminGradesData = MutableStateFlow<GradeResponseData?>(null)
    val adminReports = MutableStateFlow<TeacherReportData?>(null)

    // ===== TEACHER DATA STATE =====
    val teacherDashboard = MutableStateFlow<TeacherDashboardStats?>(null)
    val teacherGroups = MutableStateFlow<List<Group>>(emptyList())
    val teacherSubjects = MutableStateFlow<List<Subject>>(emptyList())
    val teacherStudents = MutableStateFlow<List<Student>>(emptyList())
    val teacherAttendanceData = MutableStateFlow<AttendanceResponseData?>(null)
    val teacherGradesData = MutableStateFlow<GradeResponseData?>(null)
    val teacherLessonTopics = MutableStateFlow<List<LessonTopicItem>>(emptyList())

    val isLoading = MutableStateFlow(false)

    init {
        if (sessionManager.isLoggedIn) {
            if (sessionManager.isAdmin) loadAdminData()
            else loadTeacherData()
        }
    }

    val isTestingConnection = MutableStateFlow(false)
    val connectionTestResult = MutableStateFlow<String?>(null)

    fun setServerUrl(url: String) {
        serverUrl.value = url
        sessionManager.serverUrl = url
        connectionTestResult.value = null
    }

    fun setDemoMode(enabled: Boolean) {
        isDemoMode.value = enabled
        sessionManager.isDemoMode = enabled
        connectionTestResult.value = null
    }

    fun testServerConnection() {
        viewModelScope.launch {
            isTestingConnection.value = true
            connectionTestResult.value = null
            val res = repository.testServerConnection()
            isTestingConnection.value = false
            res.fold(
                onSuccess = { msg ->
                    connectionTestResult.value = "UĞURLU: $msg"
                    showMessage(msg, false)
                },
                onFailure = { err ->
                    val errorMsg = err.message ?: "Serverə qoşulmaq alınmadı."
                    connectionTestResult.value = "XƏTA: $errorMsg"
                    showMessage(errorMsg, true)
                }
            )
        }
    }

    fun login(quickRole: String? = null) {
        val user = quickRole ?: loginUsername.value.trim()
        val pass = if (quickRole != null) "password123" else loginPassword.value

        if (user.isBlank()) {
            showMessage("Zəhmət olmasa istifadəçi adını və ya müəllim kodunu daxil edin.", true)
            return
        }

        viewModelScope.launch {
            isLoggingIn.value = true
            val result = repository.login(user, pass)
            isLoggingIn.value = false

            result.fold(
                onSuccess = { loggedUser ->
                    showMessage("Uğurla daxil oldunuz: ${loggedUser.displayName}")
                    if (loggedUser.isAdmin) {
                        _currentScreen.value = AppScreen.AdminHome
                        loadAdminData()
                    } else {
                        _currentScreen.value = AppScreen.TeacherHome
                        loadTeacherData()
                    }
                },
                onFailure = { err ->
                    showMessage(err.message ?: "Giriş uğursuz oldu.", true)
                }
            )
        }
    }

    fun logout() {
        viewModelScope.launch {
            repository.logout()
            _currentScreen.value = AppScreen.Login
            loginUsername.value = ""
            loginPassword.value = ""
            showMessage("Sessiya başa çatdı.")
        }
    }

    // ===== ADMIN ACTIONS =====

    fun loadAdminData() {
        viewModelScope.launch {
            isLoading.value = true
            repository.getAdminDashboard().onSuccess { adminDashboard.value = it }
            repository.getTeachers().onSuccess { teachersList.value = it }
            repository.getGroups().onSuccess { groupsList.value = it }
            repository.getStudents().onSuccess { studentsList.value = it }
            repository.getSubjects().onSuccess { subjectsList.value = it }
            repository.getLessonTopics().onSuccess { lessonTopicsList.value = it }
            repository.getNotifications().onSuccess { notificationsList.value = it }
            repository.getAdminReports().onSuccess { adminReports.value = it }
            isLoading.value = false
        }
    }

    fun createTeacher(name: String, code: String, pass: String) {
        viewModelScope.launch {
            val res = repository.createTeacher(name, code, pass)
            res.fold(
                onSuccess = {
                    showMessage("Müəllim əlavə edildi: $name")
                    repository.getTeachers().onSuccess { teachersList.value = it }
                    repository.getAdminDashboard().onSuccess { adminDashboard.value = it }
                },
                onFailure = { showMessage(it.message ?: "Xəta", true) }
            )
        }
    }

    fun updateTeacher(id: Long, name: String, pass: String, active: Boolean) {
        viewModelScope.launch {
            val res = repository.updateTeacher(id, name, pass, active)
            res.fold(
                onSuccess = {
                    showMessage("Müəllim məlumatları yeniləndi.")
                    repository.getTeachers().onSuccess { teachersList.value = it }
                },
                onFailure = { showMessage(it.message ?: "Xəta", true) }
            )
        }
    }

    fun deleteTeacher(id: Long) {
        viewModelScope.launch {
            val res = repository.deleteTeacher(id)
            res.fold(
                onSuccess = {
                    showMessage("Müəllim silindi.")
                    repository.getTeachers().onSuccess { teachersList.value = it }
                    repository.getGroups().onSuccess { groupsList.value = it }
                },
                onFailure = { showMessage(it.message ?: "Xəta", true) }
            )
        }
    }

    fun assignTeacherGroups(teacherId: Long, groupIds: List<Long>) {
        viewModelScope.launch {
            val res = repository.assignTeacherGroups(teacherId, groupIds)
            res.fold(
                onSuccess = {
                    showMessage("Qrup təyinatları yadda saxlanıldı.")
                    repository.getTeachers().onSuccess { teachersList.value = it }
                    repository.getGroups().onSuccess { groupsList.value = it }
                },
                onFailure = { showMessage(it.message ?: "Xəta", true) }
            )
        }
    }

    fun assignTeacherSubjects(teacherId: Long, subjectIds: List<Long>) {
        viewModelScope.launch {
            val res = repository.assignTeacherSubjects(teacherId, subjectIds)
            res.fold(
                onSuccess = {
                    showMessage("Fənn təyinatları yadda saxlanıldı.")
                    repository.getTeachers().onSuccess { teachersList.value = it }
                },
                onFailure = { showMessage(it.message ?: "Xəta", true) }
            )
        }
    }

    fun createGroup(name: String, year: Int, teacherId: Long?, subjectIds: List<Long>) {
        viewModelScope.launch {
            val res = repository.createGroup(name, year, teacherId, subjectIds)
            res.fold(
                onSuccess = {
                    showMessage("Qrup yaradıldı: $name")
                    repository.getGroups().onSuccess { groupsList.value = it }
                },
                onFailure = { showMessage(it.message ?: "Xəta", true) }
            )
        }
    }

    fun deleteGroup(id: Long) {
        viewModelScope.launch {
            val res = repository.deleteGroup(id)
            res.fold(
                onSuccess = {
                    showMessage("Qrup silindi.")
                    repository.getGroups().onSuccess { groupsList.value = it }
                    repository.getStudents().onSuccess { studentsList.value = it }
                },
                onFailure = { showMessage(it.message ?: "Xəta", true) }
            )
        }
    }

    fun createStudent(first: String, last: String, father: String, phone: String, code: String, note: String, groupId: Long?) {
        viewModelScope.launch {
            val res = repository.createStudent(first, last, father, phone, code, note, groupId)
            res.fold(
                onSuccess = {
                    showMessage("Tələbə əlavə edildi: $last $first")
                    repository.getStudents().onSuccess { studentsList.value = it }
                    repository.getGroups().onSuccess { groupsList.value = it }
                },
                onFailure = { showMessage(it.message ?: "Xəta", true) }
            )
        }
    }

    fun deleteStudent(id: Long) {
        viewModelScope.launch {
            val res = repository.deleteStudent(id)
            res.fold(
                onSuccess = {
                    showMessage("Tələbə silindi.")
                    repository.getStudents().onSuccess { studentsList.value = it }
                    repository.getGroups().onSuccess { groupsList.value = it }
                },
                onFailure = { showMessage(it.message ?: "Xəta", true) }
            )
        }
    }

    fun createSubject(name: String) {
        viewModelScope.launch {
            val res = repository.createSubject(name)
            res.fold(
                onSuccess = {
                    showMessage("Fənn yaradıldı: $name")
                    repository.getSubjects().onSuccess { subjectsList.value = it }
                },
                onFailure = { showMessage(it.message ?: "Xəta", true) }
            )
        }
    }

    fun deleteSubject(id: Long) {
        viewModelScope.launch {
            val res = repository.deleteSubject(id)
            res.fold(
                onSuccess = {
                    showMessage("Fənn silindi.")
                    repository.getSubjects().onSuccess { subjectsList.value = it }
                },
                onFailure = { showMessage(it.message ?: "Xəta", true) }
            )
        }
    }

    fun loadAdminAttendance(groupId: Long, subjectId: Long, date: String, hour: Int) {
        viewModelScope.launch {
            isLoading.value = true
            val res = repository.getAttendance(groupId, subjectId, date, hour, isAdmin = true)
            isLoading.value = false
            res.fold(
                onSuccess = { data ->
                    val stList = studentsList.value
                    val enriched = data.copy(records = data.records.map { r ->
                        val st = stList.find { it.id == r.studentId }
                        if (st != null) r.copy(wpUserId = st.wpUserId ?: r.wpUserId) else r
                    })
                    adminAttendanceData.value = enriched
                },
                onFailure = { showMessage(it.message ?: "Davamiyyət yüklənmədi", true) }
            )
        }
    }

    fun saveAdminAttendance(groupId: Long, subjectId: Long, date: String, hour: Int, topic: String, records: List<AttendanceStudentItem>) {
        viewModelScope.launch {
            isLoading.value = true
            val res = repository.saveAttendance(groupId, subjectId, date, hour, topic, records, isAdmin = true)
            isLoading.value = false
            res.fold(
                onSuccess = {
                    showMessage("Davamiyyət və dərs mövzusu yadda saxlanıldı.")
                    loadAdminAttendance(groupId, subjectId, date, hour)
                    repository.getLessonTopics().onSuccess { lessonTopicsList.value = it }
                },
                onFailure = { showMessage(it.message ?: "Xəta", true) }
            )
        }
    }

    fun loadAdminGrades(groupId: Long, subjectId: Long, date: String) {
        viewModelScope.launch {
            isLoading.value = true
            val res = repository.getGrades(groupId, subjectId, date, isAdmin = true)
            isLoading.value = false
            res.fold(
                onSuccess = { data ->
                    val stList = studentsList.value
                    val enriched = data.copy(records = data.records.map { r ->
                        val st = stList.find { it.id == r.studentId }
                        if (st != null) r.copy(wpUserId = st.wpUserId ?: r.wpUserId) else r
                    })
                    adminGradesData.value = enriched
                },
                onFailure = { showMessage(it.message ?: "Qiymətlər yüklənmədi", true) }
            )
        }
    }

    fun saveAdminGrades(groupId: Long, subjectId: Long, date: String, records: List<GradeStudentItem>) {
        viewModelScope.launch {
            isLoading.value = true
            val res = repository.saveGrades(groupId, subjectId, date, records, isAdmin = true)
            isLoading.value = false
            res.fold(
                onSuccess = {
                    showMessage("Qiymətlər yadda saxlanıldı.")
                    loadAdminGrades(groupId, subjectId, date)
                },
                onFailure = { showMessage(it.message ?: "Xəta", true) }
            )
        }
    }

    // ===== TEACHER ACTIONS =====

    fun loadAdminReports(
        groupId: Long? = null,
        startDate: String? = null,
        endDate: String? = null,
        subjectId: Long? = null
    ) {
        viewModelScope.launch {
            isLoading.value = true
            val res = repository.getAdminReports(groupId, startDate, endDate, subjectId)
            isLoading.value = false
            res.fold(
                onSuccess = { adminReports.value = it },
                onFailure = { showMessage(it.message ?: "Hesabatlar yüklənmədi", true) }
            )
        }
    }

    fun loadTeacherData() {
        viewModelScope.launch {
            isLoading.value = true
            repository.getTeacherDashboard().onSuccess { teacherDashboard.value = it }
            repository.getTeacherGroups().onSuccess { teacherGroups.value = it }
            repository.getTeacherSubjects().onSuccess { teacherSubjects.value = it }
            repository.getTeacherStudents().onSuccess { teacherStudents.value = it }
            repository.getTeacherLessonTopics().onSuccess { teacherLessonTopics.value = it }
            repository.getNotifications().onSuccess { notificationsList.value = it }
            isLoading.value = false
        }
    }

    fun loadTeacherAttendance(groupId: Long, subjectId: Long, date: String, hour: Int) {
        viewModelScope.launch {
            isLoading.value = true
            val res = repository.getAttendance(groupId, subjectId, date, hour, isAdmin = false)
            isLoading.value = false
            res.fold(
                onSuccess = { data ->
                    val stList = teacherStudents.value
                    val enriched = data.copy(records = data.records.map { r ->
                        val st = stList.find { it.id == r.studentId }
                        if (st != null) r.copy(wpUserId = st.wpUserId ?: r.wpUserId) else r
                    })
                    teacherAttendanceData.value = enriched
                },
                onFailure = { showMessage(it.message ?: "Davamiyyət əldə edilmədi", true) }
            )
        }
    }

    fun saveTeacherAttendance(groupId: Long, subjectId: Long, date: String, hour: Int, topic: String, records: List<AttendanceStudentItem>) {
        viewModelScope.launch {
            isLoading.value = true
            val res = repository.saveAttendance(groupId, subjectId, date, hour, topic, records, isAdmin = false)
            isLoading.value = false
            res.fold(
                onSuccess = {
                    showMessage("Davamiyyət və keçilən mövzu uğurla qeyd edildi!")
                    loadTeacherAttendance(groupId, subjectId, date, hour)
                    repository.getTeacherLessonTopics().onSuccess { teacherLessonTopics.value = it }
                    repository.getTeacherDashboard().onSuccess { teacherDashboard.value = it }
                },
                onFailure = { showMessage(it.message ?: "Xəta", true) }
            )
        }
    }

    fun loadTeacherGrades(groupId: Long, subjectId: Long, date: String) {
        viewModelScope.launch {
            isLoading.value = true
            val res = repository.getGrades(groupId, subjectId, date, isAdmin = false)
            isLoading.value = false
            res.fold(
                onSuccess = { data ->
                    val stList = teacherStudents.value
                    val enriched = data.copy(records = data.records.map { r ->
                        val st = stList.find { it.id == r.studentId }
                        if (st != null) r.copy(wpUserId = st.wpUserId ?: r.wpUserId) else r
                    })
                    teacherGradesData.value = enriched
                },
                onFailure = { showMessage(it.message ?: "Qiymətlər əldə edilmədi", true) }
            )
        }
    }

    fun saveTeacherGrades(groupId: Long, subjectId: Long, date: String, records: List<GradeStudentItem>) {
        viewModelScope.launch {
            isLoading.value = true
            val res = repository.saveGrades(groupId, subjectId, date, records, isAdmin = false)
            isLoading.value = false
            res.fold(
                onSuccess = {
                    showMessage("Qiymətlər uğurla yadda saxlanıldı.")
                    loadTeacherGrades(groupId, subjectId, date)
                },
                onFailure = { showMessage(it.message ?: "Xəta", true) }
            )
        }
    }
}
