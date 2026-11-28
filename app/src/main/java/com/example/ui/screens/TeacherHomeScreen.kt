package com.example.ui.screens

import androidx.compose.foundation.background
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.data.model.*
import com.example.ui.viewmodel.JournalViewModel
import java.text.SimpleDateFormat
import java.util.*

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun TeacherHomeScreen(viewModel: JournalViewModel) {
    var selectedTab by remember { mutableStateOf(0) }
    val user by viewModel.currentUser.collectAsState()
    val isDemoMode by viewModel.isDemoMode.collectAsState()

    Scaffold(
        topBar = {
            TopAppBar(
                title = {
                    Column {
                        Text(
                            text = "Müəllim Kabineti",
                            style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold)
                        )
                        Text(
                            text = user?.displayName ?: "Müəllim",
                            style = MaterialTheme.typography.bodySmall,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                    }
                },
                actions = {
                    IconButton(onClick = { 
                        viewModel.loadTeacherData()
                    }, modifier = Modifier.testTag("teacher_refresh_btn")) {
                        Icon(Icons.Default.Refresh, contentDescription = "Yenilə")
                    }
                    IconButton(onClick = { selectedTab = 4 }, modifier = Modifier.testTag("teacher_top_profile_btn")) {
                        Icon(
                            Icons.Default.AccountCircle,
                            contentDescription = "Profil və Çıxış",
                            tint = if (selectedTab == 4) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.onSurface
                        )
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(containerColor = MaterialTheme.colorScheme.surface)
            )
        },
        bottomBar = {
            NavigationBar(
                modifier = Modifier.testTag("teacher_bottom_nav"),
                containerColor = MaterialTheme.colorScheme.surface,
                windowInsets = WindowInsets.navigationBars
            ) {
                NavigationBarItem(
                    selected = selectedTab == 0,
                    onClick = { selectedTab = 0 },
                    icon = { Icon(Icons.Default.Home, contentDescription = "Ana səhifə") },
                    label = { Text("Ana səhifə") },
                    modifier = Modifier.testTag("teacher_tab_home")
                )
                NavigationBarItem(
                    selected = selectedTab == 1,
                    onClick = { selectedTab = 1 },
                    icon = { Icon(Icons.Default.Groups, contentDescription = "Qruplarım") },
                    label = { Text("Qruplar") },
                    modifier = Modifier.testTag("teacher_tab_groups")
                )
                NavigationBarItem(
                    selected = selectedTab == 2,
                    onClick = { selectedTab = 2 },
                    icon = { Icon(Icons.Default.FactCheck, contentDescription = "Davamiyyət") },
                    label = { Text("Davamiyyət") },
                    modifier = Modifier.testTag("teacher_tab_attendance")
                )
                NavigationBarItem(
                    selected = selectedTab == 3,
                    onClick = { selectedTab = 3 },
                    icon = { Icon(Icons.Default.Grading, contentDescription = "Qiymətlər") },
                    label = { Text("Qiymətlər") },
                    modifier = Modifier.testTag("teacher_tab_grades")
                )
                NavigationBarItem(
                    selected = selectedTab == 4,
                    onClick = { selectedTab = 4 },
                    icon = { Icon(Icons.Default.AccountCircle, contentDescription = "Profil") },
                    label = { Text("Profil") },
                    modifier = Modifier.testTag("teacher_tab_profile")
                )
            }
        }
    ) { innerPadding ->
        Box(modifier = Modifier.fillMaxSize().padding(innerPadding)) {
            when (selectedTab) {
                0 -> TeacherHomeTab(
                    viewModel = viewModel,
                    onNavigateToAttendance = { selectedTab = 2 },
                    onNavigateToGrades = { selectedTab = 3 }
                )
                1 -> TeacherGroupsTab(viewModel)
                2 -> TeacherAttendanceTab(viewModel)
                3 -> TeacherGradesAndHistoryTab(viewModel)
                4 -> TeacherProfileTab(viewModel)
            }
        }
    }
}

// ===== TEACHER TAB 0: HOME =====

@Composable
fun TeacherHomeTab(
    viewModel: JournalViewModel,
    onNavigateToAttendance: () -> Unit,
    onNavigateToGrades: () -> Unit
) {
    val stats by viewModel.teacherDashboard.collectAsState()
    val today = remember { SimpleDateFormat("dd.MM.yyyy", Locale.getDefault()).format(Date()) }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .verticalScroll(rememberScrollState())
            .padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp)
    ) {
        // Welcome Card
        Card(
            modifier = Modifier.fillMaxWidth(),
            shape = RoundedCornerShape(16.dp),
            colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.primary)
        ) {
            Column(modifier = Modifier.padding(18.dp)) {
                Text(
                    "Xoş gəlmisiniz,",
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onPrimary.copy(alpha = 0.8f)
                )
                Text(
                    stats?.teacherName ?: "Hörmətli Müəllim",
                    style = MaterialTheme.typography.headlineSmall.copy(fontWeight = FontWeight.Bold),
                    color = MaterialTheme.colorScheme.onPrimary
                )
                Spacer(Modifier.height(8.dp))
                Text(
                    "Tarix: $today | Təyin edilmiş qruplar: ${stats?.groupsCount ?: 0}",
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onPrimary.copy(alpha = 0.9f)
                )
                Spacer(Modifier.height(14.dp))
                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                    Button(
                        onClick = onNavigateToAttendance,
                        colors = ButtonDefaults.buttonColors(containerColor = Color.White, contentColor = MaterialTheme.colorScheme.primary),
                        shape = RoundedCornerShape(10.dp),
                        modifier = Modifier.testTag("teacher_quick_attendance_btn")
                    ) {
                        Icon(Icons.Default.EditCalendar, contentDescription = null, modifier = Modifier.size(18.dp))
                        Spacer(Modifier.width(6.dp))
                        Text("Davamiyyət", fontWeight = FontWeight.Bold)
                    }
                    OutlinedButton(
                        onClick = onNavigateToGrades,
                        colors = ButtonDefaults.outlinedButtonColors(contentColor = Color.White),
                        border = androidx.compose.foundation.BorderStroke(1.dp, Color.White),
                        shape = RoundedCornerShape(10.dp),
                        modifier = Modifier.testTag("teacher_quick_grades_btn")
                    ) {
                        Icon(Icons.Default.Grading, contentDescription = null, modifier = Modifier.size(18.dp))
                        Spacer(Modifier.width(6.dp))
                        Text("Qiymətlər", fontWeight = FontWeight.Bold)
                    }
                }
            }
        }

        // Quick Stats Row
        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
            Card(
                modifier = Modifier.weight(1f),
                shape = RoundedCornerShape(14.dp),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface)
            ) {
                Column(modifier = Modifier.padding(14.dp)) {
                    Icon(Icons.Default.Groups, contentDescription = null, tint = MaterialTheme.colorScheme.primary)
                    Spacer(Modifier.height(8.dp))
                    Text("${stats?.groupsCount ?: 0}", style = MaterialTheme.typography.headlineMedium.copy(fontWeight = FontWeight.Bold))
                    Text("Mənim Qruplarım", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
            }
            Card(
                modifier = Modifier.weight(1f),
                shape = RoundedCornerShape(14.dp),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface)
            ) {
                Column(modifier = Modifier.padding(14.dp)) {
                    Icon(Icons.Default.MenuBook, contentDescription = null, tint = MaterialTheme.colorScheme.secondary)
                    Spacer(Modifier.height(8.dp))
                    Text("${stats?.subjectsCount ?: 0}", style = MaterialTheme.typography.headlineMedium.copy(fontWeight = FontWeight.Bold))
                    Text("Təyin Edilmiş Fənlər", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
            }
            Card(
                modifier = Modifier.weight(1f),
                shape = RoundedCornerShape(14.dp),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface)
            ) {
                Column(modifier = Modifier.padding(14.dp)) {
                    Icon(Icons.Default.Person, contentDescription = null, tint = MaterialTheme.colorScheme.tertiary)
                    Spacer(Modifier.height(8.dp))
                    Text("${stats?.studentsCount ?: 0}", style = MaterialTheme.typography.headlineMedium.copy(fontWeight = FontWeight.Bold))
                    Text("Tələbələrim", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
            }
        }

        // Today's classes
        Text("Bugünkü Dərslərim", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))
        val lessons = stats?.todayLessons ?: emptyList()
        if (lessons.isEmpty()) {
            Card(modifier = Modifier.fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.5f))) {
                Text(
                    "Bu gün üçün qeydə alınmış dərs yoxdur.",
                    modifier = Modifier.padding(16.dp),
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        } else {
            lessons.forEach { l ->
                Card(modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(12.dp)) {
                    Column(modifier = Modifier.padding(14.dp)) {
                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            Text("${l.groupName} • ${l.subjectName}", style = MaterialTheme.typography.titleSmall.copy(fontWeight = FontWeight.Bold), color = MaterialTheme.colorScheme.primary)
                            Text("${l.lessonHour}-ci saat", style = MaterialTheme.typography.labelSmall)
                        }
                        Spacer(Modifier.height(4.dp))
                        Text("Keçilən mövzu: ${l.topic ?: "Gözlənilir"}", style = MaterialTheme.typography.bodyMedium)
                    }
                }
            }
        }
    }
}

// ===== TEACHER TAB 1: MY GROUPS =====

@Composable
fun TeacherGroupsTab(viewModel: JournalViewModel) {
    val groups by viewModel.teacherGroups.collectAsState()
    val allStudents by viewModel.teacherStudents.collectAsState()
    val teacherSubjects by viewModel.teacherSubjects.collectAsState()
    var selectedGroupId by remember { mutableStateOf<Long?>(null) }

    Column(modifier = Modifier.fillMaxSize().padding(16.dp)) {
        Text("Təyin Edilmiş Qruplarım (${groups.size})", style = MaterialTheme.typography.titleLarge.copy(fontWeight = FontWeight.Bold))
        Text("Yalnız administrator tərəfindən sizə təyin olunmuş qruplar göstərilir.", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Spacer(Modifier.height(12.dp))

        if (groups.isEmpty()) {
            Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                Text("Sizə hələ heç bir qrup təyin edilməyib.", color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
        } else {
            LazyColumn(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                items(groups, key = { it.id }) { g ->
                    val isExpanded = (selectedGroupId == g.id)
                    Card(
                        modifier = Modifier.fillMaxWidth(),
                        shape = RoundedCornerShape(14.dp),
                        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                        elevation = CardDefaults.cardElevation(defaultElevation = 2.dp)
                    ) {
                        Column(modifier = Modifier.padding(14.dp)) {
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.SpaceBetween,
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                Row(verticalAlignment = Alignment.CenterVertically) {
                                    Box(
                                        modifier = Modifier.size(44.dp).clip(CircleShape).background(MaterialTheme.colorScheme.primaryContainer),
                                        contentAlignment = Alignment.Center
                                    ) {
                                        Text(g.name, fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.primary)
                                    }
                                    Spacer(Modifier.width(12.dp))
                                    Column {
                                        Text("Qrup: ${g.name}", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))
                                        Text("${g.studentsCount} tələbə • ${g.year ?: 2026}-cı il", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                    }
                                }
                                IconButton(onClick = { selectedGroupId = if (isExpanded) null else g.id }) {
                                    Icon(if (isExpanded) Icons.Default.ExpandLess else Icons.Default.ExpandMore, contentDescription = null)
                                }
                            }

                            // Subjects badge row
                            Spacer(Modifier.height(8.dp))
                            val subjectsToShow = if (g.subjects.isNotEmpty()) g.subjects else teacherSubjects
                            if (subjectsToShow.isEmpty()) {
                                Text("Fənn qoşulmayıb", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.error)
                            } else {
                                Row(
                                    modifier = Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()),
                                    horizontalArrangement = Arrangement.spacedBy(6.dp)
                                ) {
                                    subjectsToShow.forEach { s ->
                                        Surface(
                                            color = MaterialTheme.colorScheme.secondaryContainer,
                                            shape = RoundedCornerShape(6.dp)
                                        ) {
                                            Text(s.name, modifier = Modifier.padding(horizontal = 8.dp, vertical = 2.dp), style = MaterialTheme.typography.labelSmall)
                                        }
                                    }
                                }
                            }

                            // Expanded students list
                            if (isExpanded) {
                                Spacer(Modifier.height(12.dp))
                                Divider()
                                Spacer(Modifier.height(8.dp))
                                Text("Qrup Tələbələri:", style = MaterialTheme.typography.labelMedium.copy(fontWeight = FontWeight.Bold))
                                val groupStudents = allStudents.filter {
                                    it.groupId == g.id || (it.groupName != null && it.groupName.equals(g.name, ignoreCase = true))
                                }
                                if (groupStudents.isEmpty()) {
                                    Text("Bu qrupda tələbə yoxdur.", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                } else {
                                    groupStudents.forEachIndexed { idx, st ->
                                        Row(
                                            modifier = Modifier.fillMaxWidth().padding(vertical = 4.dp),
                                            horizontalArrangement = Arrangement.SpaceBetween
                                        ) {
                                            Text("${idx + 1}. ${st.fullName}", style = MaterialTheme.typography.bodySmall)
                                            Text("WP User ID: ${st.wpUserId ?: "-"}", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}

// ===== TEACHER TAB 2: ATTENDANCE & LESSON TOPIC =====

@Composable
fun TeacherAttendanceTab(viewModel: JournalViewModel) {
    val myGroups by viewModel.teacherGroups.collectAsState()
    val mySubjects by viewModel.teacherSubjects.collectAsState()
    val attendanceData by viewModel.teacherAttendanceData.collectAsState()
    val teacherStudents by viewModel.teacherStudents.collectAsState()

    var selectedGroupId by remember { mutableStateOf<Long?>(myGroups.firstOrNull()?.id) }
    val selectedGroup = myGroups.firstOrNull { it.id == selectedGroupId } ?: myGroups.firstOrNull()

    // Qrupun fənləri: Qrupun öz fənləri, əgər təyin edilməyibsə müəllimə təyin edilmiş fənlərə fallback edir
    val groupSubjects = remember(selectedGroup, mySubjects) {
        if (selectedGroup != null && selectedGroup.subjects.isNotEmpty()) {
            selectedGroup.subjects
        } else if (mySubjects.isNotEmpty()) {
            mySubjects
        } else {
            emptyList()
        }
    }

    var selectedSubjectId by remember { mutableStateOf<Long?>(groupSubjects.firstOrNull()?.id) }
    var selectedHour by remember { mutableStateOf(1) }
    val today = remember { SimpleDateFormat("yyyy-MM-dd", Locale.getDefault()).format(Date()) }

    var topicInput by remember { mutableStateOf("") }
    val studentRecords = remember { mutableStateListOf<AttendanceStudentItem>() }

    LaunchedEffect(myGroups) {
        if (selectedGroupId == null && myGroups.isNotEmpty()) {
            selectedGroupId = myGroups.first().id
        }
    }

    // Seçilmiş qrup dəyişdikdə və ya fənlər yeniləndikdə fənn seçimini həmin qrupun fənlərinə uyğunlaşdır
    LaunchedEffect(selectedGroupId, groupSubjects) {
        if (groupSubjects.isNotEmpty()) {
            if (selectedSubjectId == null || groupSubjects.none { it.id == selectedSubjectId }) {
                selectedSubjectId = groupSubjects.first().id
            }
        } else {
            selectedSubjectId = null
        }
    }

    // Load attendance whenever group, subject, or hour changes
    LaunchedEffect(selectedGroupId, selectedSubjectId, selectedHour) {
        if (selectedGroupId != null && selectedSubjectId != null) {
            viewModel.loadTeacherAttendance(selectedGroupId!!, selectedSubjectId!!, today, selectedHour)
        }
    }

    // Yalnız seçilmiş qrupun davamiyyət məlumatlarını qəbul et
    LaunchedEffect(attendanceData, selectedGroupId, teacherStudents) {
        val data = attendanceData
        val groupStudents = teacherStudents.filter {
            it.groupId == selectedGroupId || (selectedGroup != null && it.groupName != null && it.groupName.equals(selectedGroup.name, ignoreCase = true))
        }
        if (data != null && (data.groupId == null || data.groupId == selectedGroupId)) {
            topicInput = data.lessonTopic ?: ""
            studentRecords.clear()
            val groupStudentIds = groupStudents.map { it.id }.toSet()
            val filteredRecords = if (groupStudentIds.isNotEmpty()) {
                data.records.filter { it.studentId in groupStudentIds }
            } else {
                data.records
            }
            val enrichedRecords = filteredRecords.map { r ->
                val matched = teacherStudents.find { it.id == r.studentId }
                if (matched != null) {
                    r.copy(wpUserId = matched.wpUserId ?: r.wpUserId, fatherName = r.fatherName ?: matched.fatherName, studentCode = r.studentCode ?: matched.studentCode)
                } else r
            }
            studentRecords.addAll(enrichedRecords)
        }
        // Əgər serverdən hələ heç bir qeyd gəlməyibsə (yeni dərs), qrupun tələbələri ilə siyahını avtomatik doldur
        if (studentRecords.isEmpty() && groupStudents.isNotEmpty()) {
            studentRecords.addAll(groupStudents.map { st ->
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
            })
        }
    }

    // Əgər serverdən hələ məlumat gəlməyibsə və ya boşdursa, yalnız seçilmiş qrupun tələbələrini göstər
    LaunchedEffect(selectedGroupId, teacherStudents, selectedGroup) {
        if (selectedGroupId != null) {
            val groupStudents = teacherStudents.filter {
                it.groupId == selectedGroupId || (selectedGroup != null && it.groupName != null && it.groupName.equals(selectedGroup.name, ignoreCase = true))
            }
            if (studentRecords.isEmpty() && groupStudents.isNotEmpty()) {
                studentRecords.clear()
                studentRecords.addAll(groupStudents.map { st ->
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
                })
            }
        }
    }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .verticalScroll(rememberScrollState())
            .padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(14.dp)
    ) {
        Text("Davamiyyət və Dərsin Mövzusu", style = MaterialTheme.typography.titleLarge.copy(fontWeight = FontWeight.Bold))

        if (myGroups.isEmpty()) {
            Card(modifier = Modifier.fillMaxWidth(), colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.errorContainer.copy(alpha = 0.5f))) {
                Text(
                    "Sizə hələ administrator tərəfindən qrup təyin edilməyib. Zəhmət olmasa administratorla əlaqə saxlayın.",
                    modifier = Modifier.padding(16.dp),
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onErrorContainer
                )
            }
            return
        }

        // Qrup seçimi
        Text("Qrup seçin (${myGroups.size}):", style = MaterialTheme.typography.labelSmall.copy(fontWeight = FontWeight.Bold))
        Row(
            modifier = Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()),
            horizontalArrangement = Arrangement.spacedBy(8.dp)
        ) {
            myGroups.forEach { g ->
                FilterChip(
                    selected = (selectedGroupId == g.id),
                    onClick = {
                        if (selectedGroupId != g.id) {
                            selectedGroupId = g.id
                            studentRecords.clear()
                            topicInput = ""
                            val nextSubjects = g.subjects
                            selectedSubjectId = nextSubjects.firstOrNull()?.id
                        }
                    },
                    label = { Text(g.name) }
                )
            }
        }

        // Fənn seçimi: Yalnız seçilmiş qrupun fənləri
        Text(
            if (selectedGroup != null) "${selectedGroup.name} qrupunun fənləri:" else "Fənn seçin:",
            style = MaterialTheme.typography.labelSmall.copy(fontWeight = FontWeight.Bold)
        )
        if (groupSubjects.isEmpty()) {
            Surface(
                color = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.5f),
                shape = RoundedCornerShape(8.dp),
                modifier = Modifier.fillMaxWidth().padding(vertical = 4.dp)
            ) {
                Row(modifier = Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                    Icon(Icons.Default.Info, contentDescription = null, tint = MaterialTheme.colorScheme.error, modifier = Modifier.size(18.dp))
                    Spacer(Modifier.width(8.dp))
                    Text(
                        "Bu qrupa fənn qoşulmayıb",
                        style = MaterialTheme.typography.bodyMedium.copy(fontWeight = FontWeight.Medium),
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }
        } else {
            Row(
                modifier = Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()),
                horizontalArrangement = Arrangement.spacedBy(8.dp)
            ) {
                groupSubjects.forEach { s ->
                    FilterChip(
                        selected = (selectedSubjectId == s.id),
                        onClick = { selectedSubjectId = s.id },
                        label = { Text(s.name) }
                    )
                }
            }
        }

        // Dərs saatı seçimi
        Text("Dərs saatı (Hər saat üçün ayrı qeydiyyat, 1-8):", style = MaterialTheme.typography.labelSmall.copy(fontWeight = FontWeight.Bold))
        Row(
            modifier = Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()),
            horizontalArrangement = Arrangement.spacedBy(6.dp)
        ) {
            (1..8).forEach { h ->
                FilterChip(
                    selected = (selectedHour == h),
                    onClick = { selectedHour = h },
                    label = { Text("$h-ci saat") }
                )
            }
        }

        val isLocked = attendanceData?.isLocked == true
        if (isLocked) {
            Surface(
                color = MaterialTheme.colorScheme.tertiaryContainer,
                shape = RoundedCornerShape(10.dp),
                modifier = Modifier.fillMaxWidth()
            ) {
                Row(modifier = Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                    Icon(Icons.Default.Lock, contentDescription = null, tint = MaterialTheme.colorScheme.onTertiaryContainer)
                    Spacer(Modifier.width(8.dp))
                    Text(
                        "Bu dərsin davamiyyəti artıq qeyd edilib və qaydalara əsasən kilidlənib. Düzəliş üçün administratora müraciət edin.",
                        style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.onTertiaryContainer
                    )
                }
            }
        }

        Divider()

        // KEÇİLƏN MÖVZU SECTION (Explicit user requirement)
        Card(
            modifier = Modifier.fillMaxWidth(),
            shape = RoundedCornerShape(14.dp),
            colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.4f))
        ) {
            Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Icon(Icons.Default.BorderColor, contentDescription = null, tint = MaterialTheme.colorScheme.primary)
                    Spacer(Modifier.width(8.dp))
                    Text(
                        "Keçilən Mövzu — $selectedHour-ci saat",
                        style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold),
                        color = MaterialTheme.colorScheme.primary
                    )
                }
                Text(
                    "Tarix: $today | Dərs saatı: $selectedHour-ci saat",
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
                OutlinedTextField(
                    value = topicInput,
                    onValueChange = { topicInput = it },
                    enabled = !isLocked,
                    placeholder = { Text("Məs: Kvadrat tənliklər və Viyet teoremi") },
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth().testTag("teacher_lesson_topic_input")
                )
            }
        }

        // Student Attendance List (Filtered strictly to selected group)
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically
        ) {
            val groupLabel = selectedGroup?.name?.let { " ($it)" } ?: ""
            Text(
                "Tələbələr$groupLabel — ${studentRecords.size} nəfər",
                style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold)
            )
            if (!isLocked && studentRecords.isNotEmpty()) {
                TextButton(onClick = {
                    studentRecords.forEachIndexed { i, item ->
                        studentRecords[i] = item.copy(present = 1, absenceReason = "unexcused")
                    }
                }) {
                    Text("Hamı iştirak edir")
                }
            }
        }

        if (studentRecords.isEmpty()) {
            Card(
                modifier = Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(12.dp),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.5f))
            ) {
                Row(modifier = Modifier.padding(16.dp), verticalAlignment = Alignment.CenterVertically) {
                    Icon(Icons.Default.PersonOff, contentDescription = null, tint = MaterialTheme.colorScheme.onSurfaceVariant)
                    Spacer(Modifier.width(10.dp))
                    Text(
                        "Bu qrupda tələbə yoxdur",
                        color = MaterialTheme.colorScheme.onSurfaceVariant,
                        style = MaterialTheme.typography.bodyMedium.copy(fontWeight = FontWeight.Medium)
                    )
                }
            }
        } else {
            studentRecords.forEachIndexed { index, item ->
                Card(
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(12.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                    elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)
                ) {
                    Column(modifier = Modifier.padding(12.dp)) {
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            Column(modifier = Modifier.weight(1f)) {
                                Text(item.fullName, style = MaterialTheme.typography.bodyMedium.copy(fontWeight = FontWeight.SemiBold))
                                val studentInList = teacherStudents.find { it.id == item.studentId }
                                val wpId = studentInList?.wpUserId ?: item.wpUserId
                                Text("WP User ID: ${wpId ?: "-"}", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                            }

                            Row {
                                FilterChip(
                                    selected = item.present == 1,
                                    onClick = { if (!isLocked) studentRecords[index] = item.copy(present = 1) },
                                    label = { Text("İştirak") },
                                    colors = FilterChipDefaults.filterChipColors(selectedContainerColor = Color(0xFFD1FAE5))
                                )
                                Spacer(Modifier.width(4.dp))
                                FilterChip(
                                    selected = item.present == 0,
                                    onClick = { if (!isLocked) studentRecords[index] = item.copy(present = 0) },
                                    label = { Text("Qaib") },
                                    colors = FilterChipDefaults.filterChipColors(selectedContainerColor = Color(0xFFFEE2E2))
                                )
                            }
                        }

                        // If marked absent, show excuse reason selector and explicit note input field
                        if (item.present == 0) {
                            Spacer(Modifier.height(8.dp))
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                Text("Qaib statusu: ", style = MaterialTheme.typography.bodySmall.copy(fontWeight = FontWeight.SemiBold))
                                Spacer(Modifier.width(4.dp))
                                FilterChip(
                                    selected = item.absenceReason == "excused",
                                    onClick = { if (!isLocked) studentRecords[index] = item.copy(absenceReason = "excused") },
                                    label = { Text("Üzürlü") },
                                    colors = FilterChipDefaults.filterChipColors(selectedContainerColor = Color(0xFFFEF3C7))
                                )
                                Spacer(Modifier.width(6.dp))
                                FilterChip(
                                    selected = item.absenceReason == "unexcused",
                                    onClick = { if (!isLocked) studentRecords[index] = item.copy(absenceReason = "unexcused") },
                                    label = { Text("Üzürsüz") },
                                    colors = FilterChipDefaults.filterChipColors(selectedContainerColor = Color(0xFFFEE2E2))
                                )
                            }

                            Spacer(Modifier.height(8.dp))
                            // Qeyd bölməsi (Explicit note field for absence/unexcused)
                            OutlinedTextField(
                                value = item.note,
                                onValueChange = { newNote ->
                                    if (!isLocked) {
                                        studentRecords[index] = item.copy(note = newNote)
                                    }
                                },
                                enabled = !isLocked,
                                label = {
                                    Text(
                                        if (item.absenceReason == "unexcused") "Üzürsüz səbəb qeydi" else "Üzürlü qaib qeydi",
                                        style = MaterialTheme.typography.bodySmall
                                    )
                                },
                                placeholder = {
                                    Text(
                                        if (item.absenceReason == "unexcused") "Məs: Səbəbsiz gəlmədi / Valideyn xəbərdar edildi" else "Məs: Həkim arayışı təqdim olundu"
                                    )
                                },
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .testTag("teacher_absence_note_${item.studentId}"),
                                singleLine = true,
                                trailingIcon = {
                                    if (item.note.isNotBlank() && !isLocked) {
                                        IconButton(onClick = { studentRecords[index] = item.copy(note = "") }) {
                                            Icon(Icons.Default.Clear, contentDescription = "Təmizlə", modifier = Modifier.size(16.dp))
                                        }
                                    }
                                }
                            )

                            // Sürətli təklif düymələri (Quick suggestion chips)
                            Row(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .horizontalScroll(rememberScrollState())
                                    .padding(top = 4.dp),
                                horizontalArrangement = Arrangement.spacedBy(4.dp)
                            ) {
                                val quickSuggestions = if (item.absenceReason == "unexcused") {
                                    listOf("Səbəbsiz gəlmədi", "Valideyn xəbərdar edildi", "Dərsdən yayındı", "Zəngə cavab vermədi")
                                } else {
                                    listOf("Xəstəlik arayışı var", "Ailə vəziyyəti ilə əlaqədar", "Rəsmi icazə alınıb")
                                }
                                quickSuggestions.forEach { suggestion ->
                                    AssistChip(
                                        onClick = {
                                            if (!isLocked) {
                                                studentRecords[index] = item.copy(note = suggestion)
                                            }
                                        },
                                        label = { Text(suggestion, style = MaterialTheme.typography.labelSmall) }
                                    )
                                }
                            }
                        }
                    }
                }
            }
        }

        // Save Button
        Button(
            onClick = {
                if (selectedGroupId != null && selectedSubjectId != null) {
                    if (topicInput.isBlank()) {
                        viewModel.showMessage("Zəhmət olmasa keçilən mövzunu daxil edin.", true)
                    } else {
                        viewModel.saveTeacherAttendance(
                            groupId = selectedGroupId!!,
                            subjectId = selectedSubjectId!!,
                            date = today,
                            hour = selectedHour,
                            topic = topicInput.trim(),
                            records = studentRecords.toList()
                        )
                    }
                }
            },
            enabled = !isLocked,
            shape = RoundedCornerShape(12.dp),
            modifier = Modifier.fillMaxWidth().height(50.dp).testTag("teacher_save_attendance_btn")
        ) {
            Icon(Icons.Default.Save, contentDescription = null)
            Spacer(Modifier.width(8.dp))
            Text("Yadda Saxla — $selectedHour-ci saat", fontSize = 16.sp, fontWeight = FontWeight.SemiBold)
        }
    }
}

// ===== TEACHER TAB 3: GRADES & LESSON HISTORY =====

@Composable
fun TeacherGradesAndHistoryTab(viewModel: JournalViewModel) {
    var subTab by remember { mutableStateOf(0) } // 0: Qiymətləndirmə, 1: Dərs Tarixçəsi
    val myGroups by viewModel.teacherGroups.collectAsState()
    val mySubjects by viewModel.teacherSubjects.collectAsState()
    val teacherStudents by viewModel.teacherStudents.collectAsState()

    var selectedGroupId by remember { mutableStateOf<Long?>(myGroups.firstOrNull()?.id) }
    val selectedGroup = myGroups.firstOrNull { it.id == selectedGroupId } ?: myGroups.firstOrNull()

    // Qrupun fənləri: Seçilmiş qrupa qoşulmuş fənlər (əgər boşdursa müəllimə təyin edilmiş bütün fənlərə fallback edir)
    val groupSubjects = remember(selectedGroup, mySubjects) {
        if (selectedGroup != null && selectedGroup.subjects.isNotEmpty()) {
            selectedGroup.subjects
        } else if (mySubjects.isNotEmpty()) {
            mySubjects
        } else {
            emptyList()
        }
    }

    var selectedSubjectId by remember { mutableStateOf<Long?>(groupSubjects.firstOrNull()?.id) }
    val today = remember { SimpleDateFormat("yyyy-MM-dd", Locale.getDefault()).format(Date()) }

    LaunchedEffect(myGroups) {
        if (selectedGroupId == null && myGroups.isNotEmpty()) selectedGroupId = myGroups.first().id
    }

    LaunchedEffect(selectedGroupId, groupSubjects) {
        if (groupSubjects.isNotEmpty()) {
            if (selectedSubjectId == null || groupSubjects.none { it.id == selectedSubjectId }) {
                selectedSubjectId = groupSubjects.first().id
            }
        } else {
            selectedSubjectId = null
        }
    }

    Column(modifier = Modifier.fillMaxSize().padding(16.dp)) {
        TabRow(selectedTabIndex = subTab) {
            Tab(selected = subTab == 0, onClick = { subTab = 0 }, text = { Text("Qiymətləndirmə") })
            Tab(selected = subTab == 1, onClick = { subTab = 1 }, text = { Text("Dərs Tarixçəsi") })
        }

        Spacer(Modifier.height(12.dp))

        when (subTab) {
            0 -> {
                // Grades Editor
                val gradesData by viewModel.teacherGradesData.collectAsState()
                val gradeRecords = remember { mutableStateListOf<GradeStudentItem>() }

                LaunchedEffect(selectedGroupId, selectedSubjectId) {
                    if (selectedGroupId != null && selectedSubjectId != null) {
                        viewModel.loadTeacherGrades(selectedGroupId!!, selectedSubjectId!!, today)
                    }
                }

                // Yalnız seçilmiş qrupun qiymətlərini qəbul et
                LaunchedEffect(gradesData, selectedGroupId) {
                    val data = gradesData
                    if (data != null && (data.groupId == null || data.groupId == selectedGroupId)) {
                        gradeRecords.clear()
                        val filteredRecords = if (selectedGroupId != null && teacherStudents.isNotEmpty()) {
                            val groupStudentIds = teacherStudents.filter {
                                it.groupId == selectedGroupId || (selectedGroup != null && it.groupName != null && it.groupName.equals(selectedGroup.name, ignoreCase = true))
                            }.map { it.id }.toSet()
                            data.records.filter { it.studentId in groupStudentIds }
                        } else {
                            data.records
                        }
                        val enrichedRecords = filteredRecords.map { r ->
                            val matched = teacherStudents.find { it.id == r.studentId }
                            if (matched != null) {
                                r.copy(wpUserId = matched.wpUserId ?: r.wpUserId)
                            } else r
                        }
                        gradeRecords.addAll(enrichedRecords)
                    }
                }

                // Fallback: Əgər serverdən hələ məlumat gəlməyibsə, yalnız seçilmiş qrupun tələbələrini göstər
                LaunchedEffect(selectedGroupId, teacherStudents, selectedGroup) {
                    if (selectedGroupId != null) {
                        val groupStudents = teacherStudents.filter {
                            it.groupId == selectedGroupId || (selectedGroup != null && it.groupName != null && it.groupName.equals(selectedGroup.name, ignoreCase = true))
                        }
                        if (gradeRecords.isEmpty() && groupStudents.isNotEmpty()) {
                            gradeRecords.clear()
                            gradeRecords.addAll(groupStudents.map { st ->
                                GradeStudentItem(
                                    studentId = st.id,
                                    firstName = st.firstName,
                                    lastName = st.lastName,
                                    wpUserId = st.wpUserId,
                                    grade = null,
                                    note = ""
                                )
                            })
                        }
                    }
                }

                Column(modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    Text("Qrup seçin (${myGroups.size}):", style = MaterialTheme.typography.labelSmall.copy(fontWeight = FontWeight.Bold))
                    Row(modifier = Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                        myGroups.forEach { g ->
                            FilterChip(
                                selected = (selectedGroupId == g.id),
                                onClick = {
                                    if (selectedGroupId != g.id) {
                                        selectedGroupId = g.id
                                        gradeRecords.clear()
                                        val nextSubjects = if (g.subjects.isNotEmpty()) g.subjects else mySubjects
                                        selectedSubjectId = nextSubjects.firstOrNull()?.id
                                    }
                                },
                                label = { Text(g.name) }
                            )
                        }
                    }

                    Text(
                        if (selectedGroup != null) "${selectedGroup.name} qrupunun fənləri:" else "Fənn seçin:",
                        style = MaterialTheme.typography.labelSmall.copy(fontWeight = FontWeight.Bold)
                    )
                    if (groupSubjects.isEmpty()) {
                        Surface(
                            color = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.5f),
                            shape = RoundedCornerShape(8.dp),
                            modifier = Modifier.fillMaxWidth().padding(vertical = 4.dp)
                        ) {
                            Row(modifier = Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
                                Icon(Icons.Default.Info, contentDescription = null, tint = MaterialTheme.colorScheme.error, modifier = Modifier.size(18.dp))
                                Spacer(Modifier.width(8.dp))
                                Text(
                                    "Bu qrupa fənn qoşulmayıb",
                                    style = MaterialTheme.typography.bodyMedium.copy(fontWeight = FontWeight.Medium),
                                    color = MaterialTheme.colorScheme.onSurfaceVariant
                                )
                            }
                        }
                    } else {
                        Row(modifier = Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                            groupSubjects.forEach { s ->
                                FilterChip(selected = (selectedSubjectId == s.id), onClick = { selectedSubjectId = s.id }, label = { Text(s.name) })
                            }
                        }
                    }

                    val groupLabel = selectedGroup?.name?.let { " ($it)" } ?: ""
                    Text(
                        "Tələbələr$groupLabel — ${gradeRecords.size} nəfər",
                        style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold)
                    )

                    val isLocked = gradesData?.isLocked == true
                    if (isLocked) {
                        Text("Bu gün üçün qiymətlər saxlanılıb və kilidlənib.", color = MaterialTheme.colorScheme.tertiary, style = MaterialTheme.typography.bodySmall)
                    }

                    if (gradeRecords.isEmpty()) {
                        Card(
                            modifier = Modifier.fillMaxWidth(),
                            shape = RoundedCornerShape(12.dp),
                            colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.5f))
                        ) {
                            Row(modifier = Modifier.padding(16.dp), verticalAlignment = Alignment.CenterVertically) {
                                Icon(Icons.Default.PersonOff, contentDescription = null, tint = MaterialTheme.colorScheme.onSurfaceVariant)
                                Spacer(Modifier.width(10.dp))
                                Text(
                                    "Bu qrupda tələbə yoxdur",
                                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                                    style = MaterialTheme.typography.bodyMedium.copy(fontWeight = FontWeight.Medium)
                                )
                            }
                        }
                    }

                    gradeRecords.forEachIndexed { index, item ->
                        var gradeText by remember(item.grade) { mutableStateOf(item.grade?.toString() ?: "") }
                        Card(modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(10.dp)) {
                            Row(
                                modifier = Modifier.padding(12.dp).fillMaxWidth(),
                                horizontalArrangement = Arrangement.SpaceBetween,
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                Column(modifier = Modifier.weight(1f)) {
                                    Text(item.fullName, style = MaterialTheme.typography.bodyMedium.copy(fontWeight = FontWeight.SemiBold))
                                    val studentInList = teacherStudents.find { it.id == item.studentId }
                                    val wpId = studentInList?.wpUserId ?: item.wpUserId
                                    Text("WP User ID: ${wpId ?: "-"}", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                }
                                OutlinedTextField(
                                    value = gradeText,
                                    onValueChange = {
                                        gradeText = it
                                        gradeRecords[index] = item.copy(grade = it.toDoubleOrNull())
                                    },
                                    enabled = !isLocked,
                                    placeholder = { Text("0-100") },
                                    singleLine = true,
                                    modifier = Modifier.width(90.dp)
                                )
                            }
                        }
                    }

                    Button(
                        onClick = {
                            if (selectedGroupId != null && selectedSubjectId != null) {
                                viewModel.saveTeacherGrades(selectedGroupId!!, selectedSubjectId!!, today, gradeRecords.toList())
                            }
                        },
                        enabled = !isLocked,
                        shape = RoundedCornerShape(12.dp),
                        modifier = Modifier.fillMaxWidth().height(48.dp).testTag("teacher_save_grades_btn")
                    ) {
                        Icon(Icons.Default.Save, contentDescription = null)
                        Spacer(Modifier.width(8.dp))
                        Text("Qiymətləri Yadda Saxla")
                    }
                }
            }
            1 -> {
                // Lesson History
                val topics by viewModel.teacherLessonTopics.collectAsState()
                if (topics.isEmpty()) {
                    Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                        Text("Dərs tarixçəsi tapılmadı.", color = MaterialTheme.colorScheme.onSurfaceVariant)
                    }
                } else {
                    LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        items(topics, key = { it.id }) { t ->
                            Card(modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(12.dp)) {
                                Column(modifier = Modifier.padding(14.dp)) {
                                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                                        Text("${t.groupName} • ${t.subjectName}", style = MaterialTheme.typography.labelMedium.copy(fontWeight = FontWeight.Bold), color = MaterialTheme.colorScheme.primary)
                                        Text("${t.lessonDate} (${t.lessonHour}-ci saat)", style = MaterialTheme.typography.labelSmall)
                                    }
                                    Spacer(Modifier.height(6.dp))
                                    Text("Keçilən mövzu: ${t.topic ?: "Mövzu daxil edilməyib"}", style = MaterialTheme.typography.bodyMedium)
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}

// ===== TEACHER TAB 4: PROFILE & LOGOUT =====

@Composable
fun TeacherProfileTab(viewModel: JournalViewModel) {
    val user by viewModel.currentUser.collectAsState()
    val serverUrl by viewModel.serverUrl.collectAsState()
    val isDemoMode by viewModel.isDemoMode.collectAsState()

    Column(
        modifier = Modifier
            .fillMaxSize()
            .verticalScroll(rememberScrollState())
            .padding(20.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp)
    ) {
        Card(
            modifier = Modifier.fillMaxWidth(),
            shape = RoundedCornerShape(16.dp),
            colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface)
        ) {
            Column(modifier = Modifier.padding(16.dp)) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Box(
                        modifier = Modifier.size(56.dp).clip(CircleShape).background(MaterialTheme.colorScheme.primaryContainer),
                        contentAlignment = Alignment.Center
                    ) {
                        Icon(Icons.Default.School, contentDescription = null, tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(32.dp))
                    }
                    Spacer(Modifier.width(16.dp))
                    Column {
                        Text(user?.displayName ?: "Müəllim", style = MaterialTheme.typography.titleLarge.copy(fontWeight = FontWeight.Bold))
                        Text("Rol: Müəllim", style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.primary)
                        Text("Giriş kodu: ${user?.username}", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    }
                }
            }
        }

        Card(modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(16.dp)) {
            Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                Text("Rejim: Canlı WordPress Serveri", style = MaterialTheme.typography.bodyMedium)
                Text("Server: $serverUrl", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                Text("Versiya: Elektron Jurnal 1.0 (Mobil API v1.0.0)", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
        }

        Button(
            onClick = { viewModel.logout() },
            colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.error),
            shape = RoundedCornerShape(12.dp),
            modifier = Modifier.fillMaxWidth().height(48.dp).testTag("teacher_logout_btn")
        ) {
            Icon(Icons.Default.Logout, contentDescription = null)
            Spacer(Modifier.width(8.dp))
            Text("Sistemdən Çıxış")
        }
    }
}

