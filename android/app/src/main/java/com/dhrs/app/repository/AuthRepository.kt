package com.dhrs.app.repository

import android.util.Log
import com.dhrs.app.R
import com.dhrs.app.data.local.TokenManager
import com.dhrs.app.data.remote.api.AuthApi
import com.dhrs.app.data.remote.dto.LoginRequest
import com.dhrs.app.data.remote.dto.UserDto
import com.dhrs.app.util.Resource
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.withTimeoutOrNull

class AuthRepository(
    private val authApi: AuthApi,
    private val tokenManager: TokenManager
) {

    private var cachedUser: UserDto? = null

    suspend fun login(email: String, password: String): Resource<UserDto> {
        return try {
            val response = authApi.login(LoginRequest(email, password))
            if (response.isSuccessful) {
                val body = response.body()!!
                tokenManager.saveToken(body.token)
                tokenManager.saveRole(body.user.role)
                tokenManager.saveUserInfo(body.user.name, body.user.email, body.user.phone)
                if (body.user.avatarUrl != null) {
                    tokenManager.saveAvatarUrl(body.user.avatarUrl!!)
                }
                cachedUser = body.user
                Resource.Success(body.user)
            } else {
                val errorMsg = when (response.code()) {
                    401 -> R.string.err_invalid_credentials
                    403 -> R.string.err_account_deactivated
                    else -> R.string.err_login_failed
                }
                Resource.Error(errorMsg)
            }
        } catch (e: Exception) {
            Resource.Error(R.string.network_error)
        }
    }

    suspend fun logout() {
        try {
            authApi.logout()
        } catch (_: Exception) { }
        tokenManager.clearToken()
        cachedUser = null
    }

    /**
     * Launch-time session gate (read locally, never touches the network). A stored
     * parent session is trusted immediately so the splash can release without
     * waiting on the server; revalidation happens in the background via
     * [revalidateSession].
     */
    suspend fun hasLocalSession(): Boolean {
        // A DataStore `data.first()` read must NEVER hold the splash hostage. If
        // the preferences file or the DataStore actor wedges for any reason, fall
        // back to "no session" after a short hard bound instead of hanging.
        val result = try {
            withTimeoutOrNull(SESSION_GATE_TIMEOUT_MS) {
                val token = tokenManager.getToken()
                if (token == null) return@withTimeoutOrNull false
                (tokenManager.getRole() ?: "") == "parent"
            }
        } catch (e: Exception) {
            Log.w(TAG, "hasLocalSession() read failed: ${e.message}")
            false
        }
        if (result == null) {
            Log.w(TAG, "hasLocalSession() timed out after ${SESSION_GATE_TIMEOUT_MS}ms; treating as no session")
            return false
        }
        return result
    }

    /**
     * Background revalidation of the stored token via `GET /me`. Returns false
     * only when the server explicitly rejects the token (401), in which case the
     * session is cleared so the app falls back to Login. Network/server errors
     * keep the trusted local session (offline-friendly); a 2xx response refreshes
     * the stored profile data.
     */
    suspend fun revalidateSession(): Boolean {
        return try {
            val response = authApi.getMe()
            when {
                response.isSuccessful -> {
                    val body = response.body()
                    if (body != null) {
                        cachedUser = body
                        tokenManager.saveRole(body.role)
                        tokenManager.saveUserInfo(body.name, body.email, body.phone)
                        if (body.avatarUrl != null) {
                            tokenManager.saveAvatarUrl(body.avatarUrl!!)
                        }
                    }
                    true
                }
                response.code() == 401 -> {
                    tokenManager.clearToken()
                    cachedUser = null
                    false
                }
                else -> {
                    // Server error / maintenance: keep the trusted local session.
                    true
                }
            }
        } catch (_: Exception) {
            // Offline: keep the trusted local session.
            true
        }
    }

    suspend fun isLoggedIn(): Boolean {
        return tokenManager.getToken() != null
    }

    suspend fun getRole(): String? {
        return tokenManager.getRole()
    }

    fun getRoleFlow() = tokenManager.roleFlow

    val avatarUrlFlow: Flow<String?> = tokenManager.avatarUrlFlow

    fun getCachedUser(): UserDto? = cachedUser

    suspend fun getAvatarUrl(): String? = tokenManager.getAvatarUrl()

    suspend fun saveAvatarUrl(url: String) {
        tokenManager.saveAvatarUrl(url)
    }

    suspend fun clearAvatarUrl() {
        tokenManager.clearAvatarUrl()
    }

    suspend fun getUserName(): String? = tokenManager.getUserName()

    suspend fun getUserEmail(): String? = tokenManager.getUserEmail()

    suspend fun getUserPhone(): String? = tokenManager.getUserPhone()

    suspend fun saveUserInfo(name: String, email: String, phone: String?) {
        tokenManager.saveUserInfo(name, email, phone)
        cachedUser = cachedUser?.copy(name = name, email = email, phone = phone)
    }

    companion object {
        private const val TAG = "DHRS.AuthRepository"
        private const val SESSION_GATE_TIMEOUT_MS = 3_000L
    }
}
