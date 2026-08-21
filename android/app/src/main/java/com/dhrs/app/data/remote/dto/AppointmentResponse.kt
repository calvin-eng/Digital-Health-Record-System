package com.dhrs.app.data.remote.dto

import com.squareup.moshi.Json
import com.squareup.moshi.JsonClass

@JsonClass(generateAdapter = false)
data class AppointmentResponse(
    @Json(name = "id") val id: Int,
    @Json(name = "scheduled_at") val scheduledAt: String,
    @Json(name = "type") val type: String,
    @Json(name = "status") val status: String,
    @Json(name = "visit_sequence") val visitSequence: Int? = null,
    @Json(name = "rch_staff") val rchStaff: String?,
    @Json(name = "notes") val notes: String?,
    @Json(name = "notes_en") val notesEn: String? = null,
    @Json(name = "notes_sw") val notesSw: String? = null,
    @Json(name = "latest_change_request") val latestChangeRequest: LatestChangeRequest? = null
) {
    @JsonClass(generateAdapter = false)
    data class LatestChangeRequest(
        @Json(name = "status") val status: String,
        @Json(name = "reason") val reason: String,
        @Json(name = "custom_reason") val customReason: String?,
        @Json(name = "requested_date") val requestedDate: String?,
        @Json(name = "requested_time") val requestedTime: String?
    )
}
