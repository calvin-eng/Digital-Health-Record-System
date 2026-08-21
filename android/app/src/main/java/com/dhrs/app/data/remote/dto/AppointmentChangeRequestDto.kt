package com.dhrs.app.data.remote.dto

import com.squareup.moshi.Json
import com.squareup.moshi.JsonClass

@JsonClass(generateAdapter = false)
data class AppointmentChangeRequestDto(
    @Json(name = "reason") val reason: String,
    @Json(name = "custom_reason") val customReason: String?,
    @Json(name = "requested_date") val requestedDate: String?,
    @Json(name = "requested_time") val requestedTime: String?
)

@JsonClass(generateAdapter = false)
data class AppointmentChangeRequestResponse(
    @Json(name = "message") val message: String?
)
