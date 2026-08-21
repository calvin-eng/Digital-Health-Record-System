package com.dhrs.app.repository

import com.dhrs.app.R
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
                    Resource.Error(R.string.session_expired)
                }
                else -> Resource.Error(R.string.err_load_failed)
            }
        } catch (e: Exception) {
            Resource.Error(R.string.network_error)
        }
    }

    suspend fun requestChange(
        appointmentId: Int,
        reason: String,
        customReason: String?,
        requestedDate: String?,
        requestedTime: String?
    ): Resource<Int> {
        return try {
            val response = api.requestChange(
                appointmentId,
                AppointmentChangeRequestDto(
                    reason = reason,
                    customReason = customReason?.ifBlank { null },
                    requestedDate = requestedDate?.ifBlank { null },
                    requestedTime = requestedTime?.ifBlank { null }
                )
            )
            when (response.code()) {
                201 -> Resource.Success(R.string.change_request_submitted)
                401 -> {
                    tokenManager.clearToken()
                    Resource.Error(R.string.session_expired)
                }
                403 -> Resource.Error(R.string.err_not_allowed_change)
                422 -> Resource.Error(R.string.err_request_not_submitted)
                else -> Resource.Error(R.string.err_save_failed)
            }
        } catch (e: Exception) {
            Resource.Error(R.string.network_error)
        }
    }

    suspend fun markArrived(appointmentId: Int): Resource<Int> {
        return try {
            val response = api.markArrived(appointmentId)
            when (response.code()) {
                200 -> Resource.Success(R.string.arrival_recorded)
                401 -> {
                    tokenManager.clearToken()
                    Resource.Error(R.string.session_expired)
                }
                403, 409 -> Resource.Error(R.string.err_arrival_not_allowed)
                else -> Resource.Error(R.string.err_save_failed)
            }
        } catch (e: Exception) {
            Resource.Error(R.string.network_error)
        }
    }
}
