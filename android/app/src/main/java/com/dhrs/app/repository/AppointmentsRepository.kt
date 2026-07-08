package com.dhrs.app.repository

import com.dhrs.app.data.local.TokenManager
import com.dhrs.app.data.remote.api.AppointmentsApi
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
}
