package com.dhrs.app.repository

import com.dhrs.app.data.local.TokenManager
import com.dhrs.app.data.remote.api.PatientApi
import com.dhrs.app.data.remote.dto.PatientResponse
import com.dhrs.app.util.Resource

class PatientRepository(
    private val patientApi: PatientApi,
    private val tokenManager: TokenManager
) {
    suspend fun getPatient(): Resource<PatientResponse> {
        return try {
            val response = patientApi.getPatient()
            when (response.code()) {
                200 -> Resource.Success(response.body()!!)
                401 -> {
                    tokenManager.clearToken()
                    Resource.Error("Session expired. Please login again.")
                }
                404 -> Resource.Error("No patient record found. Contact the clinic to link your account.")
                else -> Resource.Error("Failed to load patient (${response.code()})")
            }
        } catch (e: Exception) {
            Resource.Error("Network error: ${e.localizedMessage}")
        }
    }
}
