package com.example.data.api

import org.json.JSONObject

object WordPressErrorParser {

    fun formatException(e: Throwable): String {
        val rawMsg = e.message ?: e.localizedMessage ?: "Bilinməyən xəta baş verdi"
        return when {
            rawMsg.contains("JsonReader.setLenient", ignoreCase = true) ||
            rawMsg.contains("malformed JSON", ignoreCase = true) ||
            rawMsg.contains("JsonEncodingException", ignoreCase = true) ||
            rawMsg.contains("JsonDataException", ignoreCase = true) ||
            rawMsg.contains("Expected BEGIN_OBJECT", ignoreCase = true) -> {
                "Serverdən gözlənilən JSON cavabı alınmadı (LiteSpeed/WordPress HTML xəta səhifəsi qaytardı).\n\n" +
                "Düzəliş qaydası:\n" +
                "1. WordPress Paneli -> Ayarlar -> Daimi Keçidlər (Permalinks) bölməsindən 'Yazı adı' (Post name) seçib 'Yadda saxla' basın.\n" +
                "2. WordPress Paneli -> Pluginlər bölməsindən 'elektron-jurnal-mobile-api' pluginini aktivləşdirin.\n" +
                "3. Sayt ünvanının sonunda artıq '/wp-json' yazılmadığından əmin olun."
            }
            rawMsg.contains("Failed to connect", ignoreCase = true) ||
            rawMsg.contains("ConnectException", ignoreCase = true) ||
            rawMsg.contains("Unable to resolve host", ignoreCase = true) -> {
                "Serverə qoşulmaq mümkün olmadı. İnternet bağlantınızı və sayt ünvanını yoxlayın."
            }
            rawMsg.contains("SocketTimeoutException", ignoreCase = true) ||
            rawMsg.contains("timeout", ignoreCase = true) -> {
                "Server cavab vermə vaxtı bitdi (Timeout). Yenidən cəhd edin."
            }
            else -> rawMsg
        }
    }

    fun parse(code: Int, errorBody: String?, fallbackMessage: String = "Giriş uğursuz oldu"): String {
        if (errorBody.isNullOrBlank()) {
            return when (code) {
                404 -> "WordPress REST API marşrutu tapılmadı (Xəta 404).\n\nZəhmət olmasa yoxlayın:\n1. 'elektron-jurnal-mobile-api' plugini WordPress saytınızda aktivləşdirilibmi?\n2. WordPress Paneli -> Ayarlar -> Daimi Keçidlər (Permalinks) bölməsində 'Yazı adı' (Post name) seçib yadda saxlayın."
                401 -> "İstifadəçi adı və ya parol yanlışdır (401)."
                403 -> "Giriş qadağandır (403). Tələbə və ya deaktiv müəllim hesabları ilə mobil tətbiqə girişə icazə verilmir."
                500 -> "WordPress serverində daxili xəta baş verdi (500)."
                else -> "$fallbackMessage (Status: $code)"
            }
        }

        val trimmed = errorBody.trim()

        // Check if server returned raw HTML error (e.g., LiteSpeed 404 Not Found)
        if (trimmed.startsWith("<!DOCTYPE", ignoreCase = true) ||
            trimmed.startsWith("<html", ignoreCase = true) ||
            trimmed.contains("<title>404", ignoreCase = true) ||
            trimmed.contains("404 Not Found", ignoreCase = true) ||
            trimmed.contains("LiteSpeed", ignoreCase = true)
        ) {
            return when (code) {
                404 -> "WordPress REST API marşrutu tapılmadı (LiteSpeed 404 Not Found).\n\n" +
                       "Düzəliş qaydası:\n" +
                       "1. 'elektron-jurnal-mobile-api.zip' pluginini WordPress-də aktivləşdirin.\n" +
                       "2. WordPress Paneli -> Ayarlar -> Daimi Keçidlər (Permalinks) bölməsinə daxil olub 'Yazı adı' (Post name) seçin və 'Yadda saxla' basın.\n" +
                       "3. Sayt ünvanının sonunda artıq '/wp-json' yazılmadığından əmin olun (tətbiq bunu avtomatik idarə edir)."
                403 -> "Server təhlükəsizlik divarı (LiteSpeed / Firewall) sorğunu blokladı (403 Forbidden)."
                else -> "Serverdən HTML xəta cavabı alındı (Status: $code)."
            }
        }

        // Try parsing JSON error from WordPress REST API
        try {
            val json = JSONObject(trimmed)
            if (json.has("message")) {
                val msg = json.getString("message")
                return msg.replace(Regex("<[^>]*>"), "").trim()
            }
        } catch (_: Exception) {}

        return trimmed.replace(Regex("<[^>]*>"), "").take(250)
    }
}
