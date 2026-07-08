package com.dhrs.app.repository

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
                    Resource.Error("Session expired. Please login again.")
                }
                else -> Resource.Error("Failed to load notifications (${response.code()})")
            }
        } catch (e: Exception) {
            Resource.Error("Network error: ${e.localizedMessage}")
        }
    }

    suspend fun markAllRead(): Resource<Unit> {
        return try {
            val response = api.markAllRead()
            if (response.isSuccessful) {
                Resource.Success(Unit)
            } else {
                Resource.Error("Failed to mark as read (${response.code()})")
            }
        } catch (e: Exception) {
            Resource.Error("Network error: ${e.localizedMessage}")
        }
    }
}
