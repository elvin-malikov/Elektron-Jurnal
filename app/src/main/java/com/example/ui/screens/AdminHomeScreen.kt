package com.example.ui.screens

import androidx.compose.animation.AnimatedVisibility
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.data.model.*
import com.example.ui.components.*
import com.example.ui.viewmodel.JournalViewModel
import java.text.SimpleDateFormat
import java.util.*

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun AdminHomeScreen(viewModel: JournalViewModel) {
    var selectedTab by remember { mutableStateOf(0) }

    // Dialog state
    var showCreateTeacher by remember { mutableStateOf(false) }
    var teacherToEdit by remember { mutableStateOf<Teacher?>(null) }
    var teacherToAssignGroups by remember { mutableStateOf<Teacher?>(null) }
    var teacherToAssignSubjects by remember { mutableStateOf<Teacher?>(null) }
    var showCreateGroup by remember { mutableStateOf(false) }
    var showCreateStudent by remember { mutableStateOf(false) }
    var showCreateSubject by remember { mutableStateOf(false) }

    val user by viewModel.currentUser.collectAsState()
    val isDemoMode by viewModel.isDemoMode.collectAsState()

    Scaffold(
        topBar = {
            TopAppBar(
                title = {
                    Column {
                        Text(
                            text = "Elektron Jurnal",
                            style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold)
                        )
                        Text(
                            text = "Administrator: ${user?.displayName ?: "Admin"}",
                            style = MaterialTheme.typography.bodySmall,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                    }
                },
                actions = {
                    IconButton(onClick = { viewModel.loadAdminData() }, modifier = Modifier.testTag("admin_refresh_btn")) {
                        Icon(Icons.Default.Refresh, contentDescription = "Yenilə")
                    }
                    IconButton(onClick = { selectedTab = 5 }, modifier = Modifier.testTag("admin_top_profile_btn")) {
                        Icon(
                            Icons.Default.AccountCircle,
                            contentDescription = "Profil və Çıxış",
                            tint = if (selectedTab == 5) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.onSurface
                        )
                    }
                },
                colors = TopAppBarDefaults.topAppBarColors(containerColor = MaterialTheme.colorScheme.surface)
            )
        },
        bottomBar = {
            NavigationBar(
                modifier = Modifier.testTag("admin_bottom_nav"),
                containerColor = MaterialTheme.colorScheme.surface,
                windowInsets = WindowInsets.navigationBars
            ) {
                NavigationBarItem(
                    selected = selectedTab == 0,
                    onClick = { selectedTab = 0 },
                    icon = { Icon(Icons.Default.Dashboard, contentDescription = "İcmal") },
                    label = { Text("İcmal") },
                    modifier = Modifier.testTag("nav_tab_dashboard")
                )
                NavigationBarItem(
                    selected = selectedTab == 1,
                    onClick = { selectedTab = 1 },
                    icon = { Icon(Icons.Default.School, contentDescription = "Müəllimlər") },
                    label = { Text("Müəllimlər") },
                    modifier = Modifier.testTag("nav_tab_teachers")
                )
                NavigationBarItem(
                    selected = selectedTab == 2,
                    onClick = { selectedTab = 2 },
                    icon = { Icon(Icons.Default.Groups, contentDescription = "Qruplar") },
                    label = { Text("Qruplar") },
                    modifier = Modifier.testTag("nav_tab_groups")
                )
                NavigationBarItem(
                    selected = selectedTab == 3,
                    onClick = { selectedTab = 3 },
                    icon = { Icon(Icons.Default.MenuBook, contentDescription = "Jurnal") },
                    label = { Text("Jurnal") },
                    modifier = Modifier.testTag("nav_tab_journal")
                )
                NavigationBarItem(
                    selected = selectedTab == 4,
                    onClick = { selectedTab = 4 },
                    icon = { Icon(Icons.Default.Assessment, contentDescription = "Hesabatlar") },
                    label = { Text("Hesabatlar") },
                    modifier = Modifier.testTag("nav_tab_reports")
                )
            }
        }
    ) { innerPadding ->
        Box(modifier = Modifier.fillMaxSize().padding(innerPadding)) {
            when (selectedTab) {
                0 -> AdminDashboardTab(viewModel)
                1 -> AdminTeachersTab(
                    viewModel = viewModel,
                    onCreateTeacher = { showCreateTeacher = true },
                    onEditTeacher = { teacherToEdit = it },
                    onAssignGroups = { teacherToAssignGroups = it },
                    onAssignSubjects = { teacherToAssignSubjects = it }
                )
                2 -> AdminGroupsAndStudentsTab(
                    viewModel = viewModel,
                    onCreateGroup = { showCreateGroup = true },
                    onCreateStudent = { showCreateStudent = true },
                    onCreateSubject = { showCreateSubject = true }
                )
                3 -> AdminJournalTab(viewModel)
                4 -> AdminReportsTab(viewModel)
                5 -> AdminProfileTab(viewModel)
            }
        }
    }

    // Dialogs
    val teachers by viewModel.teachersList.collectAsState()
    val groups by viewModel.groupsList.collectAsState()
    val subjects by viewModel.subjectsList.collectAsState()

    if (showCreateTeacher) {
        CreateTeacherDialog(
            onDismiss = { showCreateTeacher = false },
            onConfirm = { name, code, pass ->
                viewModel.createTeacher(name, code, pass)
                showCreateTeacher = false
            }
        )
    }

    teacherToEdit?.let { t ->
        EditTeacherDialog(
            teacher = t,
            onDismiss = { teacherToEdit = null },
            onConfirm = { id, name, pass, active ->
                viewModel.updateTeacher(id, name, pass, active)
                teacherToEdit = null
            }
        )
    }

    teacherToAssignGroups?.let { t ->
        AssignTeacherGroupsDialog(
            teacher = t,
            allGroups = groups,
            onDismiss = { teacherToAssignGroups = null },
            onConfirm = { teacherId, groupIds ->
                viewModel.assignTeacherGroups(teacherId, groupIds)
                teacherToAssignGroups = null
            }
        )
    }

    teacherToAssignSubjects?.let { t ->
        AssignTeacherSubjectsDialog(
            teacher = t,
            allSubjects = subjects,
            onDismiss = { teacherToAssignSubjects = null },
            onConfirm = { teacherId, subjectIds ->
                viewModel.assignTeacherSubjects(teacherId, subjectIds)
                teacherToAssignSubjects = null
            }
        )
    }

    if (showCreateGroup) {
        CreateGroupDialog(
            teachers = teachers,
            subjects = subjects,
            onDismiss = { showCreateGroup = false },
            onConfirm = { name, year, tid, sids ->
                viewModel.createGroup(name, year, tid, sids)
                showCreateGroup = false
            }
        )
    }

    if (showCreateStudent) {
        CreateStudentDialog(
            groups = groups,
            onDismiss = { showCreateStudent = false },
            onConfirm = { first, last, father, phone, code, note, gid ->
                viewModel.createStudent(first, last, father, phone, code, note, gid)
                showCreateStudent = false
            }
        )
    }

    if (showCreateSubject) {
        CreateSubjectDialog(
            onDismiss = { showCreateSubject = false },
            onConfirm = { name ->
                viewModel.createSubject(name)
                showCreateSubject = false
            }
        )
    }
}

// ===== TAB 0: DASHBOARD =====

@Composable
fun AdminDashboardTab(viewModel: JournalViewModel) {
    val stats by viewModel.adminDashboard.collectAsState()

    Column(
        modifier = Modifier
            .fillMaxSize()
            .verticalScroll(rememberScrollState())
            .padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp)
    ) {
        Text(
            text = "Ümumi Statistika",
            style = MaterialTheme.typography.titleLarge.copy(fontWeight = FontWeight.Bold),
            color = MaterialTheme.colorScheme.primary
        )

        // KPI Grid
        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
            KpiCard(
                title = "Müəllimlər",
                value = "${stats?.teachersCount ?: 0}",
                subtitle = "${stats?.activeTeachersCount ?: 0} aktiv",
                icon = Icons.Default.School,
                color = MaterialTheme.colorScheme.primary,
                modifier = Modifier.weight(1f)
            )
            KpiCard(
                title = "Qruplar",
                value = "${stats?.groupsCount ?: 0}",
                subtitle = "Tədris qrupu",
                icon = Icons.Default.Groups,
                color = MaterialTheme.colorScheme.secondary,
                modifier = Modifier.weight(1f)
            )
        }

        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(12.dp)) {
            KpiCard(
                title = "Tələbələr",
                value = "${stats?.studentsCount ?: 0}",
                subtitle = "Ümumi qeydiyyat",
                icon = Icons.Default.Person,
                color = MaterialTheme.colorScheme.tertiary,
                modifier = Modifier.weight(1f)
            )
            KpiCard(
                title = "Fənlər",
                value = "${stats?.subjectsCount ?: 0}",
                subtitle = "Tədris fənni",
                icon = Icons.Default.MenuBook,
                color = Color(0xFF059669),
                modifier = Modifier.weight(1f)
            )
        }

        // Today's summary
        Card(
            modifier = Modifier.fillMaxWidth(),
            shape = RoundedCornerShape(16.dp),
            colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.5f))
        ) {
            Row(
                modifier = Modifier.padding(16.dp),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.SpaceBetween
            ) {
                Column {
                    Text("Bugünkü Dərslər & Davamiyyət", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))
                    Spacer(Modifier.height(4.dp))
                    Text(
                        "${stats?.lessonsToday ?: 0} dərs keçirilib | ${stats?.attendanceToday ?: 0} davamiyyət qeydi",
                        style = MaterialTheme.typography.bodyMedium,
                        color = MaterialTheme.colorScheme.onPrimaryContainer
                    )
                }
                Icon(Icons.Default.Today, contentDescription = null, tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(36.dp))
            }
        }

        // Recent lessons & topics
        Text("Son Dərslər və Mövzular", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))
        val activities = stats?.recentActivities ?: emptyList()
        if (activities.isEmpty()) {
            Card(
                modifier = Modifier.fillMaxWidth(),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.5f))
            ) {
                Text(
                    "Hələlik dərs mövzusu qeyd edilməyib.",
                    modifier = Modifier.padding(16.dp),
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        } else {
            activities.forEach { act ->
                Card(
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(12.dp)
                ) {
                    Column(modifier = Modifier.padding(14.dp)) {
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween
                        ) {
                            Text(
                                "${act.groupName ?: "Qrup"} • ${act.subjectName ?: "Fənn"}",
                                style = MaterialTheme.typography.labelMedium.copy(fontWeight = FontWeight.Bold),
                                color = MaterialTheme.colorScheme.primary
                            )
                            Text(
                                "${act.lessonDate} (${act.lessonHour}-ci saat)",
                                style = MaterialTheme.typography.labelSmall,
                                color = MaterialTheme.colorScheme.onSurfaceVariant
                            )
                        }
                        Spacer(Modifier.height(6.dp))
                        Text(
                            text = "Mövzu: ${act.topic ?: "Mövzu qeyd edilməyib"}",
                            style = MaterialTheme.typography.bodyMedium.copy(fontWeight = FontWeight.Medium)
                        )
                    }
                }
            }
        }
    }
}

@Composable
fun KpiCard(
    title: String,
    value: String,
    subtitle: String,
    icon: ImageVector,
    color: Color,
    modifier: Modifier = Modifier
) {
    Card(
        modifier = modifier,
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        elevation = CardDefaults.cardElevation(defaultElevation = 2.dp)
    ) {
        Column(modifier = Modifier.padding(16.dp)) {
            Box(
                modifier = Modifier
                    .size(40.dp)
                    .clip(CircleShape)
                    .background(color.copy(alpha = 0.15f)),
                contentAlignment = Alignment.Center
            ) {
                Icon(icon, contentDescription = null, tint = color, modifier = Modifier.size(24.dp))
            }
            Spacer(Modifier.height(12.dp))
            Text(value, style = MaterialTheme.typography.headlineMedium.copy(fontWeight = FontWeight.Bold), color = color)
            Text(title, style = MaterialTheme.typography.titleSmall.copy(fontWeight = FontWeight.SemiBold))
            Text(subtitle, style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
        }
    }
}

// ===== TAB 1: TEACHERS =====

@Composable
fun AdminTeachersTab(
    viewModel: JournalViewModel,
    onCreateTeacher: () -> Unit,
    onEditTeacher: (Teacher) -> Unit,
    onAssignGroups: (Teacher) -> Unit,
    onAssignSubjects: (Teacher) -> Unit
) {
    val teachers by viewModel.teachersList.collectAsState()
    var searchQuery by remember { mutableStateOf("") }

    val filteredTeachers = remember(teachers, searchQuery) {
        if (searchQuery.isBlank()) teachers
        else teachers.filter {
            it.name.contains(searchQuery, ignoreCase = true) || it.code.contains(searchQuery, ignoreCase = true)
        }
    }

    Box(modifier = Modifier.fillMaxSize()) {
        Column(modifier = Modifier.fillMaxSize().padding(16.dp)) {
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically
            ) {
                Text(
                    text = "Müəllimlərin İdarəsi (${teachers.size})",
                    style = MaterialTheme.typography.titleLarge.copy(fontWeight = FontWeight.Bold)
                )
                Button(
                    onClick = onCreateTeacher,
                    shape = RoundedCornerShape(10.dp),
                    modifier = Modifier.testTag("add_teacher_btn")
                ) {
                    Icon(Icons.Default.PersonAdd, contentDescription = null, modifier = Modifier.size(18.dp))
                    Spacer(Modifier.width(6.dp))
                    Text("Yeni")
                }
            }

            Spacer(Modifier.height(12.dp))

            OutlinedTextField(
                value = searchQuery,
                onValueChange = { searchQuery = it },
                placeholder = { Text("Müəllim axtar (ad və ya kod)...") },
                leadingIcon = { Icon(Icons.Default.Search, contentDescription = null) },
                singleLine = true,
                modifier = Modifier.fillMaxWidth(),
                shape = RoundedCornerShape(12.dp)
            )

            Spacer(Modifier.height(12.dp))

            if (filteredTeachers.isEmpty()) {
                Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                    Text("Müəllim tapılmadı.", color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
            } else {
                LazyColumn(
                    verticalArrangement = Arrangement.spacedBy(10.dp),
                    modifier = Modifier.fillMaxSize()
                ) {
                    items(filteredTeachers, key = { it.id }) { teacher ->
                        TeacherCard(
                            teacher = teacher,
                            onEdit = { onEditTeacher(teacher) },
                            onAssignGroups = { onAssignGroups(teacher) },
                            onAssignSubjects = { onAssignSubjects(teacher) },
                            onDelete = { viewModel.deleteTeacher(teacher.id) }
                        )
                    }
                }
            }
        }
    }
}

@Composable
fun TeacherCard(
    teacher: Teacher,
    onEdit: () -> Unit,
    onAssignGroups: () -> Unit,
    onAssignSubjects: () -> Unit,
    onDelete: () -> Unit
) {
    var showMenu by remember { mutableStateOf(false) }

    Card(
        modifier = Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(14.dp),
        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.5.dp)
    ) {
        Column(modifier = Modifier.padding(14.dp)) {
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically
            ) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Box(
                        modifier = Modifier
                            .size(44.dp)
                            .clip(CircleShape)
                            .background(if (teacher.active) MaterialTheme.colorScheme.primaryContainer else MaterialTheme.colorScheme.errorContainer),
                        contentAlignment = Alignment.Center
                    ) {
                        Text(
                            text = teacher.name.take(1).uppercase(),
                            style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold),
                            color = if (teacher.active) MaterialTheme.colorScheme.primary else MaterialTheme.colorScheme.error
                        )
                    }
                    Spacer(Modifier.width(12.dp))
                    Column {
                        Text(teacher.name, style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.SemiBold))
                        Text("Kod: ${teacher.code}", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    }
                }

                Row(verticalAlignment = Alignment.CenterVertically) {
                    Surface(
                        shape = RoundedCornerShape(6.dp),
                        color = if (teacher.active) Color(0xFFD1FAE5) else Color(0xFFFEE2E2)
                    ) {
                        Text(
                            text = if (teacher.active) "Aktiv" else "Deaktiv",
                            color = if (teacher.active) Color(0xFF047857) else Color(0xFFB91C1C),
                            style = MaterialTheme.typography.labelSmall.copy(fontWeight = FontWeight.Bold),
                            modifier = Modifier.padding(horizontal = 8.dp, vertical = 4.dp)
                        )
                    }
                    Box {
                        IconButton(onClick = { showMenu = true }) {
                            Icon(Icons.Default.MoreVert, contentDescription = "Əməliyyatlar")
                        }
                        DropdownMenu(expanded = showMenu, onDismissRequest = { showMenu = false }) {
                            DropdownMenuItem(
                                text = { Text("Məlumatları Redaktə Et") },
                                onClick = { showMenu = false; onEdit() },
                                leadingIcon = { Icon(Icons.Default.Edit, contentDescription = null) }
                            )
                            DropdownMenuItem(
                                text = { Text("Qrup Təyin Et") },
                                onClick = { showMenu = false; onAssignGroups() },
                                leadingIcon = { Icon(Icons.Default.GroupAdd, contentDescription = null) }
                            )
                            DropdownMenuItem(
                                text = { Text("Fənn Təyin Et") },
                                onClick = { showMenu = false; onAssignSubjects() },
                                leadingIcon = { Icon(Icons.Default.BookmarkAdd, contentDescription = null) }
                            )
                            Divider()
                            DropdownMenuItem(
                                text = { Text("Müəllimi Sil", color = MaterialTheme.colorScheme.error) },
                                onClick = { showMenu = false; onDelete() },
                                leadingIcon = { Icon(Icons.Default.Delete, contentDescription = null, tint = MaterialTheme.colorScheme.error) }
                            )
                        }
                    }
                }
            }

            Spacer(Modifier.height(10.dp))

            // Badges row
            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                AssistChip(
                    onClick = onAssignGroups,
                    label = { Text("${teacher.groupsCount} qrup təyin edilib") },
                    leadingIcon = { Icon(Icons.Default.Groups, contentDescription = null, modifier = Modifier.size(16.dp)) }
                )
                AssistChip(
                    onClick = onAssignSubjects,
                    label = { Text("${teacher.subjectsCount} fənn təyin edilib") },
                    leadingIcon = { Icon(Icons.Default.MenuBook, contentDescription = null, modifier = Modifier.size(16.dp)) }
                )
            }

            if (teacher.groups.isNotEmpty()) {
                Spacer(Modifier.height(6.dp))
                Row(
                    modifier = Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()),
                    horizontalArrangement = Arrangement.spacedBy(4.dp)
                ) {
                    teacher.groups.forEach { g ->
                        Surface(
                            color = MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.5f),
                            shape = RoundedCornerShape(6.dp)
                        ) {
                            Text(
                                "Qrup: ${g.name}",
                                modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp),
                                style = MaterialTheme.typography.labelSmall
                            )
                        }
                    }
                }
            }

            if (teacher.subjects.isNotEmpty()) {
                Spacer(Modifier.height(4.dp))
                Row(
                    modifier = Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()),
                    horizontalArrangement = Arrangement.spacedBy(4.dp)
                ) {
                    teacher.subjects.forEach { s ->
                        Surface(
                            color = MaterialTheme.colorScheme.secondaryContainer.copy(alpha = 0.5f),
                            shape = RoundedCornerShape(6.dp)
                        ) {
                            Text(
                                s.name,
                                modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp),
                                style = MaterialTheme.typography.labelSmall
                            )
                        }
                    }
                }
            }
        }
    }
}

// ===== TAB 2: GROUPS, STUDENTS & SUBJECTS =====

@Composable
fun AdminGroupsAndStudentsTab(
    viewModel: JournalViewModel,
    onCreateGroup: () -> Unit,
    onCreateStudent: () -> Unit,
    onCreateSubject: () -> Unit
) {
    var subTab by remember { mutableStateOf(0) } // 0: Groups, 1: Students, 2: Subjects
    val groups by viewModel.groupsList.collectAsState()
    val students by viewModel.studentsList.collectAsState()
    val subjects by viewModel.subjectsList.collectAsState()

    Column(modifier = Modifier.fillMaxSize().padding(16.dp)) {
        TabRow(selectedTabIndex = subTab) {
            Tab(selected = subTab == 0, onClick = { subTab = 0 }, text = { Text("Qruplar (${groups.size})") })
            Tab(selected = subTab == 1, onClick = { subTab = 1 }, text = { Text("Tələbələr (${students.size})") })
            Tab(selected = subTab == 2, onClick = { subTab = 2 }, text = { Text("Fənlər (${subjects.size})") })
        }

        Spacer(Modifier.height(12.dp))

        when (subTab) {
            0 -> {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Text("Tədris Qrupları", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))
                    Button(onClick = onCreateGroup, shape = RoundedCornerShape(10.dp)) {
                        Icon(Icons.Default.Add, contentDescription = null, modifier = Modifier.size(18.dp))
                        Spacer(Modifier.width(4.dp))
                        Text("Yeni Qrup")
                    }
                }
                Spacer(Modifier.height(8.dp))
                LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    items(groups, key = { it.id }) { g ->
                        Card(modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(12.dp)) {
                            Row(
                                modifier = Modifier.padding(14.dp).fillMaxWidth(),
                                horizontalArrangement = Arrangement.SpaceBetween,
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                Column {
                                    Text(g.name, style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))
                                    Text("Rəhbər: ${g.teacherName ?: "Təyin edilməyib"}", style = MaterialTheme.typography.bodySmall)
                                    Text("${g.studentsCount} tələbə • ${g.subjects.size} fənn", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                }
                                IconButton(onClick = { viewModel.deleteGroup(g.id) }) {
                                    Icon(Icons.Default.Delete, contentDescription = "Sil", tint = MaterialTheme.colorScheme.error)
                                }
                            }
                        }
                    }
                }
            }
            1 -> {
                var search by remember { mutableStateOf("") }
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Text("Tələbə Siyahısı", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))
                    Button(onClick = onCreateStudent, shape = RoundedCornerShape(10.dp)) {
                        Icon(Icons.Default.PersonAdd, contentDescription = null, modifier = Modifier.size(18.dp))
                        Spacer(Modifier.width(4.dp))
                        Text("Yeni Tələbə")
                    }
                }
                Spacer(Modifier.height(8.dp))
                OutlinedTextField(
                    value = search,
                    onValueChange = { search = it },
                    placeholder = { Text("Tələbə axtar (ad, kod, tel)...") },
                    leadingIcon = { Icon(Icons.Default.Search, contentDescription = null) },
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(12.dp)
                )
                Spacer(Modifier.height(8.dp))
                val filteredStudents = students.filter {
                    search.isBlank() || it.fullName.contains(search, ignoreCase = true) || it.studentCode?.contains(search, ignoreCase = true) == true
                }
                LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    items(filteredStudents, key = { it.id }) { st ->
                        Card(modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(12.dp)) {
                            Row(
                                modifier = Modifier.padding(12.dp).fillMaxWidth(),
                                horizontalArrangement = Arrangement.SpaceBetween,
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                Column {
                                    Text(st.fullName, style = MaterialTheme.typography.titleSmall.copy(fontWeight = FontWeight.Bold))
                                    Text("Qrup: ${st.groupName ?: "Təyinatsız"} • WP User ID: ${st.wpUserId ?: "-"}", style = MaterialTheme.typography.bodySmall)
                                    if (!st.phone.isNullOrBlank()) {
                                        Text("Tel: ${st.phone}", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                    }
                                }
                                IconButton(onClick = { viewModel.deleteStudent(st.id) }) {
                                    Icon(Icons.Default.Delete, contentDescription = "Sil", tint = MaterialTheme.colorScheme.error)
                                }
                            }
                        }
                    }
                }
            }
            2 -> {
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Text("Tədris Fənləri", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))
                    Button(onClick = onCreateSubject, shape = RoundedCornerShape(10.dp)) {
                        Icon(Icons.Default.Add, contentDescription = null, modifier = Modifier.size(18.dp))
                        Spacer(Modifier.width(4.dp))
                        Text("Yeni Fənn")
                    }
                }
                Spacer(Modifier.height(8.dp))
                LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    items(subjects, key = { it.id }) { s ->
                        Card(modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(12.dp)) {
                            Row(
                                modifier = Modifier.padding(14.dp).fillMaxWidth(),
                                horizontalArrangement = Arrangement.SpaceBetween,
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                Row(verticalAlignment = Alignment.CenterVertically) {
                                    Icon(Icons.Default.Bookmark, contentDescription = null, tint = MaterialTheme.colorScheme.primary)
                                    Spacer(Modifier.width(10.dp))
                                    Text(s.name, style = MaterialTheme.typography.titleMedium)
                                }
                                IconButton(onClick = { viewModel.deleteSubject(s.id) }) {
                                    Icon(Icons.Default.Delete, contentDescription = "Sil", tint = MaterialTheme.colorScheme.error)
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}

// ===== TAB 3: JOURNAL (ATTENDANCE, TOPICS, GRADES) =====

@Composable
fun AdminJournalTab(viewModel: JournalViewModel) {
    var journalSection by remember { mutableStateOf(0) } // 0: Attendance, 1: Topics, 2: Grades

    val groups by viewModel.groupsList.collectAsState()
    val subjects by viewModel.subjectsList.collectAsState()

    var selectedGroupId by remember { mutableStateOf<Long?>(groups.firstOrNull()?.id) }
    var selectedSubjectId by remember { mutableStateOf<Long?>(subjects.firstOrNull()?.id) }
    var selectedHour by remember { mutableStateOf(1) }
    var selectedDate by remember {
        mutableStateOf(SimpleDateFormat("yyyy-MM-dd", Locale.getDefault()).format(Date()))
    }

    LaunchedEffect(groups, subjects) {
        if (selectedGroupId == null && groups.isNotEmpty()) selectedGroupId = groups.first().id
        if (selectedSubjectId == null && subjects.isNotEmpty()) selectedSubjectId = subjects.first().id
    }

    Column(modifier = Modifier.fillMaxSize().padding(16.dp)) {
        TabRow(selectedTabIndex = journalSection) {
            Tab(selected = journalSection == 0, onClick = { journalSection = 0 }, text = { Text("Davamiyyət") })
            Tab(selected = journalSection == 1, onClick = { journalSection = 1 }, text = { Text("Mövzular") })
            Tab(selected = journalSection == 2, onClick = { journalSection = 2 }, text = { Text("Qiymətlər") })
        }

        Spacer(Modifier.height(10.dp))

        // Date Selector Bar
        Card(
            modifier = Modifier.fillMaxWidth(),
            shape = RoundedCornerShape(10.dp),
            colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.5f))
        ) {
            Row(
                modifier = Modifier.fillMaxWidth().padding(horizontal = 8.dp, vertical = 4.dp),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically
            ) {
                IconButton(onClick = {
                    try {
                        val cal = java.util.Calendar.getInstance().apply {
                            time = java.text.SimpleDateFormat("yyyy-MM-dd", java.util.Locale.getDefault()).parse(selectedDate) ?: java.util.Date()
                            add(java.util.Calendar.DAY_OF_YEAR, -1)
                        }
                        selectedDate = java.text.SimpleDateFormat("yyyy-MM-dd", java.util.Locale.getDefault()).format(cal.time)
                    } catch (_: Exception) {}
                }) {
                    Icon(Icons.Default.ChevronLeft, contentDescription = "Əvvəlki gün")
                }

                Row(verticalAlignment = Alignment.CenterVertically) {
                    Icon(Icons.Default.Today, contentDescription = null, modifier = Modifier.size(18.dp), tint = MaterialTheme.colorScheme.primary)
                    Spacer(Modifier.width(6.dp))
                    Text(
                        selectedDate,
                        style = MaterialTheme.typography.titleSmall.copy(fontWeight = FontWeight.Bold)
                    )
                }

                Row(verticalAlignment = Alignment.CenterVertically) {
                    IconButton(onClick = {
                        try {
                            val cal = java.util.Calendar.getInstance().apply {
                                time = java.text.SimpleDateFormat("yyyy-MM-dd", java.util.Locale.getDefault()).parse(selectedDate) ?: java.util.Date()
                                add(java.util.Calendar.DAY_OF_YEAR, 1)
                            }
                            selectedDate = java.text.SimpleDateFormat("yyyy-MM-dd", java.util.Locale.getDefault()).format(cal.time)
                        } catch (_: Exception) {}
                    }) {
                        Icon(Icons.Default.ChevronRight, contentDescription = "Növbəti gün")
                    }
                    TextButton(onClick = {
                        selectedDate = java.text.SimpleDateFormat("yyyy-MM-dd", java.util.Locale.getDefault()).format(java.util.Date())
                    }) {
                        Text("Bu gün", style = MaterialTheme.typography.labelSmall)
                    }
                }
            }
        }

        Spacer(Modifier.height(10.dp))

        when (journalSection) {
            0 -> {
                // Attendance Editor
                AdminAttendanceSection(
                    viewModel = viewModel,
                    groups = groups,
                    subjects = subjects,
                    selectedGroupId = selectedGroupId,
                    selectedSubjectId = selectedSubjectId,
                    selectedDate = selectedDate,
                    selectedHour = selectedHour,
                    onGroupChanged = { selectedGroupId = it },
                    onSubjectChanged = { selectedSubjectId = it },
                    onHourChanged = { selectedHour = it }
                )
            }
            1 -> {
                // Lesson Topics History
                val topics by viewModel.lessonTopicsList.collectAsState()
                var searchTopic by remember { mutableStateOf("") }

                OutlinedTextField(
                    value = searchTopic,
                    onValueChange = { searchTopic = it },
                    placeholder = { Text("Keçilən mövzu üzrə axtarış...") },
                    leadingIcon = { Icon(Icons.Default.Search, contentDescription = null) },
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(12.dp)
                )

                Spacer(Modifier.height(8.dp))

                val filteredTopics = topics.filter {
                    searchTopic.isBlank() || it.topic?.contains(searchTopic, ignoreCase = true) == true
                }

                LazyColumn(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    items(filteredTopics, key = { it.id }) { t ->
                        Card(modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(12.dp)) {
                            Column(modifier = Modifier.padding(14.dp)) {
                                Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                                    Text("${t.groupName ?: "Qrup"} • ${t.subjectName ?: "Fənn"}", style = MaterialTheme.typography.labelMedium.copy(fontWeight = FontWeight.Bold), color = MaterialTheme.colorScheme.primary)
                                    Text("${t.lessonDate} | ${t.lessonHour}-ci saat", style = MaterialTheme.typography.labelSmall)
                                }
                                Spacer(Modifier.height(6.dp))
                                Text("Mövzu: ${t.topic ?: "Mövzu daxil edilməyib"}", style = MaterialTheme.typography.bodyMedium.copy(fontWeight = FontWeight.Medium))
                                if (!t.teacherName.isNullOrBlank()) {
                                    Spacer(Modifier.height(4.dp))
                                    Text("Müəllim: ${t.teacherName}", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                                }
                            }
                        }
                    }
                }
            }
            2 -> {
                // Grades Table
                AdminGradesSection(
                    viewModel = viewModel,
                    groups = groups,
                    subjects = subjects,
                    selectedGroupId = selectedGroupId,
                    selectedSubjectId = selectedSubjectId,
                    selectedDate = selectedDate,
                    onGroupChanged = { selectedGroupId = it },
                    onSubjectChanged = { selectedSubjectId = it }
                )
            }
        }
    }
}

@Composable
fun AdminAttendanceSection(
    viewModel: JournalViewModel,
    groups: List<Group>,
    subjects: List<Subject>,
    selectedGroupId: Long?,
    selectedSubjectId: Long?,
    selectedDate: String,
    selectedHour: Int,
    onGroupChanged: (Long) -> Unit,
    onSubjectChanged: (Long) -> Unit,
    onHourChanged: (Int) -> Unit
) {
    val attendanceData by viewModel.adminAttendanceData.collectAsState()
    val students by viewModel.studentsList.collectAsState()
    var topicText by remember { mutableStateOf("") }
    val studentRecords = remember { mutableStateListOf<AttendanceStudentItem>() }

    // Load data when group, subject or hour changes
    LaunchedEffect(selectedGroupId, selectedSubjectId, selectedDate, selectedHour) {
        if (selectedGroupId != null && selectedSubjectId != null) {
            viewModel.loadAdminAttendance(selectedGroupId, selectedSubjectId, selectedDate, selectedHour)
        }
    }

    val currentGroupStudents = remember(selectedGroupId, students) {
        if (selectedGroupId != null) students.filter { it.groupId == selectedGroupId } else emptyList()
    }

    LaunchedEffect(selectedGroupId, selectedSubjectId, selectedDate, selectedHour, attendanceData, currentGroupStudents) {
        val data = attendanceData
        topicText = if (data != null && (data.groupId == null || data.groupId == selectedGroupId)) {
            data.lessonTopic ?: ""
        } else ""

        val serverRecordsMap = if (data != null && (data.groupId == null || data.groupId == selectedGroupId)) {
            data.records.associateBy { it.studentId }
        } else emptyMap()

        studentRecords.clear()
        studentRecords.addAll(currentGroupStudents.map { st ->
            val existing = serverRecordsMap[st.id]
            AttendanceStudentItem(
                studentId = st.id,
                firstName = st.firstName,
                lastName = st.lastName,
                fatherName = st.fatherName,
                studentCode = st.studentCode,
                present = existing?.present ?: 1,
                absenceReason = existing?.absenceReason ?: "unexcused",
                note = existing?.note ?: "",
                wpUserId = st.wpUserId
            )
        })
    }

    val currentGroup = groups.firstOrNull { it.id == selectedGroupId }
    val availableSubjects = remember(currentGroup, subjects) {
        if (currentGroup != null && currentGroup.subjects.isNotEmpty()) {
            currentGroup.subjects
        } else {
            subjects
        }
    }

    LaunchedEffect(currentGroup, availableSubjects) {
        if (availableSubjects.isNotEmpty() && (selectedSubjectId == null || availableSubjects.none { it.id == selectedSubjectId })) {
            onSubjectChanged(availableSubjects.first().id)
        }
    }

    Column(
        modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()),
        verticalArrangement = Arrangement.spacedBy(10.dp)
    ) {
        // Group selector
        Text("Qrup seçin (${groups.size}):", style = MaterialTheme.typography.labelSmall.copy(fontWeight = FontWeight.Bold))
        Row(
            modifier = Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()),
            horizontalArrangement = Arrangement.spacedBy(8.dp)
        ) {
            groups.forEach { g ->
                FilterChip(
                    selected = (selectedGroupId == g.id),
                    onClick = {
                        onGroupChanged(g.id)
                        val nextSubjects = if (g.subjects.isNotEmpty()) g.subjects else subjects
                        nextSubjects.firstOrNull()?.id?.let { onSubjectChanged(it) }
                    },
                    label = { Text(g.name) }
                )
            }
        }

        // Hour selector
        Text("Dərs Saatı (1-8):", style = MaterialTheme.typography.labelSmall.copy(fontWeight = FontWeight.Bold))
        Row(
            modifier = Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()),
            horizontalArrangement = Arrangement.spacedBy(6.dp)
        ) {
            (1..8).forEach { h ->
                FilterChip(
                    selected = (selectedHour == h),
                    onClick = { onHourChanged(h) },
                    label = { Text("$h-ci saat") }
                )
            }
        }

        // Subject selector
        Text(if (currentGroup != null) "${currentGroup.name} qrupunun fənləri:" else "Fənn:", style = MaterialTheme.typography.labelSmall)
        if (availableSubjects.isEmpty()) {
            Surface(
                color = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.5f),
                shape = RoundedCornerShape(8.dp),
                modifier = Modifier.fillMaxWidth().padding(vertical = 4.dp)
            ) {
                Row(modifier = Modifier.padding(10.dp), verticalAlignment = Alignment.CenterVertically) {
                    Icon(Icons.Default.Info, contentDescription = null, tint = MaterialTheme.colorScheme.error, modifier = Modifier.size(16.dp))
                    Spacer(Modifier.width(6.dp))
                    Text(
                        "Bu qrupa fənn qoşulmayıb",
                        style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }
        } else {
            Row(
                modifier = Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()),
                horizontalArrangement = Arrangement.spacedBy(6.dp)
            ) {
                availableSubjects.forEach { s ->
                    FilterChip(
                        selected = (selectedSubjectId == s.id),
                        onClick = { onSubjectChanged(s.id) },
                        label = { Text(s.name) }
                    )
                }
            }
        }

        Divider()

        // Lesson Topic field
        OutlinedTextField(
            value = topicText,
            onValueChange = { topicText = it },
            label = { Text("Keçilən Mövzu (${selectedHour}-ci saat)") },
            placeholder = { Text("Məs: Kvadrat tənliklər və kökləri") },
            leadingIcon = { Icon(Icons.Default.EditNote, contentDescription = null) },
            singleLine = true,
            modifier = Modifier.fillMaxWidth().testTag("admin_lesson_topic_input")
        )

        // Attendance Roster
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically
        ) {
            Text("Tələbələrin Davamiyyəti", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))
            TextButton(onClick = {
                studentRecords.forEachIndexed { i, item ->
                    studentRecords[i] = item.copy(present = 1, absenceReason = "unexcused")
                }
            }) {
                Text("Hamı iştirak edir")
            }
        }

        if (studentRecords.isEmpty()) {
            Text("Bu qrupda tələbə yoxdur.", color = MaterialTheme.colorScheme.onSurfaceVariant)
        } else {
            studentRecords.forEachIndexed { index, item ->
                Card(
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(10.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface)
                ) {
                    Column(modifier = Modifier.padding(10.dp)) {
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            Column(modifier = Modifier.weight(1f)) {
                                Text(item.fullName, style = MaterialTheme.typography.bodyMedium.copy(fontWeight = FontWeight.SemiBold))
                                val studentInList = students.find { it.id == item.studentId }
                                val wpId = studentInList?.wpUserId ?: item.wpUserId
                                Text("WP User ID: ${wpId ?: "-"}", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                            }
                            Row {
                                FilterChip(
                                    selected = item.present == 1,
                                    onClick = { studentRecords[index] = item.copy(present = 1) },
                                    label = { Text("İştirak") },
                                    colors = FilterChipDefaults.filterChipColors(selectedContainerColor = Color(0xFFD1FAE5))
                                )
                                Spacer(Modifier.width(4.dp))
                                FilterChip(
                                    selected = item.present == 0,
                                    onClick = { studentRecords[index] = item.copy(present = 0) },
                                    label = { Text("Qaib") },
                                    colors = FilterChipDefaults.filterChipColors(selectedContainerColor = Color(0xFFFEE2E2))
                                )
                            }
                        }

                        if (item.present == 0) {
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                Text("Səbəb: ", style = MaterialTheme.typography.bodySmall)
                                FilterChip(
                                    selected = item.absenceReason == "excused",
                                    onClick = { studentRecords[index] = item.copy(absenceReason = "excused") },
                                    label = { Text("Üzürlü") }
                                )
                                Spacer(Modifier.width(4.dp))
                                FilterChip(
                                    selected = item.absenceReason == "unexcused",
                                    onClick = { studentRecords[index] = item.copy(absenceReason = "unexcused") },
                                    label = { Text("Üzürsüz") }
                                )
                            }
                        }
                    }
                }
            }
        }

        Button(
            onClick = {
                if (selectedGroupId != null && selectedSubjectId != null) {
                    viewModel.saveAdminAttendance(
                        groupId = selectedGroupId,
                        subjectId = selectedSubjectId,
                        date = selectedDate,
                        hour = selectedHour,
                        topic = topicText,
                        records = studentRecords.toList()
                    )
                }
            },
            shape = RoundedCornerShape(12.dp),
            modifier = Modifier.fillMaxWidth().height(48.dp).testTag("admin_save_attendance_btn")
        ) {
            Icon(Icons.Default.Save, contentDescription = null)
            Spacer(Modifier.width(8.dp))
            Text("Davamiyyəti və Mövzunu Yadda Saxla")
        }
    }
}

@Composable
fun AdminGradesSection(
    viewModel: JournalViewModel,
    groups: List<Group>,
    subjects: List<Subject>,
    selectedGroupId: Long?,
    selectedSubjectId: Long?,
    selectedDate: String,
    onGroupChanged: (Long) -> Unit,
    onSubjectChanged: (Long) -> Unit
) {
    val gradesData by viewModel.adminGradesData.collectAsState()
    val students by viewModel.studentsList.collectAsState()
    val gradeRecords = remember { mutableStateListOf<GradeStudentItem>() }

    LaunchedEffect(selectedGroupId, selectedSubjectId, selectedDate) {
        if (selectedGroupId != null && selectedSubjectId != null) {
            viewModel.loadAdminGrades(selectedGroupId, selectedSubjectId, selectedDate)
        }
    }

    val currentGroupStudents = remember(selectedGroupId, students) {
        if (selectedGroupId != null) students.filter { it.groupId == selectedGroupId } else emptyList()
    }

    LaunchedEffect(selectedGroupId, selectedSubjectId, selectedDate, gradesData, currentGroupStudents) {
        val data = gradesData
        val serverGradesMap = if (data != null && (data.groupId == null || data.groupId == selectedGroupId)) {
            data.records.associateBy { it.studentId }
        } else emptyMap()

        gradeRecords.clear()
        gradeRecords.addAll(currentGroupStudents.map { st ->
            val existing = serverGradesMap[st.id]
            GradeStudentItem(
                studentId = st.id,
                firstName = st.firstName,
                lastName = st.lastName,
                wpUserId = st.wpUserId,
                grade = existing?.grade,
                note = existing?.note ?: ""
            )
        })
    }

    val currentGroup = groups.firstOrNull { it.id == selectedGroupId }
    val availableSubjects = remember(currentGroup, subjects) {
        if (currentGroup != null && currentGroup.subjects.isNotEmpty()) {
            currentGroup.subjects
        } else {
            subjects
        }
    }

    LaunchedEffect(currentGroup, availableSubjects) {
        if (availableSubjects.isNotEmpty() && (selectedSubjectId == null || availableSubjects.none { it.id == selectedSubjectId })) {
            onSubjectChanged(availableSubjects.first().id)
        }
    }

    Column(
        modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()),
        verticalArrangement = Arrangement.spacedBy(10.dp)
    ) {
        Text("Qiymətləndirmə Cədvəli", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))

        Text("Qrup seçin:", style = MaterialTheme.typography.labelSmall)
        Row(modifier = Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            groups.forEach { g ->
                FilterChip(
                    selected = (selectedGroupId == g.id),
                    onClick = {
                        onGroupChanged(g.id)
                        val nextSubjects = if (g.subjects.isNotEmpty()) g.subjects else subjects
                        nextSubjects.firstOrNull()?.id?.let { onSubjectChanged(it) }
                    },
                    label = { Text(g.name) }
                )
            }
        }

        Text(if (currentGroup != null) "${currentGroup.name} qrupunun fənləri:" else "Fənn:", style = MaterialTheme.typography.labelSmall)
        if (availableSubjects.isEmpty()) {
            Surface(
                color = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.5f),
                shape = RoundedCornerShape(8.dp),
                modifier = Modifier.fillMaxWidth().padding(vertical = 4.dp)
            ) {
                Row(modifier = Modifier.padding(10.dp), verticalAlignment = Alignment.CenterVertically) {
                    Icon(Icons.Default.Info, contentDescription = null, tint = MaterialTheme.colorScheme.error, modifier = Modifier.size(16.dp))
                    Spacer(Modifier.width(6.dp))
                    Text(
                        "Bu qrupa fənn qoşulmayıb",
                        style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }
        } else {
            Row(modifier = Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                availableSubjects.forEach { s ->
                    FilterChip(
                        selected = (selectedSubjectId == s.id),
                        onClick = { onSubjectChanged(s.id) },
                        label = { Text(s.name) }
                    )
                }
            }
        }

        Divider()

        if (gradeRecords.isEmpty()) {
            Text("Bu qrupda tələbə yoxdur.", color = MaterialTheme.colorScheme.onSurfaceVariant)
        } else {
            gradeRecords.forEachIndexed { index, item ->
                var gradeInput by remember(item.studentId, item.grade) { mutableStateOf(item.grade?.let { if (it % 1.0 == 0.0) it.toLong().toString() else it.toString() } ?: "") }
                Card(modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(10.dp)) {
                    Row(
                        modifier = Modifier.padding(12.dp).fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Column(modifier = Modifier.weight(1f)) {
                            Text(item.fullName, style = MaterialTheme.typography.bodyMedium, fontWeight = FontWeight.SemiBold)
                            val studentInList = students.find { it.id == item.studentId }
                            val wpId = studentInList?.wpUserId ?: item.wpUserId
                            Text("WP User ID: ${wpId ?: "-"}", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                        OutlinedTextField(
                            value = gradeInput,
                            onValueChange = {
                                gradeInput = it
                                gradeRecords[index] = item.copy(grade = it.toDoubleOrNull())
                            },
                            placeholder = { Text("Qiymət") },
                            singleLine = true,
                            modifier = Modifier.width(90.dp)
                        )
                    }
                }
            }
        }

        Button(
            onClick = {
                if (selectedGroupId != null && selectedSubjectId != null) {
                    viewModel.saveAdminGrades(selectedGroupId, selectedSubjectId, selectedDate, gradeRecords.toList())
                }
            },
            shape = RoundedCornerShape(12.dp),
            modifier = Modifier.fillMaxWidth().height(48.dp)
        ) {
            Icon(Icons.Default.Save, contentDescription = null)
            Spacer(Modifier.width(8.dp))
            Text("Qiymətləri Yadda Saxla")
        }
    }
}

// ===== TAB 4: PROFILE & SETTINGS =====

@Composable
fun AdminProfileTab(viewModel: JournalViewModel) {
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
                        Icon(Icons.Default.AdminPanelSettings, contentDescription = null, tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(32.dp))
                    }
                    Spacer(Modifier.width(16.dp))
                    Column {
                        Text(user?.displayName ?: "Administrator", style = MaterialTheme.typography.titleLarge.copy(fontWeight = FontWeight.Bold))
                        Text("Rol: Administrator", style = MaterialTheme.typography.bodyMedium, color = MaterialTheme.colorScheme.primary)
                        Text("Giriş adı: ${user?.username}", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                    }
                }
            }
        }

        // Server connection status
        Card(
            modifier = Modifier.fillMaxWidth(),
            shape = RoundedCornerShape(16.dp)
        ) {
            Column(modifier = Modifier.padding(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                Text("Server Əlaqəsi", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))
                Text("Rejim: Canlı WordPress Serveri", style = MaterialTheme.typography.bodyMedium)
                Text("Server URL: $serverUrl", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                Text("Plugin: Elektron Jurnal Mobile API v1.0.0", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
            }
        }

        // Logout
        Button(
            onClick = { viewModel.logout() },
            colors = ButtonDefaults.buttonColors(containerColor = MaterialTheme.colorScheme.error),
            shape = RoundedCornerShape(12.dp),
            modifier = Modifier.fillMaxWidth().height(48.dp).testTag("admin_logout_btn")
        ) {
            Icon(Icons.Default.Logout, contentDescription = null)
            Spacer(Modifier.width(8.dp))
            Text("Sistemdən Çıxış")
        }
    }
}
