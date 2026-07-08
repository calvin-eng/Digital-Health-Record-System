package com.dhrs.app.data.remote.dto

import com.squareup.moshi.Json
import com.squareup.moshi.JsonClass

@JsonClass(generateAdapter = false)
data class ChildResponse(
    @Json(name = "id") val id: Int,
    @Json(name = "name") val name: String,
    @Json(name = "dob") val dob: String,
    @Json(name = "gender") val gender: String,
    @Json(name = "birth_weight_kg") val birthWeightKg: Double?,
    @Json(name = "age_months") val ageMonths: Int,
    @Json(name = "vaccinations") val vaccinations: List<VaccinationResponse>
)

@JsonClass(generateAdapter = false)
data class VaccinationResponse(
    @Json(name = "id") val id: Int,
    @Json(name = "vaccine_name") val vaccineName: String,
    @Json(name = "date_given") val dateGiven: String,
    @Json(name = "next_due") val nextDue: String?,
    @Json(name = "is_due") val isDue: Boolean
)
