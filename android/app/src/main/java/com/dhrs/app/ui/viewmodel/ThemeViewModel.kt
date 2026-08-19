package com.dhrs.app.ui.viewmodel

import android.app.Application
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.dhrs.app.DHRSApplication
import kotlinx.coroutines.flow.SharingStarted
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.stateIn
import kotlinx.coroutines.launch

class ThemeViewModel(application: Application) : AndroidViewModel(application) {

    private val themeManager = (application as DHRSApplication).themeManager

    val isDark: StateFlow<Boolean> = themeManager.getDarkModeFlow()
        .stateIn(viewModelScope, SharingStarted.Eagerly, false)

    fun toggleDarkTheme() {
        viewModelScope.launch {
            themeManager.saveDarkMode(!themeManager.isDarkMode())
        }
    }
}