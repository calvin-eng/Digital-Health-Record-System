package com.dhrs.app.data.remote.dto

import com.squareup.moshi.Json
import com.squareup.moshi.JsonClass

@JsonClass(generateAdapter = false)
data class MaternalProgressResponse(
    @Json(name = "category") val category: String?,
    @Json(name = "visits_completed") val visitsCompleted: Int,
    @Json(name = "visits_recommended") val visitsRecommended: Int,
    @Json(name = "is_complete") val isComplete: Boolean,
    @Json(name = "next_visit") val nextVisit: NextVisit?
) {
    @JsonClass(generateAdapter = false)
    data class NextVisit(
        @Json(name = "date") val date: String?,
        @Json(name = "is_confirmed") val isConfirmed: Boolean,
        @Json(name = "appointment_id") val appointmentId: Int?
    )
}
