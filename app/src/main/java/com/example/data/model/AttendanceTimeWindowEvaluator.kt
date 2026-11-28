package com.example.data.model

import java.text.SimpleDateFormat
import java.util.Calendar
import java.util.Date
import java.util.Locale

data class ServerClockSnapshot(
    val date: String,      // YYYY-MM-DD
    val timeHms: String,   // HH:mm:ss
    val timeHm: String     // HH:mm
)

data class AttendanceLockStatus(
    val isLocked: Boolean,
    val isTimeLocked: Boolean,
    val reason: String?,
    val message: String?
)

/**
 * Pure Kotlin evaluator that mirrors the exact WordPress Elektron Jurnal v1.8.4
 * attendance time-window rules:
 * - Administrators are never locked.
 * - Teachers may only record attendance for the current server day (`YYYY-MM-DD`).
 * - Empty/unconfigured time windows are open without time restrictions on the current day.
 * - Configured windows (`HH:mm`–`HH:mm`) support midnight crossing and automatically close
 *   as soon as server clock passes `end` (`nowHm > end`).
 */
object AttendanceTimeWindowEvaluator {

    private val hhmmRegex = Regex("^\\d{2}:\\d{2}$")

    fun isValidTimeFormat(value: String): Boolean {
        val trimmed = value.trim()
        if (!hhmmRegex.matches(trimmed)) return false
        val parts = trimmed.split(":")
        val h = parts[0].toIntOrNull() ?: return false
        val m = parts[1].toIntOrNull() ?: return false
        return h in 0..23 && m in 0..59
    }

    /**
     * Advances a server-provided date (`YYYY-MM-DD`) and time (`HH:mm:ss` or `HH:mm`)
     * by [elapsedSeconds] without depending on the device's local timezone.
     */
    fun advanceServerClock(
        serverDate: String?,
        serverTime: String?,
        elapsedSeconds: Long
    ): ServerClockSnapshot {
        val safeElapsed = elapsedSeconds.coerceAtLeast(0L)
        if (serverDate.isNullOrBlank() || serverTime.isNullOrBlank()) {
            val now = Date()
            val dateStr = SimpleDateFormat("yyyy-MM-dd", Locale.US).format(now)
            val hmsStr = SimpleDateFormat("HH:mm:ss", Locale.US).format(now)
            return ServerClockSnapshot(dateStr, hmsStr, hmsStr.take(5))
        }

        val dateParts = serverDate.trim().split("-")
        val timeParts = serverTime.trim().split(":")
        if (dateParts.size != 3 || timeParts.size < 2) {
            val now = Date()
            val dateStr = SimpleDateFormat("yyyy-MM-dd", Locale.US).format(now)
            val hmsStr = SimpleDateFormat("HH:mm:ss", Locale.US).format(now)
            return ServerClockSnapshot(dateStr, hmsStr, hmsStr.take(5))
        }

        val year = dateParts[0].toIntOrNull() ?: 2026
        val month = (dateParts[1].toIntOrNull() ?: 1) - 1
        val day = dateParts[2].toIntOrNull() ?: 1
        val hour = timeParts[0].toIntOrNull() ?: 0
        val minute = timeParts[1].toIntOrNull() ?: 0
        val second = timeParts.getOrNull(2)?.toIntOrNull() ?: 0

        val cal = Calendar.getInstance(Locale.US).apply {
            set(Calendar.YEAR, year)
            set(Calendar.MONTH, month)
            set(Calendar.DAY_OF_MONTH, day)
            set(Calendar.HOUR_OF_DAY, hour)
            set(Calendar.MINUTE, minute)
            set(Calendar.SECOND, second)
            set(Calendar.MILLISECOND, 0)
            add(Calendar.SECOND, safeElapsed.toInt())
        }

        val outDate = String.format(
            Locale.US,
            "%04d-%02d-%02d",
            cal.get(Calendar.YEAR),
            cal.get(Calendar.MONTH) + 1,
            cal.get(Calendar.DAY_OF_MONTH)
        )
        val outHms = String.format(
            Locale.US,
            "%02d:%02d:%02d",
            cal.get(Calendar.HOUR_OF_DAY),
            cal.get(Calendar.MINUTE),
            cal.get(Calendar.SECOND)
        )
        return ServerClockSnapshot(
            date = outDate,
            timeHms = outHms,
            timeHm = outHms.take(5)
        )
    }

    /**
     * Checks if a time window is open at [nowHm] (`HH:mm`), matching WordPress `attendance_window()`.
     */
    fun isWindowOpen(window: AttendanceTimeWindow?, nowHm: String): Boolean {
        if (window == null) return true
        val start = window.start.trim()
        val end = window.end.trim()
        if (!window.configured || start.isEmpty() || end.isEmpty()) {
            return true
        }
        return if (start <= end) {
            nowHm >= start && nowHm <= end
        } else {
            // Window crosses midnight (e.g., 23:00–01:00)
            nowHm >= start || nowHm <= end
        }
    }

    /**
     * Computes remaining seconds until the configured window closes (inclusive of the full `end` minute,
     * i.e. closes when clock reaches `end:59` + 1s). Returns null if unconfigured or already closed.
     */
    fun remainingSecondsUntilClose(window: AttendanceTimeWindow?, nowHms: String): Long? {
        if (window == null || !window.configured || window.start.isBlank() || window.end.isBlank()) {
            return null
        }
        val nowHm = nowHms.take(5)
        if (!isWindowOpen(window, nowHm)) return null

        val nowSec = parseHmsToSeconds(nowHms) ?: return null
        val endParts = window.end.trim().split(":")
        val endH = endParts.getOrNull(0)?.toIntOrNull() ?: return null
        val endM = endParts.getOrNull(1)?.toIntOrNull() ?: return null
        // Because WordPress checks `nowHm <= end`, the last open second is `endH:endM:59`, closing at `(endH:endM:59) + 1s`.
        val closeSec = endH * 3600L + (endM + 1) * 60L

        var diff = closeSec - nowSec
        if (diff < 0) {
            // Midnight crossing: close time is tomorrow
            diff += 24L * 3600L
        }
        return diff.coerceAtLeast(0L)
    }

    fun formatRemainingTime(seconds: Long): String {
        val hrs = seconds / 3600
        val mins = (seconds % 3600) / 60
        val secs = seconds % 60
        return when {
            hrs > 0 -> String.format(Locale.US, "%d saat %02d dəq %02d san", hrs, mins, secs)
            mins > 0 -> String.format(Locale.US, "%d dəq %02d san", mins, secs)
            else -> String.format(Locale.US, "%d san", secs)
        }
    }

    fun evaluateLockStatus(
        selectedDate: String,
        serverClock: ServerClockSnapshot,
        window: AttendanceTimeWindow?,
        alreadySaved: Boolean,
        isAdmin: Boolean
    ): AttendanceLockStatus {
        if (isAdmin) {
            return AttendanceLockStatus(
                isLocked = false,
                isTimeLocked = false,
                reason = null,
                message = null
            )
        }

        if (selectedDate != serverClock.date) {
            return AttendanceLockStatus(
                isLocked = true,
                isTimeLocked = true,
                reason = "wrong_date",
                message = "Müəllim davamiyyəti yalnız dərsin keçirildiyi gün yaza bilər; bu tarix üçün qeyd bağlıdır. Cədvəl yalnız oxumaq üçündür."
            )
        }

        if (window != null && window.configured && !isWindowOpen(window, serverClock.timeHm)) {
            val isBefore = (window.start <= window.end) && (serverClock.timeHm < window.start)
            val msg = if (isBefore) {
                "Bu dərs saatı üçün davamiyyət vaxtı hələ başlamayıb. Təyin edilmiş vaxt: ${window.start}–${window.end}. Cədvəl yalnız oxumaq üçündür."
            } else {
                "Bu dərs saatının davamiyyət vaxtı bitib. Təyin edilmiş vaxt: ${window.start}–${window.end}. Cədvəl yalnız oxumaq üçündür."
            }
            return AttendanceLockStatus(
                isLocked = true,
                isTimeLocked = true,
                reason = if (isBefore) "window_not_started" else "window_closed",
                message = msg
            )
        }

        if (alreadySaved) {
            return AttendanceLockStatus(
                isLocked = true,
                isTimeLocked = false,
                reason = "already_saved",
                message = "Bu dərsin davamiyyəti artıq yadda saxlanılıb və dəyişdirilə bilməz. Düzəliş üçün administratora müraciət edin."
            )
        }

        return AttendanceLockStatus(
            isLocked = false,
            isTimeLocked = false,
            reason = null,
            message = null
        )
    }

    private fun parseHmsToSeconds(hms: String): Long? {
        val parts = hms.trim().split(":")
        val h = parts.getOrNull(0)?.toLongOrNull() ?: return null
        val m = parts.getOrNull(1)?.toLongOrNull() ?: return null
        val s = parts.getOrNull(2)?.toLongOrNull() ?: 0L
        return h * 3600L + m * 60L + s
    }
}
