package com.dhrs.app.data.remote.dto

import com.squareup.moshi.Json
import com.squareup.moshi.JsonClass

@JsonClass(generateAdapter = false)
data class ChildHealthSummaryResponse(
    @Json(name = "child") val child: ChildSummaryInfo,
    @Json(name = "summary") val summary: HealthSummaryDto,
    @Json(name = "badges") val badges: List<BadgeDto> = emptyList(),
    @Json(name = "newly_awarded_badges") val newlyAwardedBadges: List<BadgeDto> = emptyList()
)

@JsonClass(generateAdapter = false)
data class BadgeDto(
    @Json(name = "id") val id: Int,
    @Json(name = "slug") val slug: String,
    @Json(name = "name") val name: String,
    @Json(name = "description") val description: String,
    @Json(name = "icon") val icon: String? = null,
    @Json(name = "awarded_at") val awardedAt: String? = null
)

@JsonClass(generateAdapter = false)
data class ChildSummaryInfo(
    @Json(name = "id") val id: Int,
    @Json(name = "name") val name: String,
    @Json(name = "dob") val dob: String,
    @Json(name = "age_in_months") val ageInMonths: Int,
    @Json(name = "gender") val gender: String,
    @Json(name = "birth_weight") val birthWeight: Double?
)

@JsonClass(generateAdapter = false)
data class HealthSummaryDto(
    @Json(name = "overall_completion_percent") val overallCompletionPercent: Int,
    @Json(name = "card_color") val cardColor: String,
    @Json(name = "vaccinations") val vaccinations: VaccinationSummaryDto,
    @Json(name = "vitamin_a") val vitaminA: VitaminSummaryDto,
    @Json(name = "deworming") val deworming: DewormingSummaryDto,
    @Json(name = "growth") val growth: GrowthSummaryDto,
    @Json(name = "attendance_tier") val attendanceTier: String? = null,
    @Json(name = "attendance_stars") val attendanceStars: Int? = null,
    @Json(name = "attendance_rate") val attendanceRate: Int? = null,
    @Json(name = "attendance_completed") val attendanceCompleted: Int? = null,
    @Json(name = "attendance_missed") val attendanceMissed: Int? = null
)

@JsonClass(generateAdapter = false)
data class VaccinationSummaryDto(
    @Json(name = "total_doses_expected") val totalDosesExpected: Int,
    @Json(name = "total_doses_given") val totalDosesGiven: Int,
    @Json(name = "completion_percent") val vaccinationCompletionPercent: Int,
    @Json(name = "vaccines") val schedule: List<VaccineScheduleEntryDto>
)

@JsonClass(generateAdapter = false)
data class VaccineScheduleEntryDto(
    @Json(name = "vaccine_name") val vaccineName: String,
    @Json(name = "doses_expected") val dosesExpected: Int,
    @Json(name = "doses_given") val dosesGiven: Int,
    @Json(name = "doses_pending") val dosesPending: Int = 0,
    @Json(name = "is_complete") val isComplete: Boolean,
    @Json(name = "overdue") val overdue: Boolean,
    @Json(name = "last_given_date") val lastGivenDate: String?,
    @Json(name = "next_due_date") val nextDueDate: String?
)

@JsonClass(generateAdapter = false)
data class VitaminSummaryDto(
    @Json(name = "milestones_due") val milestonesDue: Int,
    @Json(name = "milestones_completed") val milestonesCompleted: Int,
    @Json(name = "completion_percent") val vitaminCompletionPercent: Int,
    @Json(name = "overdue_milestones") val overdueMilestones: List<Int>,
    @Json(name = "milestones") val milestones: List<MilestoneDto>
)

@JsonClass(generateAdapter = false)
data class DewormingSummaryDto(
    @Json(name = "milestones_due") val milestonesDue: Int,
    @Json(name = "milestones_completed") val milestonesCompleted: Int,
    @Json(name = "completion_percent") val dewormingCompletionPercent: Int,
    @Json(name = "overdue_milestones") val overdueMilestones: List<Int>,
    @Json(name = "milestones") val milestones: List<MilestoneDto>
)

@JsonClass(generateAdapter = false)
data class MilestoneDto(
    @Json(name = "month") val month: Int,
    @Json(name = "is_due") val isDue: Boolean = false,
    @Json(name = "given") val given: String? = null,
    @Json(name = "overdue") val overdue: Boolean = false
)

@JsonClass(generateAdapter = false)
data class GrowthSummaryDto(
    @Json(name = "total_visits") val totalVisits: Int,
    @Json(name = "current_status") val currentStatus: String?,
    @Json(name = "latest_visit") val latestVisit: GrowthVisitDto?,
    @Json(name = "weight_trend") val weightTrend: List<GrowthVisitDto>
)

@JsonClass(generateAdapter = false)
data class GrowthVisitDto(
    @Json(name = "date") val date: String?,
    @Json(name = "weight") val weightKg: Double?,
    @Json(name = "status") val status: String?,
    @Json(name = "return_date") val returnDate: String? = null
)

// --- Request DTOs for data entry ---

@JsonClass(generateAdapter = false)
data class VaccinationRequest(
    @Json(name = "vaccine_name") val vaccineName: String,
    @Json(name = "dose_number") val doseNumber: Int,
    @Json(name = "date_given") val dateGiven: String,
    @Json(name = "notes") val notes: String? = null
)

@JsonClass(generateAdapter = false)
data class GrowthRecordRequest(
    @Json(name = "visit_date") val visitDate: String,
    @Json(name = "weight_kg") val weightKg: Double,
    @Json(name = "height_cm") val heightCm: Double? = null,
    @Json(name = "status") val status: String,
    @Json(name = "return_date") val returnDate: String? = null,
    @Json(name = "notes") val notes: String? = null
)

@JsonClass(generateAdapter = false)
data class VitaminRequest(
    @Json(name = "date_given") val dateGiven: String,
    @Json(name = "month") val month: Int
)

@JsonClass(generateAdapter = false)
data class DewormingRequest(
    @Json(name = "date_given") val dateGiven: String,
    @Json(name = "month") val month: Int,
    @Json(name = "drug_used") val drugUsed: String? = null
)
