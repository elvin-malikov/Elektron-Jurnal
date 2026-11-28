package com.example

import android.content.Context
import androidx.test.core.app.ApplicationProvider
import com.example.data.api.ApiClient
import com.example.data.repository.JournalRepository
import com.example.data.storage.SessionManager
import kotlinx.coroutines.runBlocking
import org.junit.Assert.*
import org.junit.Test
import org.junit.runner.RunWith
import org.robolectric.RobolectricTestRunner
import org.robolectric.annotation.Config

@RunWith(RobolectricTestRunner::class)
@Config(sdk = [36])
class ExampleRobolectricTest {

    @Test
    fun `read string from context`() {
        val context = ApplicationProvider.getApplicationContext<Context>()
        val appName = context.getString(R.string.app_name)
        assertEquals("Elektron Jurnal", appName)
    }

    @Test
    fun `admin login in demo mode succeeds`() = runBlocking {
        val context = ApplicationProvider.getApplicationContext<Context>()
        val sessionManager = SessionManager(context).apply { isDemoMode = true }
        val apiClient = ApiClient(sessionManager)
        val repository = JournalRepository(sessionManager, apiClient)

        val result = repository.login("admin", "password123")
        assertTrue(result.isSuccess)
        val user = result.getOrNull()
        assertNotNull(user)
        assertTrue(user!!.isAdmin)
        assertEquals("administrator", user.role)
    }

    @Test
    fun `student login is strictly rejected`() = runBlocking {
        val context = ApplicationProvider.getApplicationContext<Context>()
        val sessionManager = SessionManager(context)
        val apiClient = ApiClient(sessionManager)
        val repository = JournalRepository(sessionManager, apiClient)

        val result = repository.login("student_test", "12345678")
        assertTrue(result.isFailure)
        assertTrue(result.exceptionOrNull()?.message?.contains("Tələbə kabineti") == true)
    }

    @Test
    fun `inactive teacher login is blocked`() = runBlocking {
        val context = ApplicationProvider.getApplicationContext<Context>()
        val sessionManager = SessionManager(context).apply { isDemoMode = true }
        val apiClient = ApiClient(sessionManager)
        val repository = JournalRepository(sessionManager, apiClient)

        val result = repository.login("leyla_q", "12345678")
        assertTrue(result.isFailure)
        assertTrue(result.exceptionOrNull()?.message?.contains("deaktiv") == true)
    }
}
