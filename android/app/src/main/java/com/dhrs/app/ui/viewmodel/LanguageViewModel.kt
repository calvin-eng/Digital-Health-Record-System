package com.dhrs.app.ui.viewmodel

import android.app.Application
import androidx.appcompat.app.AppCompatDelegate
import androidx.core.os.LocaleListCompat
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.dhrs.app.DHRSApplication
import kotlinx.coroutines.flow.SharingStarted
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.stateIn
import kotlinx.coroutines.launch

class LanguageViewModel(application: Application) : AndroidViewModel(application) {

    private val langManager = (application as DHRSApplication).languageManager

    val currentLanguage: StateFlow<String> = langManager.getLanguageFlow()
        .stateIn(viewModelScope, SharingStarted.Eagerly, "en")

    fun toggleLanguage() {
        viewModelScope.launch {
            val current = langManager.getLanguage()
            val next = if (current == "en") "sw" else "en"
            langManager.saveLanguage(next)
            AppCompatDelegate.setApplicationLocales(
                LocaleListCompat.forLanguageTags(next)
            )
        }
    }
}
