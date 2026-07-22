package com.dhrs.app.data.local

import android.content.Context
import androidx.datastore.core.DataStore
import androidx.datastore.preferences.core.Preferences
import androidx.datastore.preferences.core.edit
import androidx.datastore.preferences.core.stringPreferencesKey
import androidx.datastore.preferences.preferencesDataStore
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.first
import kotlinx.coroutines.flow.map

private val Context.langDataStore: DataStore<Preferences> by preferencesDataStore(name = "lang_prefs")

class LanguageManager(private val context: Context) {

    companion object {
        private val LANGUAGE_KEY = stringPreferencesKey("app_language")
    }

    fun getLanguageFlow(): Flow<String> = context.langDataStore.data.map {
        it[LANGUAGE_KEY] ?: "en"
    }

    suspend fun getLanguage(): String {
        return context.langDataStore.data.first()[LANGUAGE_KEY] ?: "en"
    }

    suspend fun saveLanguage(lang: String) {
        context.langDataStore.edit { it[LANGUAGE_KEY] = lang }
    }
}
