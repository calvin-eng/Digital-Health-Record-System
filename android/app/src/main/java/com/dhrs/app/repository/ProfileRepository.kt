package com.dhrs.app.repository

import com.dhrs.app.data.remote.api.ProfileApi
import com.dhrs.app.data.remote.dto.ParentBadgeResponse
import com.dhrs.app.util.Resource
import okhttp3.MultipartBody

/**
 * ProfileRepository: account/profile operations previously called directly from
 * viewmodels (Phase B: route account flows through the repository layer).
 */
class ProfileRepository(
    private val profileApi: ProfileApi
) {

    suspend fun getBadge(): Resource<ParentBadgeResponse> {
        return try {
            val response = profileApi.getBadge()
            when {
                response.isSuccessful -> Resource.Success(response.body()!!)
                response.code() == 401 -> Resource.Error("Session expired. Please login again.")
                else -> Resource.Error("Failed to load badge (${response.code()})")
            }
        } catch (e: Exception) {
            Resource.Error("Network error: ${e.localizedMessage}")
        }
    }

    /** Uploads a profile picture, returning the new avatar URL on success. */
    suspend fun uploadProfilePicture(file: MultipartBody.Part): Resource<String> {
        return try {
            val response = profileApi.uploadProfilePicture(file)
            when {
                response.isSuccessful -> {
                    val url = response.body()?.avatarUrl
                    if (url != null) Resource.Success(url)
                    else Resource.Error("Failed to upload profile picture")
                }
                response.code() == 401 -> Resource.Error("Session expired. Please login again.")
                else -> Resource.Error("Failed to upload profile picture (${response.code()})")
            }
        } catch (e: Exception) {
            Resource.Error("Network error: ${e.localizedMessage}")
        }
    }

    suspend fun deleteProfilePicture(): Resource<Unit> {
        return try {
            val response = profileApi.deleteProfilePicture()
            when {
                response.isSuccessful -> Resource.Success(Unit)
                response.code() == 401 -> Resource.Error("Session expired. Please login again.")
                else -> Resource.Error("Failed to remove profile picture (${response.code()})")
            }
        } catch (e: Exception) {
            Resource.Error("Network error: ${e.localizedMessage}")
        }
    }
}