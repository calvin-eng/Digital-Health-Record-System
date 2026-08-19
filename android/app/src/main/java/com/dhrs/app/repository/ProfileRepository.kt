package com.dhrs.app.repository

import com.dhrs.app.R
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
                response.code() == 401 -> Resource.Error(R.string.session_expired)
                else -> Resource.Error(R.string.err_failed_to_load_badge)
            }
        } catch (e: Exception) {
            Resource.Error(R.string.network_error)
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
                    else Resource.Error(R.string.err_upload_failed)
                }
                response.code() == 401 -> Resource.Error(R.string.session_expired)
                else -> Resource.Error(R.string.err_upload_failed)
            }
        } catch (e: Exception) {
            Resource.Error(R.string.network_error)
        }
    }

    suspend fun deleteProfilePicture(): Resource<Unit> {
        return try {
            val response = profileApi.deleteProfilePicture()
            when {
                response.isSuccessful -> Resource.Success(Unit)
                response.code() == 401 -> Resource.Error(R.string.session_expired)
                else -> Resource.Error(R.string.err_remove_failed)
            }
        } catch (e: Exception) {
            Resource.Error(R.string.network_error)
        }
    }
}