package com.dhrs.app

import android.os.Bundle
import androidx.activity.compose.setContent
import androidx.appcompat.app.AppCompatActivity
import androidx.appcompat.app.AppCompatDelegate
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.core.os.LocaleListCompat
import androidx.core.splashscreen.SplashScreen.Companion.installSplashScreen
import androidx.lifecycle.lifecycleScope
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.compose.rememberNavController
import com.dhrs.app.repository.AuthRepository
import com.dhrs.app.ui.navigation.NavGraph
import com.dhrs.app.ui.navigation.Routes
import com.dhrs.app.ui.theme.DHRSTheme
import com.dhrs.app.ui.viewmodel.LanguageViewModel
import com.dhrs.app.ui.viewmodel.ThemeViewModel
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.runBlocking
import kotlinx.coroutines.withContext

class MainActivity : AppCompatActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        val splashScreen = installSplashScreen()
        super.onCreate(savedInstanceState)
        val app = application as DHRSApplication
        val lang = runBlocking { app.languageManager.getLanguage() }
        AppCompatDelegate.setApplicationLocales(
            LocaleListCompat.forLanguageTags(lang)
        )

        var isSessionChecked by mutableStateOf(false)
        var startDestination by mutableStateOf(Routes.LOGIN)
        splashScreen.setKeepOnScreenCondition { !isSessionChecked }

        val authRepository = AuthRepository(app.networkModule.authApi, app.tokenManager)
        lifecycleScope.launch {
            // Decide the start destination from the LOCAL session only, so the
            // splash never blocks on a network round-trip. Revalidation of the
            // stored token runs in the background below.
            val hasSession = withContext(Dispatchers.IO) { authRepository.hasLocalSession() }
            startDestination = if (hasSession) Routes.HOME else Routes.LOGIN
            isSessionChecked = true

            if (hasSession) {
                // Revalidate the stored token without holding the splash. Only a
                // real 401 drops the session and falls back to Login.
                val stillValid = withContext(Dispatchers.IO) { authRepository.revalidateSession() }
                if (!stillValid) {
                    startDestination = Routes.LOGIN
                    recreate()
                }
            }
        }

        setContent {
            val langViewModel: LanguageViewModel = viewModel()
            val currentLang by langViewModel.currentLanguage.collectAsState()
            val themeViewModel: ThemeViewModel = viewModel()
            val isDark by themeViewModel.isDark.collectAsState()
            DHRSTheme(darkTheme = isDark) {
                Surface(
                    modifier = Modifier.fillMaxSize(),
                    color = MaterialTheme.colorScheme.background
                ) {
                    val navController = rememberNavController()
                    NavGraph(
                        navController = navController,
                        app = app,
                        currentLanguage = currentLang,
                        onToggleLanguage = langViewModel::toggleLanguage,
                        darkTheme = isDark,
                        onToggleDarkTheme = themeViewModel::toggleDarkTheme,
                        startDestination = startDestination
                    )
                }
            }
        }
    }
}