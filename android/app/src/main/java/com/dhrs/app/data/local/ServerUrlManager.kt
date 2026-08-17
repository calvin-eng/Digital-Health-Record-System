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

private val Context.serverDataStore: DataStore<Preferences> by preferencesDataStore(name = "server_prefs")

/**
 * Persists the runtime API base URL (dev builds only).
 * Staging/prod flavors never construct this with a custom override — the
 * default (BuildConfig.API_BASE_URL) is used and cannot be changed at runtime.
 */
class ServerUrlManager(
    private val context: Context,
    private val defaultUrl: String
) {

    companion object {
        private val SERVER_URL_KEY = stringPreferencesKey("server_url")
        private val SCHEME = Regex("^https?://", RegexOption.IGNORE_CASE)
    }

    val serverUrlFlow: Flow<String> = context.serverDataStore.data.map {
        it[SERVER_URL_KEY] ?: defaultUrl
    }

    suspend fun getServerUrl(): String {
        return context.serverDataStore.data.first()[SERVER_URL_KEY] ?: defaultUrl
    }

    suspend fun saveServerUrl(raw: String) {
        val trimmed = raw.trim()
        val normalized = when {
            trimmed.isEmpty() -> defaultUrl
            !SCHEME.containsMatchIn(trimmed) -> "http://$trimmed"
            else -> trimmed
        }.let { if (it.endsWith("/")) it else "$it/" }
        context.serverDataStore.edit { it[SERVER_URL_KEY] = normalized }
    }
}