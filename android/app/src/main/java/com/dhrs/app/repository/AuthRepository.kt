package com.dhrs.app.repository

import com.dhrs.app.data.local.TokenManager
import com.dhrs.app.data.remote.api.AuthApi
import com.dhrs.app.data.remote.dto.LoginRequest
import com.dhrs.app.data.remote.dto.UserDto
import com.dhrs.app.util.Resource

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

    suspend fun isLoggedIn(): Boolean {
        return tokenManager.getToken() != null
    }
}
