package com.dhrs.app.repository

import com.dhrs.app.R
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
                    Resource.Error(R.string.session_expired)
                }
                else -> Resource.Error(R.string.err_load_failed)
            }
        } catch (e: Exception) {
            Resource.Error(R.string.network_error)
        }
    }
}