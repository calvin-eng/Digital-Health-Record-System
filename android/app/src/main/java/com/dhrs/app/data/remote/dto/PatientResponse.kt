package com.dhrs.app.data.remote.dto

import com.squareup.moshi.Json
import com.squareup.moshi.JsonClass

@JsonClass(generateAdapter = false)
data class PatientResponse(
    @Json(name = "id") val id: Int,
    @Json(name = "reg_number") val regNumber: String,
    @Json(name = "name") val name: String,
    @Json(name = "dob") val dob: String,
    @Json(name = "gender") val gender: String,
    @Json(name = "phone") val phone: String,
    @Json(name = "address") val address: String,
    @Json(name = "patient_category") val patientCategory: String? = null
)
