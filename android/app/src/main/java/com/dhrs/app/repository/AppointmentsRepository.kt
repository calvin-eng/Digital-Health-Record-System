package com.dhrs.app.repository

import com.dhrs.app.data.local.TokenManager
import com.dhrs.app.data.remote.api.AppointmentsApi
import com.dhrs.app.data.remote.dto.AppointmentChangeRequestDto
import com.dhrs.app.data.remote.dto.AppointmentResponse
import com.dhrs.app.util.Resource

class AppointmentsRepository(
    private val api: AppointmentsApi,
    private val tokenManager: TokenManager
) {
    suspend fun getAppointments(): Resource<List<AppointmentResponse>> {
        return try {
            val response = api.getAppointments()
            when (response.code()) {
                200 -> Resource.Success(response.body() ?: emptyList())
                401 -> {
                    tokenManager.clearToken()
                    Resource.Error("Session expired. Please login again.")
                }
                else -> Resource.Error("Failed to load appointments (${response.code()})")
            }
        } catch (e: Exception) {
            Resource.Error("Network error: ${e.localizedMessage}")
        }
    }

    suspend fun requestChange(
        appointmentId: Int,
        reason: String,
        customReason: String?,
        requestedDate: String?
    ): Resource<String> {
        return try {
            val response = api.requestChange(
                appointmentId,
                AppointmentChangeRequestDto(
                    reason = reason,
                    customReason = customReason?.ifBlank { null },
                    requestedDate = requestedDate?.ifBlank { null }
                )
            )
            when (response.code()) {
                201 -> Resource.Success(
                    response.body()?.message ?: "Change request submitted."
                )
                401 -> {
                    tokenManager.clearToken()
                    Resource.Error("Session expired. Please login again.")
                }
                403 -> Resource.Error("You are not allowed to request changes for this appointment.")
                422 -> Resource.Error(
                    response.body()?.message ?: "Your request could not be submitted."
                )
                else -> Resource.Error("Failed to submit request (${response.code()})")
            }
        } catch (e: Exception) {
            Resource.Error("Network error: ${e.localizedMessage}")
        }
    }
}
