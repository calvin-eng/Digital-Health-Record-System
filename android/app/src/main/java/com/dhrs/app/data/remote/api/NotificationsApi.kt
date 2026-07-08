package com.dhrs.app.data.remote.api

import com.dhrs.app.data.remote.dto.NotificationResponse
import retrofit2.Response
import retrofit2.http.GET
import retrofit2.http.POST

interface NotificationsApi {
    @GET("notifications")
    suspend fun getNotifications(): Response<List<NotificationResponse>>

    @POST("notifications/read")
    suspend fun markAllRead(): Response<Unit>
}
