package com.dhrs.app.data.remote.dto

import com.squareup.moshi.Json
import com.squareup.moshi.JsonClass

@JsonClass(generateAdapter = false)
data class ParentBadgeResponse(
    @Json(name = "tier") val tier: String,
    @Json(name = "stars") val stars: Int,
    @Json(name = "attendance_rate") val attendanceRate: Int,
    @Json(name = "completed") val completed: Int,
    @Json(name = "missed") val missed: Int
)
