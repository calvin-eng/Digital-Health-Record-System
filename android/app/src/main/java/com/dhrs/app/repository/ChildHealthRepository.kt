package com.dhrs.app.repository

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
                    Resource.Error("Session expired. Please login again.")
                }
                else -> Resource.Error("Failed to load health summary (${response.code()})")
            }
        } catch (e: Exception) {
            Resource.Error("Network error: ${e.localizedMessage}")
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
                    Resource.Error("Session expired. Please login again.")
                }
                422 -> Resource.Error("Invalid data: ${response.errorBody()?.string() ?: "Unknown error"}")
                else -> Resource.Error("Failed to save vaccination (${response.code()})")
            }
        } catch (e: Exception) {
            Resource.Error("Network error: ${e.localizedMessage}")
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
                    Resource.Error("Session expired. Please login again.")
                }
                422 -> Resource.Error("Invalid data: ${response.errorBody()?.string() ?: "Unknown error"}")
                else -> Resource.Error("Failed to save growth record (${response.code()})")
            }
        } catch (e: Exception) {
            Resource.Error("Network error: ${e.localizedMessage}")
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
                    Resource.Error("Session expired. Please login again.")
                }
                422 -> Resource.Error("Invalid data: ${response.errorBody()?.string() ?: "Unknown error"}")
                else -> Resource.Error("Failed to save vitamin record (${response.code()})")
            }
        } catch (e: Exception) {
            Resource.Error("Network error: ${e.localizedMessage}")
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
                    Resource.Error("Session expired. Please login again.")
                }
                422 -> Resource.Error("Invalid data: ${response.errorBody()?.string() ?: "Unknown error"}")
                else -> Resource.Error("Failed to save deworming record (${response.code()})")
            }
        } catch (e: Exception) {
            Resource.Error("Network error: ${e.localizedMessage}")
        }
    }
}
