package com.example.data.storage

import android.content.Context
import android.content.SharedPreferences
import com.example.data.model.User

class SessionManager(context: Context) {

    private val prefs: SharedPreferences = context.getSharedPreferences(PREF_NAME, Context.MODE_PRIVATE)

    companion object {
        private const val PREF_NAME = "elektron_jurnal_prefs"
        private const val KEY_SERVER_URL = "server_url"
        private const val KEY_AUTH_TOKEN = "auth_token"
        private const val KEY_USER_ID = "user_id"
        private const val KEY_USERNAME = "username"
        private const val KEY_DISPLAY_NAME = "display_name"
        private const val KEY_EMAIL = "email"
        private const val KEY_ROLE = "role"
        private const val KEY_IS_ADMIN = "is_admin"
        private const val KEY_IS_DEMO_MODE = "is_demo_mode"
        const val DEFAULT_SERVER_URL = "https://saytiniz.az"
    }

    var serverUrl: String
        get() = prefs.getString(KEY_SERVER_URL, DEFAULT_SERVER_URL) ?: DEFAULT_SERVER_URL
        set(value) = prefs.edit().putString(KEY_SERVER_URL, value.trimEnd('/')).apply()

    var authToken: String?
        get() = prefs.getString(KEY_AUTH_TOKEN, null)
        set(value) = prefs.edit().putString(KEY_AUTH_TOKEN, value).apply()

    var isDemoMode: Boolean
        get() = prefs.getBoolean(KEY_IS_DEMO_MODE, false)
        set(value) = prefs.edit().putBoolean(KEY_IS_DEMO_MODE, value).apply()

    fun saveUser(user: User, token: String?) {
        prefs.edit()
            .putString(KEY_AUTH_TOKEN, token)
            .putLong(KEY_USER_ID, user.id)
            .putString(KEY_USERNAME, user.username)
            .putString(KEY_DISPLAY_NAME, user.displayName)
            .putString(KEY_EMAIL, user.email)
            .putString(KEY_ROLE, user.role)
            .putBoolean(KEY_IS_ADMIN, user.isAdmin || user.role == "administrator")
            .apply()
    }

    fun getUser(): User? {
        val id = prefs.getLong(KEY_USER_ID, -1L)
        if (id == -1L) return null
        val username = prefs.getString(KEY_USERNAME, "") ?: ""
        val displayName = prefs.getString(KEY_DISPLAY_NAME, "") ?: ""
        val email = prefs.getString(KEY_EMAIL, null)
        val role = prefs.getString(KEY_ROLE, "ej_teacher") ?: "ej_teacher"
        val isAdmin = prefs.getBoolean(KEY_IS_ADMIN, role == "administrator")
        return User(id, username, displayName, email, role, isAdmin)
    }

    val isLoggedIn: Boolean
        get() = authToken != null && getUser() != null

    val isAdmin: Boolean
        get() = getUser()?.isAdmin == true || getUser()?.role == "administrator"

    fun clearSession() {
        prefs.edit()
            .remove(KEY_AUTH_TOKEN)
            .remove(KEY_USER_ID)
            .remove(KEY_USERNAME)
            .remove(KEY_DISPLAY_NAME)
            .remove(KEY_EMAIL)
            .remove(KEY_ROLE)
            .remove(KEY_IS_ADMIN)
            .apply()
    }
}
