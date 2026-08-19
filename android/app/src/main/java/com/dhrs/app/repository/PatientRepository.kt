package com.dhrs.app.repository

import com.dhrs.app.R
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
                    Resource.Error(R.string.session_expired)
                }
                404 -> Resource.Error(R.string.err_no_patient)
                else -> Resource.Error(R.string.err_load_failed)
            }
        } catch (e: Exception) {
            Resource.Error(R.string.network_error)
        }
    }
}