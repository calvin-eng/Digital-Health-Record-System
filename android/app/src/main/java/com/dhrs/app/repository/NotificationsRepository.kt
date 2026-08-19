package com.dhrs.app.repository

import com.dhrs.app.R
import com.dhrs.app.data.local.TokenManager
import com.dhrs.app.data.remote.api.NotificationsApi
import com.dhrs.app.data.remote.dto.NotificationResponse
import com.dhrs.app.util.Resource

class NotificationsRepository(
    private val api: NotificationsApi,
    private val tokenManager: TokenManager
) {
    suspend fun getNotifications(): Resource<List<NotificationResponse>> {
        return try {
            val response = api.getNotifications()
            when (response.code()) {
                200 -> Resource.Success(response.body() ?: emptyList())
                401 -> {
                    tokenManager.clearToken()
                    Resource.Error(R.string.session_expired)
                }
                else -> Resource.Error(R.string.err_load_failed)
            }
        } catch (e: Exception) {
            Resource.Error(R.string.network_error)
        }
    }

    suspend fun markAllRead(): Resource<Unit> {
        return try {
            val response = api.markAllRead()
            if (response.isSuccessful) {
                Resource.Success(Unit)
            } else {
                Resource.Error(R.string.err_mark_read_failed)
            }
        } catch (e: Exception) {
            Resource.Error(R.string.network_error)
        }
    }
}