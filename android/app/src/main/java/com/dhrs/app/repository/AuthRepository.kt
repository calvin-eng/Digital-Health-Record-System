package com.dhrs.app.repository

import com.dhrs.app.data.local.TokenManager
import com.dhrs.app.data.remote.api.AuthApi
import com.dhrs.app.data.remote.dto.LoginRequest
import com.dhrs.app.data.remote.dto.UserDto
import com.dhrs.app.util.Resource
import kotlinx.coroutines.flow.Flow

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
                    401 -> "Invalid email or password"
                    403 -> "Account deactivated or not authorized"
                    else -> "Login failed (${response.code()})"
                }
                Resource.Error(errorMsg)
            }
        } catch (e: Exception) {
            Resource.Error("Network error: ${e.localizedMessage}")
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
     * Launch-time session restore (Phase B). Revalidates a persisted token against
     * `GET /me`. A 401 clears the session (stale/expired token); a network failure
     * keeps the stored session so the app works offline. Returns true when the user
     * may enter the app (parent role).
     */
    suspend fun restoreSession(): Boolean {
        if (tokenManager.getToken() == null) return false
        return try {
            val response = authApi.getMe()
            when {
                response.isSuccessful -> {
                    val body = response.body()
                    if (body == null) {
                        (tokenManager.getRole() ?: "") == "parent"
                    } else {
                        cachedUser = body
                        tokenManager.saveRole(body.role)
                        tokenManager.saveUserInfo(body.name, body.email, body.phone)
                        if (body.avatarUrl != null) {
                            tokenManager.saveAvatarUrl(body.avatarUrl!!)
                        }
                        body.role == "parent"
                    }
                }
                response.code() == 401 -> {
                    tokenManager.clearToken()
                    cachedUser = null
                    false
                }
                else -> {
                    // Server error / maintenance: trust the stored session and role.
                    (tokenManager.getRole() ?: "") == "parent"
                }
            }
        } catch (_: Exception) {
            // Offline: trust the stored session and role.
            (tokenManager.getRole() ?: "") == "parent"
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
}
