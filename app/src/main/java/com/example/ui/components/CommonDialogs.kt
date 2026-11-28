package com.example.ui.components

import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.testTag
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.example.data.model.AssignedItem
import com.example.data.model.Group
import com.example.data.model.Subject
import com.example.data.model.Teacher

@Composable
fun CreateTeacherDialog(
    onDismiss: () -> Unit,
    onConfirm: (name: String, code: String, pass: String) -> Unit
) {
    var name by remember { mutableStateOf("") }
    var code by remember { mutableStateOf("") }
    var pass by remember { mutableStateOf("") }
    var errorText by remember { mutableStateOf<String?>(null) }

    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text("Yeni Müəllim Əlavə Et") },
        text = {
            Column(
                modifier = Modifier.fillMaxWidth(),
                verticalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                OutlinedTextField(
                    value = name,
                    onValueChange = { name = it },
                    label = { Text("Ad, Soyad") },
                    placeholder = { Text("Məs: Aygün Məmmədova") },
                    modifier = Modifier.fillMaxWidth().testTag("teacher_name_input"),
                    singleLine = true
                )
                OutlinedTextField(
                    value = code,
                    onValueChange = { code = it },
                    label = { Text("Giriş Kodu (İstifadəçi adı)") },
                    placeholder = { Text("Məs: aygun_m") },
                    modifier = Modifier.fillMaxWidth().testTag("teacher_code_input"),
                    singleLine = true
                )
                OutlinedTextField(
                    value = pass,
                    onValueChange = { pass = it },
                    label = { Text("Parol (ən azı 8 simvol)") },
                    modifier = Modifier.fillMaxWidth().testTag("teacher_pass_input"),
                    singleLine = true
                )
                if (errorText != null) {
                    Text(errorText!!, color = MaterialTheme.colorScheme.error, style = MaterialTheme.typography.bodySmall)
                }
            }
        },
        confirmButton = {
            Button(
                onClick = {
                    if (name.isBlank() || code.isBlank()) {
                        errorText = "Bütün xanaları doldurun."
                    } else if (pass.length < 8) {
                        errorText = "Parol ən azı 8 simvol olmalıdır."
                    } else {
                        onConfirm(name.trim(), code.trim(), pass)
                    }
                },
                modifier = Modifier.testTag("submit_teacher_btn")
            ) {
                Text("Əlavə et")
            }
        },
        dismissButton = {
            TextButton(onClick = onDismiss) {
                Text("Ləğv et")
            }
        }
    )
}

@Composable
fun EditTeacherDialog(
    teacher: Teacher,
    onDismiss: () -> Unit,
    onConfirm: (id: Long, name: String, pass: String, active: Boolean) -> Unit
) {
    var name by remember { mutableStateOf(teacher.name) }
    var pass by remember { mutableStateOf("") }
    var active by remember { mutableStateOf(teacher.active) }

    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text("Müəllim Məlumatlarını Redaktə Et") },
        text = {
            Column(
                modifier = Modifier.fillMaxWidth(),
                verticalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                Text("Giriş kodu: ${teacher.code}", style = MaterialTheme.typography.labelMedium)
                OutlinedTextField(
                    value = name,
                    onValueChange = { name = it },
                    label = { Text("Ad, Soyad") },
                    modifier = Modifier.fillMaxWidth(),
                    singleLine = true
                )
                OutlinedTextField(
                    value = pass,
                    onValueChange = { pass = it },
                    label = { Text("Yeni Parol (dəyişmirsə boş saxlayın)") },
                    modifier = Modifier.fillMaxWidth(),
                    singleLine = true
                )
                Row(
                    verticalAlignment = Alignment.CenterVertically,
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Checkbox(checked = active, onCheckedChange = { active = it })
                    Spacer(Modifier.width(8.dp))
                    Text(if (active) "Hesab Aktivdir" else "Hesab Deaktivdir (Giriş qadağandır)")
                }
            }
        },
        confirmButton = {
            Button(onClick = { onConfirm(teacher.id, name.trim(), pass, active) }) {
                Text("Yadda saxla")
            }
        },
        dismissButton = {
            TextButton(onClick = onDismiss) { Text("Ləğv et") }
        }
    )
}

@Composable
fun AssignTeacherGroupsDialog(
    teacher: Teacher,
    allGroups: List<Group>,
    onDismiss: () -> Unit,
    onConfirm: (teacherId: Long, selectedGroupIds: List<Long>) -> Unit
) {
    val selectedIds = remember {
        mutableStateListOf<Long>().apply {
            val fromTeacher = teacher.groups.map { it.id }.toSet()
            val fromOwnership = allGroups.filter { g ->
                g.teacherUserId == teacher.id || g.teacherUserIds.contains(teacher.id) || g.teachers.any { it.id == teacher.id }
            }.map { it.id }.toSet()
            addAll(fromTeacher + fromOwnership)
        }
    }

    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text("${teacher.name} — Qrup Təyinatı") },
        text = {
            Column(
                modifier = Modifier.fillMaxWidth().heightIn(max = 400.dp).verticalScroll(rememberScrollState())
            ) {
                Text("Müəllimə istənilən sayda qrup təyin edin:", style = MaterialTheme.typography.bodySmall)
                Spacer(Modifier.height(6.dp))

                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Text(
                        "Seçilib: ${selectedIds.size} / ${allGroups.size} qrup",
                        style = MaterialTheme.typography.labelMedium.copy(fontWeight = FontWeight.Bold),
                        color = MaterialTheme.colorScheme.primary
                    )
                    Row(horizontalArrangement = Arrangement.spacedBy(4.dp)) {
                        TextButton(
                            onClick = {
                                selectedIds.clear()
                                selectedIds.addAll(allGroups.map { it.id })
                            },
                            contentPadding = PaddingValues(horizontal = 8.dp, vertical = 2.dp)
                        ) {
                            Text("Hamısını Seç", style = MaterialTheme.typography.labelSmall)
                        }
                        TextButton(
                            onClick = { selectedIds.clear() },
                            contentPadding = PaddingValues(horizontal = 8.dp, vertical = 2.dp)
                        ) {
                            Text("Təmizlə", style = MaterialTheme.typography.labelSmall)
                        }
                    }
                }
                Spacer(Modifier.height(8.dp))
                if (allGroups.isEmpty()) {
                    Text("Sistemdə qrup yoxdur.", color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
                allGroups.forEach { g ->
                    val isChecked = selectedIds.contains(g.id)
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        modifier = Modifier.fillMaxWidth().padding(vertical = 4.dp)
                    ) {
                        Checkbox(
                            checked = isChecked,
                            onCheckedChange = { check ->
                                if (check) selectedIds.add(g.id) else selectedIds.remove(g.id)
                            }
                        )
                        Spacer(Modifier.width(8.dp))
                        Column {
                            Text(g.name, style = MaterialTheme.typography.bodyMedium.copy(fontWeight = FontWeight.SemiBold))
                            Text("${g.studentsCount} tələbə", style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
                        }
                    }
                }
            }
        },
        confirmButton = {
            Button(onClick = { onConfirm(teacher.id, selectedIds.toList()) }) {
                Text("Təsdiq et (${selectedIds.size})")
            }
        },
        dismissButton = {
            TextButton(onClick = onDismiss) { Text("Ləğv et") }
        }
    )
}

@Composable
fun AssignTeacherSubjectsDialog(
    teacher: Teacher,
    allSubjects: List<Subject>,
    onDismiss: () -> Unit,
    onConfirm: (teacherId: Long, selectedSubjectIds: List<Long>) -> Unit
) {
    val selectedIds = remember {
        mutableStateListOf<Long>().apply {
            addAll(teacher.subjects.map { it.id })
        }
    }

    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text("${teacher.name} — Fənn Təyinatı") },
        text = {
            Column(
                modifier = Modifier.fillMaxWidth().heightIn(max = 400.dp).verticalScroll(rememberScrollState())
            ) {
                Text("Müəllimin tədris edəcəyi istənilən sayda fənləri seçin:", style = MaterialTheme.typography.bodySmall)
                Spacer(Modifier.height(6.dp))

                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Text(
                        "Seçilib: ${selectedIds.size} / ${allSubjects.size} fənn",
                        style = MaterialTheme.typography.labelMedium.copy(fontWeight = FontWeight.Bold),
                        color = MaterialTheme.colorScheme.primary
                    )
                    Row(horizontalArrangement = Arrangement.spacedBy(4.dp)) {
                        TextButton(
                            onClick = {
                                selectedIds.clear()
                                selectedIds.addAll(allSubjects.map { it.id })
                            },
                            contentPadding = PaddingValues(horizontal = 8.dp, vertical = 2.dp)
                        ) {
                            Text("Hamısını Seç", style = MaterialTheme.typography.labelSmall)
                        }
                        TextButton(
                            onClick = { selectedIds.clear() },
                            contentPadding = PaddingValues(horizontal = 8.dp, vertical = 2.dp)
                        ) {
                            Text("Təmizlə", style = MaterialTheme.typography.labelSmall)
                        }
                    }
                }
                Spacer(Modifier.height(8.dp))
                if (allSubjects.isEmpty()) {
                    Text("Sistemdə fənn yoxdur.", color = MaterialTheme.colorScheme.onSurfaceVariant)
                }
                allSubjects.forEach { s ->
                    val isChecked = selectedIds.contains(s.id)
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        modifier = Modifier.fillMaxWidth().padding(vertical = 4.dp)
                    ) {
                        Checkbox(
                            checked = isChecked,
                            onCheckedChange = { check ->
                                if (check) selectedIds.add(s.id) else selectedIds.remove(s.id)
                            }
                        )
                        Spacer(Modifier.width(8.dp))
                        Text(s.name, style = MaterialTheme.typography.bodyMedium)
                    }
                }
            }
        },
        confirmButton = {
            Button(onClick = { onConfirm(teacher.id, selectedIds.toList()) }) {
                Text("Təsdiq et (${selectedIds.size})")
            }
        },
        dismissButton = {
            TextButton(onClick = onDismiss) { Text("Ləğv et") }
        }
    )
}

@Composable
fun CreateGroupDialog(
    teachers: List<Teacher>,
    subjects: List<Subject>,
    onDismiss: () -> Unit,
    onConfirm: (name: String, year: Int, teacherId: Long?, subjectIds: List<Long>) -> Unit
) {
    var name by remember { mutableStateOf("") }
    var yearText by remember { mutableStateOf("2026") }
    var selectedTeacherId by remember { mutableStateOf<Long?>(null) }
    val selectedSubjectIds = remember { mutableStateListOf<Long>() }

    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text("Yeni Qrup Yarat") },
        text = {
            Column(
                modifier = Modifier.fillMaxWidth().verticalScroll(rememberScrollState()),
                verticalArrangement = Arrangement.spacedBy(10.dp)
            ) {
                OutlinedTextField(
                    value = name,
                    onValueChange = { name = it },
                    label = { Text("Qrup adı") },
                    placeholder = { Text("Məs: 10A və ya Qrup-1") },
                    modifier = Modifier.fillMaxWidth(),
                    singleLine = true
                )
                OutlinedTextField(
                    value = yearText,
                    onValueChange = { yearText = it },
                    label = { Text("Tədris İli") },
                    modifier = Modifier.fillMaxWidth(),
                    singleLine = true
                )
                Text("Təyin edilən Müəllim:", style = MaterialTheme.typography.labelMedium)
                teachers.filter { it.active }.forEach { t ->
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        RadioButton(
                            selected = (selectedTeacherId == t.id),
                            onClick = { selectedTeacherId = t.id }
                        )
                        Spacer(Modifier.width(8.dp))
                        Text(t.name)
                    }
                }
                Text("Qrupa Aid Fənlər:", style = MaterialTheme.typography.labelMedium)
                subjects.forEach { s ->
                    val checked = selectedSubjectIds.contains(s.id)
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Checkbox(
                            checked = checked,
                            onCheckedChange = { if (it) selectedSubjectIds.add(s.id) else selectedSubjectIds.remove(s.id) }
                        )
                        Spacer(Modifier.width(8.dp))
                        Text(s.name)
                    }
                }
            }
        },
        confirmButton = {
            Button(
                onClick = {
                    if (name.isNotBlank()) {
                        val year = yearText.toIntOrNull() ?: 2026
                        onConfirm(name.trim(), year, selectedTeacherId, selectedSubjectIds.toList())
                    }
                }
            ) {
                Text("Yarat")
            }
        },
        dismissButton = {
            TextButton(onClick = onDismiss) { Text("Ləğv et") }
        }
    )
}

@Composable
fun CreateStudentDialog(
    groups: List<Group>,
    onDismiss: () -> Unit,
    onConfirm: (first: String, last: String, father: String, phone: String, code: String, note: String, groupId: Long?) -> Unit
) {
    var firstName by remember { mutableStateOf("") }
    var lastName by remember { mutableStateOf("") }
    var fatherName by remember { mutableStateOf("") }
    var phone by remember { mutableStateOf("") }
    var code by remember { mutableStateOf("") }
    var note by remember { mutableStateOf("") }
    var selectedGroupId by remember { mutableStateOf<Long?>(groups.firstOrNull()?.id) }

    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text("Yeni Tələbə Əlavə Et") },
        text = {
            Column(
                modifier = Modifier.fillMaxWidth().verticalScroll(rememberScrollState()),
                verticalArrangement = Arrangement.spacedBy(8.dp)
            ) {
                OutlinedTextField(
                    value = firstName,
                    onValueChange = { firstName = it },
                    label = { Text("Ad *") },
                    modifier = Modifier.fillMaxWidth(),
                    singleLine = true
                )
                OutlinedTextField(
                    value = lastName,
                    onValueChange = { lastName = it },
                    label = { Text("Soyad *") },
                    modifier = Modifier.fillMaxWidth(),
                    singleLine = true
                )
                OutlinedTextField(
                    value = fatherName,
                    onValueChange = { fatherName = it },
                    label = { Text("Ata adı") },
                    modifier = Modifier.fillMaxWidth(),
                    singleLine = true
                )
                OutlinedTextField(
                    value = code,
                    onValueChange = { code = it },
                    label = { Text("Tələbə Kodu") },
                    placeholder = { Text("Məs: STD-1005") },
                    modifier = Modifier.fillMaxWidth(),
                    singleLine = true
                )
                OutlinedTextField(
                    value = phone,
                    onValueChange = { phone = it },
                    label = { Text("Telefon") },
                    modifier = Modifier.fillMaxWidth(),
                    singleLine = true
                )
                Text("Qrup seçimi:", style = MaterialTheme.typography.labelMedium)
                groups.forEach { g ->
                    Row(
                        verticalAlignment = Alignment.CenterVertically,
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        RadioButton(
                            selected = (selectedGroupId == g.id),
                            onClick = { selectedGroupId = g.id }
                        )
                        Spacer(Modifier.width(8.dp))
                        Text(g.name)
                    }
                }
            }
        },
        confirmButton = {
            Button(
                onClick = {
                    if (firstName.isNotBlank() && lastName.isNotBlank()) {
                        onConfirm(firstName.trim(), lastName.trim(), fatherName.trim(), phone.trim(), code.trim(), note.trim(), selectedGroupId)
                    }
                }
            ) {
                Text("Əlavə et")
            }
        },
        dismissButton = {
            TextButton(onClick = onDismiss) { Text("Ləğv et") }
        }
    )
}

@Composable
fun CreateSubjectDialog(
    onDismiss: () -> Unit,
    onConfirm: (name: String) -> Unit
) {
    var name by remember { mutableStateOf("") }
    AlertDialog(
        onDismissRequest = onDismiss,
        title = { Text("Yeni Fənn Yarat") },
        text = {
            OutlinedTextField(
                value = name,
                onValueChange = { name = it },
                label = { Text("Fənnin adı") },
                placeholder = { Text("Məs: Kimya, Coğrafiya...") },
                modifier = Modifier.fillMaxWidth(),
                singleLine = true
            )
        },
        confirmButton = {
            Button(onClick = { if (name.isNotBlank()) onConfirm(name.trim()) }) {
                Text("Əlavə et")
            }
        },
        dismissButton = {
            TextButton(onClick = onDismiss) { Text("Ləğv et") }
        }
    )
}
