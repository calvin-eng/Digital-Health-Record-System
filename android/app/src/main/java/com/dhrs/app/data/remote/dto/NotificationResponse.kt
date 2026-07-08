package com.dhrs.app.data.remote.dto

import com.squareup.moshi.Json
import com.squareup.moshi.JsonClass

@JsonClass(generateAdapter = false)
data class NotificationResponse(
    @Json(name = "id") val id: String,
    @Json(name = "type") val type: String,
    @Json(name = "message") val message: String,
    @Json(name = "read_at") val readAt: String?,
    @Json(name = "created_at") val createdAt: String
)
