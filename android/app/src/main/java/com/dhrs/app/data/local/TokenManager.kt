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

private val Context.tokenDataStore: DataStore<Preferences> by preferencesDataStore(name = "auth_prefs")

class TokenManager(private val context: Context) {

    companion object {
        private val TOKEN_KEY = stringPreferencesKey("auth_token")
        private val ROLE_KEY = stringPreferencesKey("user_role")
        private val USER_NAME_KEY = stringPreferencesKey("user_name")
        private val USER_EMAIL_KEY = stringPreferencesKey("user_email")
        private val USER_PHONE_KEY = stringPreferencesKey("user_phone")
        private val AVATAR_URL_KEY = stringPreferencesKey("avatar_url")
    }

    val tokenFlow: Flow<String?> = context.tokenDataStore.data.map { it[TOKEN_KEY] }
    val roleFlow: Flow<String?> = context.tokenDataStore.data.map { it[ROLE_KEY] }
    val avatarUrlFlow: Flow<String?> = context.tokenDataStore.data.map { it[AVATAR_URL_KEY] }

    suspend fun getToken(): String? {
        return context.tokenDataStore.data.first()[TOKEN_KEY]
    }

    suspend fun getRole(): String? {
        return context.tokenDataStore.data.first()[ROLE_KEY]
    }

    suspend fun getUserName(): String? {
        return context.tokenDataStore.data.first()[USER_NAME_KEY]
    }

    suspend fun getUserEmail(): String? {
        return context.tokenDataStore.data.first()[USER_EMAIL_KEY]
    }

    suspend fun getUserPhone(): String? {
        return context.tokenDataStore.data.first()[USER_PHONE_KEY]
    }

    suspend fun getAvatarUrl(): String? {
        return context.tokenDataStore.data.first()[AVATAR_URL_KEY]
    }

    suspend fun saveToken(token: String) {
        context.tokenDataStore.edit { it[TOKEN_KEY] = token }
    }

    suspend fun saveRole(role: String) {
        context.tokenDataStore.edit { it[ROLE_KEY] = role }
    }

    suspend fun saveUserInfo(name: String, email: String, phone: String?) {
        context.tokenDataStore.edit {
            it[USER_NAME_KEY] = name
            it[USER_EMAIL_KEY] = email
            if (phone != null) it[USER_PHONE_KEY] = phone
        }
    }

    suspend fun saveAvatarUrl(url: String) {
        context.tokenDataStore.edit { it[AVATAR_URL_KEY] = url }
    }

    suspend fun clearAvatarUrl() {
        context.tokenDataStore.edit { it.remove(AVATAR_URL_KEY) }
    }

    suspend fun clearToken() {
        context.tokenDataStore.edit {
            it.remove(TOKEN_KEY)
            it.remove(ROLE_KEY)
            it.remove(USER_NAME_KEY)
            it.remove(USER_EMAIL_KEY)
            it.remove(USER_PHONE_KEY)
            it.remove(AVATAR_URL_KEY)
        }
    }
}
