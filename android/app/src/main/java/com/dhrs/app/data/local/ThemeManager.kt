package com.dhrs.app.data.local

import android.content.Context
import androidx.datastore.core.DataStore
import androidx.datastore.preferences.core.Preferences
import androidx.datastore.preferences.core.booleanPreferencesKey
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.preferencesDataStore
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.flow.map

private val Context.themeDataStore: DataStore<Preferences> by preferencesDataStore(name = "theme_prefs")

/**
 * Persists the manual dark-mode choice. The app deliberately ignores system dark mode;
 * users pick a theme from the header moon/sun toggle.
 */
class ThemeManager(private val context: Context) {

    companion object {
        private val DARK_MODE_KEY = booleanPreferencesKey("dark_mode")
    }

    fun getDarkModeFlow(): Flow<Boolean> = context.themeDataStore.data.map {
        it[DARK_MODE_KEY] ?: false
    }

    suspend fun isDarkMode(): Boolean {
        return context.themeDataStore.data.first()[DARK_MODE_KEY] ?: false
    }

    suspend fun saveDarkMode(enabled: Boolean) {
        context.themeDataStore.edit { it[DARK_MODE_KEY] = enabled }
    }
}