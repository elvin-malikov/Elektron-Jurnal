package com.example

import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.compose.BackHandler
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.compose.animation.Crossfade
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.padding
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Modifier
import androidx.lifecycle.viewmodel.compose.viewModel
import com.example.data.api.ApiClient
import com.example.data.repository.JournalRepository
import com.example.data.storage.SessionManager
import com.example.ui.screens.AdminHomeScreen
import com.example.ui.screens.LoginScreen
import com.example.ui.screens.TeacherHomeScreen
import com.example.ui.theme.MyApplicationTheme
import com.example.ui.viewmodel.AppScreen
import com.example.ui.viewmodel.JournalViewModel

class MainActivity : ComponentActivity() {

    private lateinit var sessionManager: SessionManager
    private lateinit var apiClient: ApiClient
    private lateinit var repository: JournalRepository

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        enableEdgeToEdge()

        sessionManager = SessionManager(applicationContext)
        apiClient = ApiClient(sessionManager)
        repository = JournalRepository(sessionManager, apiClient)

        setContent {
            MyApplicationTheme {
                val viewModel: JournalViewModel = viewModel {
                    JournalViewModel(repository, sessionManager)
                }

                val currentScreen by viewModel.currentScreen.collectAsState()
                val uiMessage by viewModel.uiMessage.collectAsState()
                val snackbarHostState = remember { SnackbarHostState() }

                LaunchedEffect(uiMessage) {
                    uiMessage?.let {
                        snackbarHostState.showSnackbar(
                            message = it.message,
                            duration = SnackbarDuration.Short
                        )
                        viewModel.clearUiMessage()
                    }
                }

                Scaffold(
                    snackbarHost = { SnackbarHost(hostState = snackbarHostState) },
                    modifier = Modifier.fillMaxSize()
                ) { innerPadding ->
                    Box(modifier = Modifier.fillMaxSize().padding(innerPadding)) {
                        Crossfade(targetState = currentScreen, label = "ScreenTransition") { screen ->
                            when (screen) {
                                is AppScreen.Login -> {
                                    LoginScreen(viewModel = viewModel)
                                }
                                is AppScreen.AdminHome -> {
                                    BackHandler {
                                        // Pop to exit or stay on dashboard
                                    }
                                    AdminHomeScreen(viewModel = viewModel)
                                }
                                is AppScreen.TeacherHome -> {
                                    BackHandler {
                                        // Pop to exit or stay on dashboard
                                    }
                                    TeacherHomeScreen(viewModel = viewModel)
                                }
                            }
                        }
                    }
                }
            }
        }
    }
}
