package com.example.data.model

import com.squareup.moshi.Json
import com.squareup.moshi.JsonClass

@JsonClass(generateAdapter = true)
data class User(
    val id: Long,
    val username: String,
    @Json(name = "display_name") val displayName: String,
    val email: String? = null,
    val role: String, // "administrator" or "ej_teacher"
    @Json(name = "is_admin") val isAdmin: Boolean = false
)

@JsonClass(generateAdapter = true)
data class Teacher(
    val id: Long,
    val name: String,
    val code: String,
    val email: String? = null,
    val active: Boolean = true,
    @Json(name = "groups_count") val groupsCount: Int = 0,
    @Json(name = "subjects_count") val subjectsCount: Int = 0,
    val groups: List<AssignedItem> = emptyList(),
    val subjects: List<AssignedItem> = emptyList()
)

@JsonClass(generateAdapter = true)
data class AssignedItem(
    val id: Long,
    val name: String
)

@JsonClass(generateAdapter = true)
data class Group(
    val id: Long,
    val name: String,
    val year: Int? = null,
    @Json(name = "teacher_user_id") val teacherUserId: Long? = null,
    @Json(name = "teacher_name") val teacherName: String? = null,
    @Json(name = "teachers") val teachers: List<AssignedItem> = emptyList(),
    @Json(name = "teacher_user_ids") val teacherUserIds: List<Long> = emptyList(),
    @Json(name = "students_count") val studentsCount: Int = 0,
    val subjects: List<Subject> = emptyList(),
    @Json(name = "created_at") val createdAt: String? = null
)

@JsonClass(generateAdapter = true)
data class Subject(
    val id: Long,
    val name: String
)

@JsonClass(generateAdapter = true)
data class Student(
    val id: Long,
    @Json(name = "first_name") val firstName: String,
    @Json(name = "last_name") val lastName: String,
    @Json(name = "father_name") val fatherName: String? = null,
    val phone: String? = null,
    val address: String? = null,
    @Json(name = "student_code") val studentCode: String? = null,
    @Json(name = "wp_user_id") val wpUserId: Long? = null,
    val note: String? = null,
    @Json(name = "group_id") val groupId: Long? = null,
    @Json(name = "group_name") val groupName: String? = null
) {
    val fullName: String
        get() = "$lastName $firstName" + if (!fatherName.isNullOrBlank()) " $fatherName" else ""
}

@JsonClass(generateAdapter = true)
data class AttendanceStudentItem(
    @Json(name = "student_id") val studentId: Long,
    @Json(name = "first_name") val firstName: String,
    @Json(name = "last_name") val lastName: String,
    @Json(name = "father_name") val fatherName: String? = null,
    @Json(name = "student_code") val studentCode: String? = null,
    var present: Int = 1, // 1 = Present, 0 = Absent
    @Json(name = "absence_reason") var absenceReason: String = "unexcused", // "excused" or "unexcused"
    var note: String = "",
    @Json(name = "wp_user_id") val wpUserId: Long? = null
) {
    val fullName: String
        get() = "$lastName $firstName" + if (!fatherName.isNullOrBlank()) " $fatherName" else ""
}

@JsonClass(generateAdapter = true)
data class AttendancePayload(
    @Json(name = "group_id") val groupId: Long,
    @Json(name = "subject_id") val subjectId: Long,
    @Json(name = "lesson_date") val lessonDate: String,
    @Json(name = "lesson_hour") val lessonHour: Int,
    @Json(name = "lesson_topic") val lessonTopic: String,
    val records: List<AttendanceRecordItem>
)

@JsonClass(generateAdapter = true)
data class AttendanceRecordItem(
    @Json(name = "student_id") val studentId: Long,
    val present: Int,
    @Json(name = "absence_reason") val absenceReason: String,
    val note: String? = null
)

@JsonClass(generateAdapter = true)
data class AttendanceTimeWindow(
    @Json(name = "lesson_hour") val lessonHour: Int,
    val start: String = "",
    val end: String = "",
    val configured: Boolean = false,
    val open: Boolean = true
)

@JsonClass(generateAdapter = true)
data class AttendanceWindowsData(
    @Json(name = "server_date") val serverDate: String = "",
    @Json(name = "server_time") val serverTime: String = "",
    val windows: List<AttendanceTimeWindow> = emptyList()
)

@JsonClass(generateAdapter = true)
data class AttendanceWindowItemPayload(
    @Json(name = "lesson_hour") val lessonHour: Int,
    val start: String,
    val end: String
)

@JsonClass(generateAdapter = true)
data class AttendanceWindowsPayload(
    val windows: List<AttendanceWindowItemPayload>
)

@JsonClass(generateAdapter = true)
data class AttendanceResponseData(
    val success: Boolean,
    @Json(name = "lesson_id") val lessonId: Long? = null,
    @Json(name = "lesson_topic") val lessonTopic: String? = null,
    @Json(name = "is_locked") val isLocked: Boolean = false,
    @Json(name = "time_locked") val timeLocked: Boolean = false,
    @Json(name = "already_saved") val alreadySaved: Boolean = false,
    @Json(name = "lock_reason") val lockReason: String? = null,
    @Json(name = "lock_message") val lockMessage: String? = null,
    @Json(name = "time_window") val timeWindow: AttendanceTimeWindow? = null,
    @Json(name = "server_date") val serverDate: String? = null,
    @Json(name = "server_time") val serverTime: String? = null,
    @Json(name = "all_windows") val allWindows: List<AttendanceTimeWindow>? = null,
    @Json(name = "group_id") val groupId: Long? = null,
    @Json(name = "subject_id") val subjectId: Long? = null,
    @Json(name = "lesson_date") val lessonDate: String? = null,
    @Json(name = "lesson_hour") val lessonHour: Int? = null,
    val records: List<AttendanceStudentItem> = emptyList()
)

@JsonClass(generateAdapter = true)
data class LessonTopicItem(
    val id: Long,
    @Json(name = "lesson_date") val lessonDate: String,
    @Json(name = "lesson_hour") val lessonHour: Int,
    val topic: String? = null,
    @Json(name = "is_exam") val isExam: Int = 0,
    @Json(name = "group_name") val groupName: String? = null,
    @Json(name = "subject_name") val subjectName: String? = null,
    @Json(name = "teacher_name") val teacherName: String? = null
)

@JsonClass(generateAdapter = true)
data class GradeStudentItem(
    @Json(name = "student_id") val studentId: Long,
    @Json(name = "first_name") val firstName: String,
    @Json(name = "last_name") val lastName: String,
    @Json(name = "wp_user_id") val wpUserId: Long? = null,
    var grade: Double? = null,
    var note: String = ""
) {
    val fullName: String
        get() = "$lastName $firstName"
}

@JsonClass(generateAdapter = true)
data class GradePayload(
    @Json(name = "group_id") val groupId: Long,
    @Json(name = "subject_id") val subjectId: Long,
    @Json(name = "lesson_date") val lessonDate: String,
    val records: List<GradeRecordItem>
)

@JsonClass(generateAdapter = true)
data class GradeRecordItem(
    @Json(name = "student_id") val studentId: Long,
    val grade: Double?,
    val note: String? = null
)

@JsonClass(generateAdapter = true)
data class GradeResponseData(
    val success: Boolean,
    @Json(name = "lesson_id") val lessonId: Long? = null,
    @Json(name = "is_locked") val isLocked: Boolean = false,
    @Json(name = "group_id") val groupId: Long? = null,
    val records: List<GradeStudentItem> = emptyList()
)

@JsonClass(generateAdapter = true)
data class DashboardStats(
    @Json(name = "teachers_count") val teachersCount: Int = 0,
    @Json(name = "active_teachers_count") val activeTeachersCount: Int = 0,
    @Json(name = "groups_count") val groupsCount: Int = 0,
    @Json(name = "students_count") val studentsCount: Int = 0,
    @Json(name = "subjects_count") val subjectsCount: Int = 0,
    @Json(name = "lessons_today") val lessonsToday: Int = 0,
    @Json(name = "attendance_today") val attendanceToday: Int = 0,
    @Json(name = "recent_activities") val recentActivities: List<RecentActivityItem> = emptyList()
)

@JsonClass(generateAdapter = true)
data class RecentActivityItem(
    val id: Long,
    @Json(name = "lesson_date") val lessonDate: String,
    @Json(name = "lesson_hour") val lessonHour: Int,
    val topic: String? = null,
    @Json(name = "group_name") val groupName: String? = null,
    @Json(name = "subject_name") val subjectName: String? = null
)

@JsonClass(generateAdapter = true)
data class TeacherDashboardStats(
    @Json(name = "teacher_name") val teacherName: String,
    @Json(name = "groups_count") val groupsCount: Int = 0,
    @Json(name = "subjects_count") val subjectsCount: Int = 0,
    @Json(name = "students_count") val studentsCount: Int = 0,
    @Json(name = "today_lessons_count") val todayLessonsCount: Int = 0,
    val groups: List<AssignedItem> = emptyList(),
    val subjects: List<AssignedItem> = emptyList(),
    @Json(name = "today_lessons") val todayLessons: List<RecentActivityItem> = emptyList()
)

@JsonClass(generateAdapter = true)
data class AppNotification(
    val id: Long,
    val title: String,
    val message: String,
    val type: String, // "info", "reminder", "admin"
    val date: String
)

@JsonClass(generateAdapter = true)
data class LoginResponse(
    val success: Boolean,
    val message: String,
    val token: String? = null,
    @Json(name = "expires_at") val expiresAt: String? = null,
    val user: User? = null
)

@JsonClass(generateAdapter = true)
data class BaseApiResponse(
    val success: Boolean,
    val message: String? = null
)

@JsonClass(generateAdapter = true)
data class GenericDataResponse<T>(
    val success: Boolean,
    val message: String? = null,
    val data: T? = null
)

@JsonClass(generateAdapter = true)
data class TeacherReportData(
    @Json(name = "teacher_name") val teacherName: String,
    @Json(name = "total_groups") val totalGroups: Int = 0,
    @Json(name = "total_lessons") val totalLessons: Int = 0,
    @Json(name = "total_present") val totalPresent: Int = 0,
    @Json(name = "total_absent") val totalAbsent: Int = 0,
    @Json(name = "total_excused") val totalExcused: Int = 0,
    @Json(name = "total_unexcused") val totalUnexcused: Int = 0,
    @Json(name = "overall_percentage") val overallPercentage: Double = 100.0,
    val groups: List<GroupReportItem> = emptyList()
)

@JsonClass(generateAdapter = true)
data class GroupReportItem(
    @Json(name = "group_id") val groupId: Long,
    @Json(name = "group_name") val groupName: String,
    @Json(name = "lessons_count") val lessonsCount: Int = 0,
    @Json(name = "present_count") val presentCount: Int = 0,
    @Json(name = "absent_count") val absentCount: Int = 0,
    @Json(name = "excused_count") val excusedCount: Int = 0,
    @Json(name = "unexcused_count") val unexcusedCount: Int = 0,
    @Json(name = "attendance_percentage") val attendancePercentage: Double = 100.0,
    val students: List<StudentReportItem> = emptyList()
)

@JsonClass(generateAdapter = true)
data class StudentReportItem(
    @Json(name = "student_id") val studentId: Long,
    @Json(name = "full_name") val fullName: String,
    @Json(name = "student_code") val studentCode: String? = null,
    @Json(name = "wp_user_id") val wpUserId: Long? = null,
    @Json(name = "present_hours") val presentHours: Int = 0,
    @Json(name = "absent_excused") val absentExcused: Int = 0,
    @Json(name = "absent_unexcused") val absentUnexcused: Int = 0,
    @Json(name = "total_absent") val totalAbsent: Int = 0,
    @Json(name = "attendance_percentage") val attendancePercentage: Double = 100.0,
    @Json(name = "average_grade") val averageGrade: Double? = null
)

