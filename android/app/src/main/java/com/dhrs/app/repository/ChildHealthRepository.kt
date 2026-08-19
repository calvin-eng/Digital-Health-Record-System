package com.dhrs.app.repository

import com.dhrs.app.R
import com.dhrs.app.data.local.TokenManager
import com.dhrs.app.data.remote.api.ChildHealthSummaryApi
import com.dhrs.app.data.remote.dto.ChildHealthSummaryResponse
import com.dhrs.app.data.remote.dto.DewormingRequest
import com.dhrs.app.data.remote.dto.GrowthRecordRequest
import com.dhrs.app.data.remote.dto.VaccinationRequest
import com.dhrs.app.data.remote.dto.VitaminRequest
import com.dhrs.app.util.Resource

class ChildHealthRepository(
    private val api: ChildHealthSummaryApi,
    private val tokenManager: TokenManager
) {
    suspend fun getHealthSummary(childId: Int): Resource<ChildHealthSummaryResponse> {
        return try {
            val response = api.getHealthSummary(childId)
            when (response.code()) {
                200 -> Resource.Success(response.body()!!)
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

    suspend fun createVaccination(
        childId: Int,
        request: VaccinationRequest
    ): Resource<Unit> {
        return try {
            val response = api.createVaccination(childId, request)
            when (response.code()) {
                200, 201 -> Resource.Success(Unit)
                401 -> {
                    tokenManager.clearToken()
                    Resource.Error(R.string.session_expired)
                }
                422 -> Resource.Error(R.string.err_invalid_data)
                else -> Resource.Error(R.string.err_save_failed)
            }
        } catch (e: Exception) {
            Resource.Error(R.string.network_error)
        }
    }

    suspend fun createGrowthRecord(
        childId: Int,
        request: GrowthRecordRequest
    ): Resource<Unit> {
        return try {
            val response = api.createGrowthRecord(childId, request)
            when (response.code()) {
                200, 201 -> Resource.Success(Unit)
                401 -> {
                    tokenManager.clearToken()
                    Resource.Error(R.string.session_expired)
                }
                422 -> Resource.Error(R.string.err_invalid_data)
                else -> Resource.Error(R.string.err_save_failed)
            }
        } catch (e: Exception) {
            Resource.Error(R.string.network_error)
        }
    }

    suspend fun createVitaminRecord(
        childId: Int,
        request: VitaminRequest
    ): Resource<Unit> {
        return try {
            val response = api.createVitaminRecord(childId, request)
            when (response.code()) {
                200, 201 -> Resource.Success(Unit)
                401 -> {
                    tokenManager.clearToken()
                    Resource.Error(R.string.session_expired)
                }
                422 -> Resource.Error(R.string.err_invalid_data)
                else -> Resource.Error(R.string.err_save_failed)
            }
        } catch (e: Exception) {
            Resource.Error(R.string.network_error)
        }
    }

    suspend fun createDewormingRecord(
        childId: Int,
        request: DewormingRequest
    ): Resource<Unit> {
        return try {
            val response = api.createDewormingRecord(childId, request)
            when (response.code()) {
                200, 201 -> Resource.Success(Unit)
                401 -> {
                    tokenManager.clearToken()
                    Resource.Error(R.string.session_expired)
                }
                422 -> Resource.Error(R.string.err_invalid_data)
                else -> Resource.Error(R.string.err_save_failed)
            }
        } catch (e: Exception) {
            Resource.Error(R.string.network_error)
        }
    }
}