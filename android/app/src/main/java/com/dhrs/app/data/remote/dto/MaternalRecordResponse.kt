package com.dhrs.app.data.remote.dto

import com.squareup.moshi.Json
import com.squareup.moshi.JsonClass

@JsonClass(generateAdapter = false)
data class MaternalRecordResponse(
    @Json(name = "id") val id: Int,
    @Json(name = "visit_date") val visitDate: String,
    @Json(name = "visit_type") val visitType: String,
    @Json(name = "gestation_weeks") val gestationWeeks: Int?,
    @Json(name = "weight_kg") val weightKg: Double?,
    @Json(name = "blood_pressure") val bloodPressure: String?,
    @Json(name = "hemoglobin") val hemoglobin: String?,
    @Json(name = "diagnosis") val diagnosis: String?,
    @Json(name = "treatment") val treatment: String?,
    @Json(name = "notes") val notes: String?
)
