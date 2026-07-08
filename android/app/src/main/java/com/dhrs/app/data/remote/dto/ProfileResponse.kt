package com.dhrs.app.data.remote.dto

import com.squareup.moshi.Json
import com.squareup.moshi.JsonClass

@JsonClass(generateAdapter = false)
data class ProfileResponse(
    @Json(name = "avatar_url") val avatarUrl: String?,
    @Json(name = "message") val message: String? = null
)
