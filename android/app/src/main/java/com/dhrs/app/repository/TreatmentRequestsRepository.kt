package com.dhrs.app.repository

import com.dhrs.app.R
import com.dhrs.app.data.local.TokenManager
import com.dhrs.app.data.remote.api.TreatmentRequestsApi
import com.dhrs.app.data.remote.dto.TreatmentRequestDto
import com.dhrs.app.util.Resource

class TreatmentRequestsRepository(
    private val api: TreatmentRequestsApi,
    private val tokenManager: TokenManager
) {
    suspend fun submit(reason: String, notes: String?, preferredDate: String): Resource<Int> {
        return try {
            val response = api.submit(
                TreatmentRequestDto(
                    customSymptom = reason,
                    preferredDate = preferredDate,
                    notes = notes?.ifBlank { null }
                )
            )
            when (response.code()) {
                201 -> Resource.Success(R.string.treatment_request_submitted)
                401 -> {
                    tokenManager.clearToken()
                    Resource.Error(R.string.session_expired)
                }
                422 -> Resource.Error(R.string.err_treatment_request_failed)
                else -> Resource.Error(R.string.err_save_failed)
            }
        } catch (e: Exception) {
            Resource.Error(R.string.network_error)
        }
    }
}
