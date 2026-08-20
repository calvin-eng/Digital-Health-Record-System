package com.dhrs.app

import android.os.Bundle
import android.util.Log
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
import kotlinx.coroutines.withTimeoutOrNull

class MainActivity : AppCompatActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        val splashScreen = installSplashScreen()
        super.onCreate(savedInstanceState)
        Log.d(TAG, "MainActivity.onCreate start")
        val app = application as DHRSApplication
        val lang = runCatching {
            runBlocking {
                withTimeoutOrNull(1_500) { app.languageManager.getLanguage() }
            }
        }.getOrNull() ?: run {
            Log.w(TAG, "language read failed/timed out; defaulting to en")
            "en"
        }
        Log.d(TAG, "language read done: $lang")
        AppCompatDelegate.setApplicationLocales(
            LocaleListCompat.forLanguageTags(lang)
        )

        var isSessionChecked by mutableStateOf(false)
        var startDestination by mutableStateOf(Routes.LOGIN)
        splashScreen.setKeepOnScreenCondition { !isSessionChecked }
        Log.d(TAG, "splash keep-on-screen condition wired")

        val authRepository = AuthRepository(app.networkModule.authApi, app.tokenManager)
        lifecycleScope.launch {
            try {
                // Decide the start destination from the LOCAL session only, so the
                // splash never blocks on a network round-trip. Revalidation of the
                // stored token runs in the background below.
                val hasSession = withContext(Dispatchers.IO) {
                    val started = System.currentTimeMillis()
                    Log.d(TAG, "session gate: read start")
                    val result = withTimeoutOrNull(3_000) { authRepository.hasLocalSession() } ?: run {
                        Log.w(TAG, "session gate: timeout after 3s; treating as no session")
                        false
                    }
                    Log.d(TAG, "session gate: read done hasSession=$result in ${System.currentTimeMillis() - started}ms")
                    result
                }
                startDestination = if (hasSession) Routes.HOME else Routes.LOGIN
                isSessionChecked = true
                Log.d(TAG, "session gate: splash released, startDestination=$startDestination")

                if (hasSession) {
                    // Revalidate the stored token without holding the splash. Only a
                    // real 401 drops the session and falls back to Login.
                    Log.d(TAG, "revalidate: background revalidation start")
                    val stillValid = withContext(Dispatchers.IO) {
                        withTimeoutOrNull(5_000) { authRepository.revalidateSession() } ?: true
                    }
                    if (!stillValid) {
                        Log.d(TAG, "revalidate: 401 detected, dropping to Login")
                        startDestination = Routes.LOGIN
                        recreate()
                    } else {
                        Log.d(TAG, "revalidate: session kept")
                    }
                }
            } catch (e: kotlinx.coroutines.CancellationException) {
                throw e
            } catch (e: Exception) {
                // Never leave the splash in place: any unexpected error falls back
                // to the safest destination (Login) and still releases the splash.
                Log.e(TAG, "session init failed, releasing to Login", e)
                startDestination = Routes.LOGIN
                isSessionChecked = true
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

    companion object {
        private const val TAG = "DHRS.MainActivity"
    }
}