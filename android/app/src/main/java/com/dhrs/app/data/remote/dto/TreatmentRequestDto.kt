package com.dhrs.app.data.remote.dto

import com.squareup.moshi.Json
import com.squareup.moshi.JsonClass

@JsonClass(generateAdapter = false)
data class TreatmentRequestDto(
    @Json(name = "symptom") val symptom: String = "other",
    @Json(name = "custom_symptom") val customSymptom: String,
    @Json(name = "preferred_date") val preferredDate: String,
    @Json(name = "notes") val notes: String?
)

@JsonClass(generateAdapter = false)
data class TreatmentRequestResponse(
    @Json(name = "message") val message: String?
)
