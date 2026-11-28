package com.example.data.api

import com.example.data.model.*
import retrofit2.Response
import retrofit2.http.*

interface ApiService {

    // ===== AUTH =====
    @POST("wp-json/elektron-jurnal/v1/auth/login")
    suspend fun login(@Body body: Map<String, String>): Response<LoginResponse>

    @POST("wp-json/elektron-jurnal/v1/auth/logout")
    suspend fun logout(): Response<BaseApiResponse>

    @GET("wp-json/elektron-jurnal/v1/auth/me")
    suspend fun getMe(): Response<GenericDataResponse<User>>

    // ===== NOTIFICATIONS =====
    @GET("wp-json/elektron-jurnal/v1/notifications")
    suspend fun getNotifications(): Response<GenericDataResponse<List<AppNotification>>>

    // ===== ADMIN =====
    @GET("wp-json/elektron-jurnal/v1/admin/dashboard")
    suspend fun getAdminDashboard(): Response<GenericDataResponse<DashboardStats>>

    @GET("wp-json/elektron-jurnal/v1/admin/teachers")
    suspend fun getTeachers(): Response<GenericDataResponse<List<Teacher>>>

    @POST("wp-json/elektron-jurnal/v1/admin/teachers")
    suspend fun createTeacher(@Body body: Map<String, String>): Response<BaseApiResponse>

    @PUT("wp-json/elektron-jurnal/v1/admin/teachers/{id}")
    suspend fun updateTeacher(@Path("id") id: Long, @Body body: Map<String, Any>): Response<BaseApiResponse>

    @DELETE("wp-json/elektron-jurnal/v1/admin/teachers/{id}")
    suspend fun deleteTeacher(@Path("id") id: Long): Response<BaseApiResponse>

    @POST("wp-json/elektron-jurnal/v1/admin/teachers/{id}/groups")
    suspend fun assignTeacherGroups(@Path("id") id: Long, @Body body: Map<String, List<Long>>): Response<BaseApiResponse>

    @POST("wp-json/elektron-jurnal/v1/admin/teachers/{id}/subjects")
    suspend fun assignTeacherSubjects(@Path("id") id: Long, @Body body: Map<String, List<Long>>): Response<BaseApiResponse>

    @GET("wp-json/elektron-jurnal/v1/admin/groups")
    suspend fun getGroups(): Response<GenericDataResponse<List<Group>>>

    @POST("wp-json/elektron-jurnal/v1/admin/groups")
    suspend fun createGroup(@Body body: Map<String, Any>): Response<BaseApiResponse>

    @PUT("wp-json/elektron-jurnal/v1/admin/groups/{id}")
    suspend fun updateGroup(@Path("id") id: Long, @Body body: Map<String, Any>): Response<BaseApiResponse>

    @DELETE("wp-json/elektron-jurnal/v1/admin/groups/{id}")
    suspend fun deleteGroup(@Path("id") id: Long): Response<BaseApiResponse>

    @GET("wp-json/elektron-jurnal/v1/admin/groups/{id}/students")
    suspend fun getGroupStudents(@Path("id") id: Long): Response<GenericDataResponse<List<Student>>>

    @POST("wp-json/elektron-jurnal/v1/admin/groups/{id}/students")
    suspend fun assignStudentToGroup(@Path("id") id: Long, @Body body: Map<String, Long>): Response<BaseApiResponse>

    @DELETE("wp-json/elektron-jurnal/v1/admin/groups/{id}/students/{student_id}")
    suspend fun removeStudentFromGroup(@Path("id") id: Long, @Path("student_id") studentId: Long): Response<BaseApiResponse>

    @GET("wp-json/elektron-jurnal/v1/admin/students")
    suspend fun getStudents(
        @Query("search") search: String? = null,
        @Query("group_id") groupId: Long? = null
    ): Response<GenericDataResponse<List<Student>>>

    @POST("wp-json/elektron-jurnal/v1/admin/students")
    suspend fun createStudent(@Body body: Map<String, Any>): Response<BaseApiResponse>

    @PUT("wp-json/elektron-jurnal/v1/admin/students/{id}")
    suspend fun updateStudent(@Path("id") id: Long, @Body body: Map<String, Any>): Response<BaseApiResponse>

    @DELETE("wp-json/elektron-jurnal/v1/admin/students/{id}")
    suspend fun deleteStudent(@Path("id") id: Long): Response<BaseApiResponse>

    @GET("wp-json/elektron-jurnal/v1/admin/subjects")
    suspend fun getSubjects(): Response<GenericDataResponse<List<Subject>>>

    @POST("wp-json/elektron-jurnal/v1/admin/subjects")
    suspend fun createSubject(@Body body: Map<String, String>): Response<BaseApiResponse>

    @DELETE("wp-json/elektron-jurnal/v1/admin/subjects/{id}")
    suspend fun deleteSubject(@Path("id") id: Long): Response<BaseApiResponse>

    @GET("wp-json/elektron-jurnal/v1/admin/attendance")
    suspend fun getAdminAttendance(
        @Query("group_id") groupId: Long,
        @Query("subject_id") subjectId: Long,
        @Query("lesson_date") lessonDate: String,
        @Query("lesson_hour") lessonHour: Int
    ): Response<AttendanceResponseData>

    @POST("wp-json/elektron-jurnal/v1/admin/attendance")
    suspend fun saveAdminAttendance(@Body payload: AttendancePayload): Response<BaseApiResponse>

    @GET("wp-json/elektron-jurnal/v1/admin/attendance-windows")
    suspend fun getAdminAttendanceWindows(): Response<GenericDataResponse<AttendanceWindowsData>>

    @POST("wp-json/elektron-jurnal/v1/admin/attendance-windows")
    suspend fun saveAdminAttendanceWindows(@Body payload: AttendanceWindowsPayload): Response<GenericDataResponse<AttendanceWindowsData>>

    @GET("wp-json/elektron-jurnal/v1/admin/grades")
    suspend fun getAdminGrades(
        @Query("group_id") groupId: Long,
        @Query("subject_id") subjectId: Long,
        @Query("lesson_date") lessonDate: String
    ): Response<GradeResponseData>

    @POST("wp-json/elektron-jurnal/v1/admin/grades")
    suspend fun saveAdminGrades(@Body payload: GradePayload): Response<BaseApiResponse>

    @GET("wp-json/elektron-jurnal/v1/admin/lesson-topics")
    suspend fun getAdminLessonTopics(
        @Query("date") date: String? = null,
        @Query("group_id") groupId: Long? = null,
        @Query("subject_id") subjectId: Long? = null,
        @Query("search") search: String? = null
    ): Response<GenericDataResponse<List<LessonTopicItem>>>

    @GET("wp-json/elektron-jurnal/v1/admin/reports")
    suspend fun getAdminReports(
        @Query("group_id") groupId: Long? = null,
        @Query("start_date") startDate: String? = null,
        @Query("end_date") endDate: String? = null,
        @Query("subject_id") subjectId: Long? = null
    ): Response<GenericDataResponse<TeacherReportData>>

    // ===== TEACHER =====
    @GET("wp-json/elektron-jurnal/v1/teacher/dashboard")
    suspend fun getTeacherDashboard(): Response<GenericDataResponse<TeacherDashboardStats>>

    @GET("wp-json/elektron-jurnal/v1/teacher/groups")
    suspend fun getTeacherGroups(): Response<GenericDataResponse<List<Group>>>

    @GET("wp-json/elektron-jurnal/v1/teacher/subjects")
    suspend fun getTeacherSubjects(): Response<GenericDataResponse<List<Subject>>>

    @GET("wp-json/elektron-jurnal/v1/teacher/students")
    suspend fun getTeacherStudents(@Query("group_id") groupId: Long? = null): Response<GenericDataResponse<List<Student>>>

    @GET("wp-json/elektron-jurnal/v1/teacher/attendance")
    suspend fun getTeacherAttendance(
        @Query("group_id") groupId: Long,
        @Query("subject_id") subjectId: Long,
        @Query("lesson_date") lessonDate: String,
        @Query("lesson_hour") lessonHour: Int
    ): Response<AttendanceResponseData>

    @POST("wp-json/elektron-jurnal/v1/teacher/attendance")
    suspend fun saveTeacherAttendance(@Body payload: AttendancePayload): Response<BaseApiResponse>

    @GET("wp-json/elektron-jurnal/v1/teacher/attendance-windows")
    suspend fun getTeacherAttendanceWindows(): Response<GenericDataResponse<AttendanceWindowsData>>

    @GET("wp-json/elektron-jurnal/v1/teacher/lesson-topics")
    suspend fun getTeacherLessonTopics(@Query("date") date: String? = null): Response<GenericDataResponse<List<LessonTopicItem>>>

    @POST("wp-json/elektron-jurnal/v1/teacher/lesson-topics")
    suspend fun saveTeacherLessonTopic(@Body body: Map<String, Any>): Response<BaseApiResponse>

    @GET("wp-json/elektron-jurnal/v1/teacher/grades")
    suspend fun getTeacherGrades(
        @Query("group_id") groupId: Long,
        @Query("subject_id") subjectId: Long,
        @Query("lesson_date") lessonDate: String
    ): Response<GradeResponseData>

    @POST("wp-json/elektron-jurnal/v1/teacher/grades")
    suspend fun saveTeacherGrades(@Body payload: GradePayload): Response<BaseApiResponse>

    @GET("wp-json/elektron-jurnal/v1/teacher/reports")
    suspend fun getTeacherReports(
        @Query("group_id") groupId: Long? = null,
        @Query("start_date") startDate: String? = null,
        @Query("end_date") endDate: String? = null
    ): Response<GenericDataResponse<TeacherReportData>>
}
