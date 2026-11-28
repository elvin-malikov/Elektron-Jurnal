package com.example.ui.components

import androidx.compose.foundation.background
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.*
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
import com.example.ui.viewmodel.JournalViewModel
import java.text.SimpleDateFormat
import java.util.Calendar
import java.util.Date
import java.util.Locale

enum class DateRangePreset(val label: String) {
    ALL("Bütün tarixlər"),
    TODAY("Bu gün"),
    LAST_7_DAYS("Son 7 gün"),
    THIS_MONTH("Bu ay"),
    CUSTOM("Fərdi aralıq")
}

@Composable
fun AdminReportsTab(viewModel: JournalViewModel) {
    val reports by viewModel.adminReports.collectAsState()
    val isLoading by viewModel.isLoading.collectAsState()
    val allRegisteredStudents by viewModel.studentsList.collectAsState()
    val groupsList by viewModel.groupsList.collectAsState()

    val dateFormat = remember { SimpleDateFormat("yyyy-MM-dd", Locale.getDefault()) }
    val todayStr = remember { dateFormat.format(Date()) }

    var selectedPreset by remember { mutableStateOf(DateRangePreset.ALL) }
    var customStartDate by remember { mutableStateOf("") }
    var customEndDate by remember { mutableStateOf(todayStr) }
    var activeStartDate by remember { mutableStateOf<String?>(null) }
    var activeEndDate by remember { mutableStateOf<String?>(null) }

    var selectedGroupIdFilter by remember { mutableStateOf<Long?>(null) }
    var searchQuery by remember { mutableStateOf("") }
    var attendanceFilter by remember { mutableStateOf(0) } // 0: Hamısı, 1: Çox qaib edənlər (<80%), 2: Üzürsüz qaiblər

    fun refreshReports(gid: Long? = selectedGroupIdFilter, sDate: String? = activeStartDate, eDate: String? = activeEndDate) {
        viewModel.loadAdminReports(groupId = gid, startDate = sDate, endDate = eDate)
    }

    LaunchedEffect(Unit) {
        refreshReports()
    }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .verticalScroll(rememberScrollState())
            .padding(16.dp),
        verticalArrangement = Arrangement.spacedBy(16.dp)
    ) {
        // Header
        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically
        ) {
            Column(modifier = Modifier.weight(1f)) {
                Text(
                    "İnzibati Davamiyyət Hesabatı",
                    style = MaterialTheme.typography.titleLarge.copy(fontWeight = FontWeight.Bold)
                )
                Text(
                    "Bütün qruplar və ayrı-ayrı qruplar üzrə istənilən tarix aralığında davamiyyət analizi",
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
            IconButton(
                onClick = { refreshReports() },
                modifier = Modifier.testTag("admin_reports_refresh_btn")
            ) {
                Icon(Icons.Default.Refresh, contentDescription = "Yenilə")
            }
        }

        // ================= SECTION 1: DATE RANGE SELECTOR =================
        Card(
            modifier = Modifier.fillMaxWidth(),
            shape = RoundedCornerShape(14.dp),
            colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.45f))
        ) {
            Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Icon(Icons.Default.DateRange, contentDescription = null, tint = MaterialTheme.colorScheme.primary, modifier = Modifier.size(20.dp))
                    Spacer(Modifier.width(8.dp))
                    Text("Tarix Aralığı:", style = MaterialTheme.typography.labelMedium.copy(fontWeight = FontWeight.Bold))
                    Spacer(Modifier.width(6.dp))
                    val periodLabel = if (activeStartDate != null && activeEndDate != null) {
                        "$activeStartDate — $activeEndDate"
                    } else if (activeStartDate != null) {
                        "$activeStartDate tarixindən bəri"
                    } else if (activeEndDate != null) {
                        "$activeEndDate tarixinədək"
                    } else {
                        "Bütün dövr"
                    }
                    Surface(
                        color = MaterialTheme.colorScheme.primaryContainer,
                        shape = RoundedCornerShape(6.dp)
                    ) {
                        Text(
                            periodLabel,
                            modifier = Modifier.padding(horizontal = 8.dp, vertical = 2.dp),
                            style = MaterialTheme.typography.labelSmall.copy(fontWeight = FontWeight.Bold),
                            color = MaterialTheme.colorScheme.primary
                        )
                    }
                }

                // Preset Chips Row
                Row(
                    modifier = Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()),
                    horizontalArrangement = Arrangement.spacedBy(6.dp)
                ) {
                    DateRangePreset.values().forEach { preset ->
                        FilterChip(
                            selected = (selectedPreset == preset),
                            onClick = {
                                selectedPreset = preset
                                when (preset) {
                                    DateRangePreset.ALL -> {
                                        activeStartDate = null
                                        activeEndDate = null
                                        refreshReports(selectedGroupIdFilter, null, null)
                                    }
                                    DateRangePreset.TODAY -> {
                                        activeStartDate = todayStr
                                        activeEndDate = todayStr
                                        refreshReports(selectedGroupIdFilter, todayStr, todayStr)
                                    }
                                    DateRangePreset.LAST_7_DAYS -> {
                                        val cal = Calendar.getInstance()
                                        cal.add(Calendar.DAY_OF_YEAR, -6)
                                        val start = dateFormat.format(cal.time)
                                        activeStartDate = start
                                        activeEndDate = todayStr
                                        refreshReports(selectedGroupIdFilter, start, todayStr)
                                    }
                                    DateRangePreset.THIS_MONTH -> {
                                        val cal = Calendar.getInstance()
                                        cal.set(Calendar.DAY_OF_MONTH, 1)
                                        val start = dateFormat.format(cal.time)
                                        activeStartDate = start
                                        activeEndDate = todayStr
                                        refreshReports(selectedGroupIdFilter, start, todayStr)
                                    }
                                    DateRangePreset.CUSTOM -> {
                                        if (customStartDate.isBlank()) {
                                            val cal = Calendar.getInstance()
                                            cal.add(Calendar.DAY_OF_YEAR, -14)
                                            customStartDate = dateFormat.format(cal.time)
                                        }
                                    }
                                }
                            },
                            label = { Text(preset.label) }
                        )
                    }
                }

                // Custom Date Inputs if CUSTOM preset is chosen
                if (selectedPreset == DateRangePreset.CUSTOM) {
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.spacedBy(8.dp),
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        OutlinedTextField(
                            value = customStartDate,
                            onValueChange = { customStartDate = it },
                            label = { Text("Başlanğıc (YYYY-MM-DD)") },
                            singleLine = true,
                            modifier = Modifier.weight(1f)
                        )
                        OutlinedTextField(
                            value = customEndDate,
                            onValueChange = { customEndDate = it },
                            label = { Text("Bitmə (YYYY-MM-DD)") },
                            singleLine = true,
                            modifier = Modifier.weight(1f)
                        )
                        Button(
                            onClick = {
                                activeStartDate = customStartDate.trim().ifBlank { null }
                                activeEndDate = customEndDate.trim().ifBlank { null }
                                refreshReports(selectedGroupIdFilter, activeStartDate, activeEndDate)
                            },
                            shape = RoundedCornerShape(10.dp),
                            modifier = Modifier.height(54.dp)
                        ) {
                            Text("Tətbiq et")
                        }
                    }
                }
            }
        }

        // ================= SECTION 2: GROUP FILTER =================
        Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
            Text("Qrup Seçimi (Bütün və ya Ayrı-ayrı qruplar):", style = MaterialTheme.typography.labelMedium.copy(fontWeight = FontWeight.Bold))
            Row(
                modifier = Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()),
                horizontalArrangement = Arrangement.spacedBy(6.dp)
            ) {
                FilterChip(
                    selected = (selectedGroupIdFilter == null),
                    onClick = {
                        if (selectedGroupIdFilter != null) {
                            selectedGroupIdFilter = null
                            refreshReports(null, activeStartDate, activeEndDate)
                        }
                    },
                    label = { Text("Bütün Qruplar (${groupsList.size})") },
                    leadingIcon = {
                        if (selectedGroupIdFilter == null) {
                            Icon(Icons.Default.Check, contentDescription = null, modifier = Modifier.size(16.dp))
                        }
                    }
                )
                groupsList.forEach { g ->
                    val isSelected = (selectedGroupIdFilter == g.id)
                    FilterChip(
                        selected = isSelected,
                        onClick = {
                            val nextId = if (isSelected) null else g.id
                            selectedGroupIdFilter = nextId
                            refreshReports(nextId, activeStartDate, activeEndDate)
                        },
                        label = { Text(g.name) },
                        leadingIcon = {
                            if (isSelected) {
                                Icon(Icons.Default.Check, contentDescription = null, modifier = Modifier.size(16.dp))
                            }
                        }
                    )
                }
            }
        }

        if (isLoading && reports == null) {
            Box(modifier = Modifier.fillMaxWidth().height(180.dp), contentAlignment = Alignment.Center) {
                CircularProgressIndicator()
            }
            return@Column
        }

        val data = reports
        if (data == null) {
            Card(modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(12.dp)) {
                Column(modifier = Modifier.padding(20.dp), horizontalAlignment = Alignment.CenterHorizontally) {
                    Text("Hesabat məlumatları yüklənməyib.", style = MaterialTheme.typography.bodyMedium)
                    Spacer(Modifier.height(8.dp))
                    Button(onClick = { refreshReports() }) {
                        Text("Hesabatları Yüklə")
                    }
                }
            }
            return@Column
        }

        // ================= SECTION 3: SUMMARY KPI CARDS =================
        val targetGroups = if (selectedGroupIdFilter != null) {
            data.groups.filter { it.groupId == selectedGroupIdFilter }
        } else {
            data.groups
        }

        val totalLessons = targetGroups.sumOf { it.lessonsCount }
        val totalPresent = targetGroups.sumOf { it.presentCount }
        val totalExcused = targetGroups.sumOf { it.excusedCount }
        val totalUnexcused = targetGroups.sumOf { it.unexcusedCount }
        val totalAbsent = totalExcused + totalUnexcused
        val totalRecords = totalPresent + totalAbsent
        val overallPct = if (totalRecords > 0) (totalPresent.toDouble() / totalRecords * 100.0) else 100.0

        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
            Card(
                modifier = Modifier.weight(1f),
                shape = RoundedCornerShape(12.dp),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.6f))
            ) {
                Column(modifier = Modifier.padding(12.dp)) {
                    Text("Keçilən Dərslər", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onPrimaryContainer)
                    Spacer(Modifier.height(4.dp))
                    Text(
                        "$totalLessons",
                        style = MaterialTheme.typography.headlineMedium.copy(fontWeight = FontWeight.Bold),
                        color = MaterialTheme.colorScheme.primary
                    )
                    Text("saat qeydə alınıb", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
            }

            Card(
                modifier = Modifier.weight(1f),
                shape = RoundedCornerShape(12.dp),
                colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.secondaryContainer.copy(alpha = 0.5f))
            ) {
                Column(modifier = Modifier.padding(12.dp)) {
                    Text("Davamiyyət Faizi", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.onSecondaryContainer)
                    Spacer(Modifier.height(4.dp))
                    Text(
                        "${String.format(Locale.US, "%.1f", overallPct)}%",
                        style = MaterialTheme.typography.headlineMedium.copy(fontWeight = FontWeight.Bold),
                        color = if (overallPct >= 80) Color(0xFF16A34A) else Color(0xFFDC2626)
                    )
                    Text("${targetGroups.size} qrup üzrə", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
            }
        }

        // Attendance stats breakdown (İştirak, Üzürlü, Üzürsüz)
        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            Card(
                modifier = Modifier.weight(1f),
                shape = RoundedCornerShape(10.dp),
                colors = CardDefaults.cardColors(containerColor = Color(0xFFDCFCE7))
            ) {
                Column(modifier = Modifier.padding(10.dp)) {
                    Text("İştirak (+)", style = MaterialTheme.typography.labelSmall, color = Color(0xFF166534))
                    Text("$totalPresent", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold), color = Color(0xFF15803D))
                }
            }
            Card(
                modifier = Modifier.weight(1f),
                shape = RoundedCornerShape(10.dp),
                colors = CardDefaults.cardColors(containerColor = Color(0xFFFEF3C7))
            ) {
                Column(modifier = Modifier.padding(10.dp)) {
                    Text("Üzürlü (Ü)", style = MaterialTheme.typography.labelSmall, color = Color(0xFF92400E))
                    Text("$totalExcused", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold), color = Color(0xFFB45309))
                }
            }
            Card(
                modifier = Modifier.weight(1f),
                shape = RoundedCornerShape(10.dp),
                colors = CardDefaults.cardColors(containerColor = Color(0xFFFEE2E2))
            ) {
                Column(modifier = Modifier.padding(10.dp)) {
                    Text("Üzürsüz (Q)", style = MaterialTheme.typography.labelSmall, color = Color(0xFF991B1B))
                    Text("$totalUnexcused", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold), color = Color(0xFFDC2626))
                }
            }
        }

        // ================= SECTION 4: GROUPS BREAKDOWN =================
        if (selectedGroupIdFilter == null) {
            Text("Qruplar Üzrə Müqayisəli Analiz (${targetGroups.size})", style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))

            if (targetGroups.isEmpty()) {
                Text("Qruplar üzrə məlumat tapılmadı.", color = MaterialTheme.colorScheme.onSurfaceVariant)
            } else {
                for (grp in targetGroups) {
                    Card(
                        modifier = Modifier.fillMaxWidth(),
                        shape = RoundedCornerShape(12.dp),
                        colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)
                    ) {
                        Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.SpaceBetween,
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                Column {
                                    Text(grp.groupName, style = MaterialTheme.typography.titleSmall.copy(fontWeight = FontWeight.Bold))
                                    Text("Tələbə sayı: ${grp.students.size}", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.primary)
                                }
                                Row(verticalAlignment = Alignment.CenterVertically) {
                                    Surface(
                                        color = if (grp.attendancePercentage >= 80) Color(0xFFD1FAE5) else Color(0xFFFEE2E2),
                                        shape = RoundedCornerShape(8.dp)
                                    ) {
                                        Text(
                                            "${String.format(Locale.US, "%.1f", grp.attendancePercentage)}%",
                                            modifier = Modifier.padding(horizontal = 8.dp, vertical = 4.dp),
                                            style = MaterialTheme.typography.labelSmall.copy(fontWeight = FontWeight.Bold),
                                            color = if (grp.attendancePercentage >= 80) Color(0xFF065F46) else Color(0xFF991B1B)
                                        )
                                    }
                                    Spacer(Modifier.width(6.dp))
                                    IconButton(
                                        onClick = {
                                            selectedGroupIdFilter = grp.groupId
                                            refreshReports(grp.groupId, activeStartDate, activeEndDate)
                                        },
                                        modifier = Modifier.size(32.dp)
                                    ) {
                                        Icon(Icons.Default.ChevronRight, contentDescription = "Təfərrüat")
                                    }
                                }
                            }

                            LinearProgressIndicator(
                                progress = { (grp.attendancePercentage / 100.0).toFloat().coerceIn(0f, 1f) },
                                modifier = Modifier.fillMaxWidth().height(6.dp).clip(RoundedCornerShape(3.dp)),
                                color = if (grp.attendancePercentage >= 80) Color(0xFF10B981) else Color(0xFFEF4444),
                                trackColor = MaterialTheme.colorScheme.surfaceVariant
                            )

                            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                                Text("Dərslər: ${grp.lessonsCount}", style = MaterialTheme.typography.bodySmall)
                                Text("İştirak: ${grp.presentCount}", style = MaterialTheme.typography.bodySmall, color = Color(0xFF15803D))
                                Text("Üzürlü: ${grp.excusedCount}", style = MaterialTheme.typography.bodySmall, color = Color(0xFFB45309))
                                Text("Üzürsüz: ${grp.unexcusedCount}", style = MaterialTheme.typography.bodySmall, color = Color(0xFFDC2626))
                            }
                        }
                    }
                }
            }
        }

        // ================= SECTION 5: DETAILED STUDENT ROSTER =================
        val groupHeading = if (selectedGroupIdFilter != null) {
            val currentG = groupsList.find { it.id == selectedGroupIdFilter }?.name ?: "Seçilmiş Qrup"
            "$currentG — Tələbələr Üzrə Davamiyyət Cədvəli"
        } else {
            "Tələbələr Üzrə Davamiyyət və Qiymətlər"
        }

        Row(
            modifier = Modifier.fillMaxWidth(),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically
        ) {
            Text(groupHeading, style = MaterialTheme.typography.titleMedium.copy(fontWeight = FontWeight.Bold))
            if (selectedGroupIdFilter != null) {
                TextButton(onClick = {
                    selectedGroupIdFilter = null
                    refreshReports(null, activeStartDate, activeEndDate)
                }) {
                    Text("Hamısına bax")
                }
            }
        }

        // Search Bar
        OutlinedTextField(
            value = searchQuery,
            onValueChange = { searchQuery = it },
            placeholder = { Text("Tələbə axtarışı (ad və ya soyad)...") },
            leadingIcon = { Icon(Icons.Default.Search, contentDescription = null) },
            trailingIcon = {
                if (searchQuery.isNotEmpty()) {
                    IconButton(onClick = { searchQuery = "" }) {
                        Icon(Icons.Default.Clear, contentDescription = null)
                    }
                }
            },
            singleLine = true,
            shape = RoundedCornerShape(12.dp),
            modifier = Modifier.fillMaxWidth().testTag("admin_reports_search")
        )

        // Attendance condition filter
        Row(
            modifier = Modifier.fillMaxWidth().horizontalScroll(rememberScrollState()),
            horizontalArrangement = Arrangement.spacedBy(6.dp)
        ) {
            FilterChip(
                selected = attendanceFilter == 0,
                onClick = { attendanceFilter = 0 },
                label = { Text("Bütün tələbələr") }
            )
            FilterChip(
                selected = attendanceFilter == 1,
                onClick = { attendanceFilter = 1 },
                label = { Text("Çox qaib edənlər (<80%)") }
            )
            FilterChip(
                selected = attendanceFilter == 2,
                onClick = { attendanceFilter = 2 },
                label = { Text("Yalnız üzürsüz qaibi olanlar") }
            )
        }

        // Flatten all students from target groups and filter
        val allStudents = targetGroups
            .flatMap { grp -> grp.students.map { student -> Pair(grp.groupName, student) } }

        val filteredStudents = allStudents.filter { (gName, st) ->
            val matchQuery = searchQuery.isBlank() || st.fullName.contains(searchQuery, ignoreCase = true)
            val matchCondition = when (attendanceFilter) {
                1 -> st.attendancePercentage < 80.0
                2 -> st.absentUnexcused > 0
                else -> true
            }
            matchQuery && matchCondition
        }

        if (filteredStudents.isEmpty()) {
            Card(modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(12.dp)) {
                Column(modifier = Modifier.padding(20.dp), horizontalAlignment = Alignment.CenterHorizontally) {
                    Icon(Icons.Default.SearchOff, contentDescription = null, tint = MaterialTheme.colorScheme.onSurfaceVariant, modifier = Modifier.size(36.dp))
                    Spacer(Modifier.height(8.dp))
                    Text(
                        "Seçilmiş tarix aralığı və filterlərə uyğun heç bir davamiyyət qeydi tapılmadı.",
                        style = MaterialTheme.typography.bodyMedium,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }
        } else {
            Text(
                "Nəticə: ${filteredStudents.size} tələbə",
                style = MaterialTheme.typography.labelSmall,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )

            for (item in filteredStudents) {
                val groupName = item.first
                val st = item.second
                Card(
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(12.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                    elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)
                ) {
                    Column(modifier = Modifier.padding(14.dp), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            Column(modifier = Modifier.weight(1f)) {
                                Text(st.fullName, style = MaterialTheme.typography.bodyMedium.copy(fontWeight = FontWeight.Bold))
                                val realWpId = allRegisteredStudents.find { it.id == st.studentId }?.wpUserId ?: st.wpUserId
                                Text(
                                    "Qrup: $groupName • WP User ID: ${realWpId ?: "-"}",
                                    style = MaterialTheme.typography.bodySmall,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant
                                )
                            }
                            Surface(
                                color = when {
                                    st.attendancePercentage >= 80 -> Color(0xFFD1FAE5)
                                    st.attendancePercentage >= 60 -> Color(0xFFFEF3C7)
                                    else -> Color(0xFFFEE2E2)
                                },
                                shape = RoundedCornerShape(8.dp)
                            ) {
                                Text(
                                    "${String.format(Locale.US, "%.0f", st.attendancePercentage)}% Davamiyyət",
                                    modifier = Modifier.padding(horizontal = 8.dp, vertical = 4.dp),
                                    style = MaterialTheme.typography.labelSmall.copy(fontWeight = FontWeight.Bold),
                                    color = when {
                                        st.attendancePercentage >= 80 -> Color(0xFF065F46)
                                        st.attendancePercentage >= 60 -> Color(0xFF92400E)
                                        else -> Color(0xFF991B1B)
                                    }
                                )
                            }
                        }

                        Divider(color = MaterialTheme.colorScheme.outlineVariant.copy(alpha = 0.5f))

                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                            Column {
                                Text("İştirak", style = MaterialTheme.typography.labelSmall, color = Color(0xFF15803D))
                                Text("${st.presentHours} saat", style = MaterialTheme.typography.bodySmall.copy(fontWeight = FontWeight.SemiBold))
                            }
                            Column {
                                Text("Üzürlü", style = MaterialTheme.typography.labelSmall, color = Color(0xFFB45309))
                                Text("${st.absentExcused} saat", style = MaterialTheme.typography.bodySmall.copy(fontWeight = FontWeight.SemiBold), color = Color(0xFFB45309))
                            }
                            Column {
                                Text("Üzürsüz", style = MaterialTheme.typography.labelSmall, color = Color(0xFFDC2626))
                                Text("${st.absentUnexcused} saat", style = MaterialTheme.typography.bodySmall.copy(fontWeight = FontWeight.SemiBold), color = Color(0xFFDC2626))
                            }
                            Column {
                                Text("Orta Bal", style = MaterialTheme.typography.labelSmall, color = MaterialTheme.colorScheme.primary)
                                val avg = st.averageGrade
                                Text(
                                    if (avg != null && avg > 0) String.format(Locale.US, "%.1f", avg) else "-",
                                    style = MaterialTheme.typography.bodySmall.copy(fontWeight = FontWeight.Bold),
                                    color = MaterialTheme.colorScheme.primary
                                )
                            }
                        }
                    }
                }
            }
        }
    }
}
