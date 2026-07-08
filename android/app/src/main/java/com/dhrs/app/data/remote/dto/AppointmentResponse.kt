package com.dhrs.app.data.remote.dto

import com.squareup.moshi.Json
import com.squareup.moshi.JsonClass

@JsonClass(generateAdapter = false)
data class AppointmentResponse(
    @Json(name = "id") val id: Int,
    @Json(name = "scheduled_at") val scheduledAt: String,
    @Json(name = "type") val type: String,
    @Json(name = "status") val status: String,
    @Json(name = "rch_staff") val rchStaff: String?,
    @Json(name = "notes") val notes: String?
)
