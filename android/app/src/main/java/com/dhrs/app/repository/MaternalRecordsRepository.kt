package com.dhrs.app.repository

import com.dhrs.app.R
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
                    Resource.Error(R.string.session_expired)
                }
                else -> Resource.Error(R.string.err_load_failed)
            }
        } catch (e: Exception) {
            Resource.Error(R.string.network_error)
        }
    }

    suspend fun getProgress(): Resource<MaternalProgressResponse?> {
        return try {
            val response = api.getMaternalProgress()
            when (response.code()) {
                200 -> Resource.Success(response.body())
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
}