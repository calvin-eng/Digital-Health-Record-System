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
import androidx.compose.ui.Modifier
import androidx.core.os.LocaleListCompat
import androidx.core.splashscreen.SplashScreen.Companion.installSplashScreen
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.compose.rememberNavController
import com.dhrs.app.ui.navigation.NavGraph
import com.dhrs.app.ui.theme.DHRSTheme
import com.dhrs.app.ui.viewmodel.LanguageViewModel
import kotlinx.coroutines.runBlocking

class MainActivity : AppCompatActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        installSplashScreen()
        super.onCreate(savedInstanceState)
        val app = application as DHRSApplication
        val lang = runBlocking { app.languageManager.getLanguage() }
        AppCompatDelegate.setApplicationLocales(
            LocaleListCompat.forLanguageTags(lang)
        )
        setContent {
            val langViewModel: LanguageViewModel = viewModel()
            val currentLang by langViewModel.currentLanguage.collectAsState()
            DHRSTheme {
                Surface(
                    modifier = Modifier.fillMaxSize(),
                    color = MaterialTheme.colorScheme.background
                ) {
                    val navController = rememberNavController()
                    NavGraph(
                        navController = navController,
                        app = app,
                        currentLanguage = currentLang,
                        onToggleLanguage = langViewModel::toggleLanguage
                    )
                }
            }
        }
    }
}
