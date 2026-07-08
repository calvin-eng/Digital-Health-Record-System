package com.dhrs.app.repository

import com.dhrs.app.data.local.TokenManager
import com.dhrs.app.data.remote.api.ChildrenApi
import com.dhrs.app.data.remote.dto.ChildResponse
import com.dhrs.app.util.Resource

class ChildrenRepository(
    private val api: ChildrenApi,
    private val tokenManager: TokenManager
) {
    suspend fun getChildren(): Resource<List<ChildResponse>> {
        return try {
            val response = api.getChildren()
            when (response.code()) {
                200 -> Resource.Success(response.body() ?: emptyList())
                401 -> {
                    tokenManager.clearToken()
                    Resource.Error("Session expired. Please login again.")
                }
                else -> Resource.Error("Failed to load children (${response.code()})")
            }
        } catch (e: Exception) {
            Resource.Error("Network error: ${e.localizedMessage}")
        }
    }
}
