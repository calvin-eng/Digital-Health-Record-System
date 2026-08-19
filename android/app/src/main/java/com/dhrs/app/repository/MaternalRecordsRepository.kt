package com.dhrs.app.repository

import com.dhrs.app.data.local.TokenManager
import com.dhrs.app.data.remote.api.MaternalRecordsApi
import com.dhrs.app.data.remote.dto.MaternalProgressResponse
import com.dhrs.app.data.remote.dto.MaternalRecordResponse
import com.dhrs.app.util.Resource

class MaternalRecordsRepository(
    private val api: MaternalRecordsApi,
    private val tokenManager: TokenManager
) {
    suspend fun getRecords(): Resource<List<MaternalRecordResponse>> {
        return try {
            val response = api.getMaternalRecords()
            when (response.code()) {
                200 -> Resource.Success(response.body() ?: emptyList())
                401 -> {
                    tokenManager.clearToken()
                    Resource.Error("Session expired. Please login again.")
                }
                else -> Resource.Error("Failed to load records (${response.code()})")
            }
        } catch (e: Exception) {
            Resource.Error("Network error: ${e.localizedMessage}")
        }
    }

    suspend fun getProgress(): Resource<MaternalProgressResponse?> {
        return try {
            val response = api.getMaternalProgress()
            when (response.code()) {
                200 -> Resource.Success(response.body())
                401 -> {
                    tokenManager.clearToken()
                    Resource.Error("Session expired. Please login again.")
                }
                else -> Resource.Error("Failed to load maternal progress (${response.code()})")
            }
        } catch (e: Exception) {
            Resource.Error("Network error: ${e.localizedMessage}")
        }
    }
}
