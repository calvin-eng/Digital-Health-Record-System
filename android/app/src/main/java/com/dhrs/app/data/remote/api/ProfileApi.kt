package com.dhrs.app.data.remote.api

import com.dhrs.app.data.remote.dto.ChangePasswordRequest
import com.dhrs.app.data.remote.dto.ParentBadgeResponse
import com.dhrs.app.data.remote.dto.ProfileResponse
import com.dhrs.app.data.remote.dto.ProfileUpdateResponse
import com.dhrs.app.data.remote.dto.UpdateProfileRequest
import okhttp3.MultipartBody
import retrofit2.Response
import retrofit2.http.Body
import retrofit2.http.DELETE
import retrofit2.http.GET
import retrofit2.http.Multipart
import retrofit2.http.POST
import retrofit2.http.PUT
import retrofit2.http.Part

interface ProfileApi {
    @Multipart
    @POST("profile/picture")
    suspend fun uploadProfilePicture(
        @Part file: MultipartBody.Part
    ): Response<ProfileResponse>

    @DELETE("profile/picture")
    suspend fun deleteProfilePicture(): Response<ProfileResponse>

    @GET("badge")
    suspend fun getBadge(): Response<ParentBadgeResponse>

    @PUT("profile")
    suspend fun updateProfile(@Body request: UpdateProfileRequest): Response<ProfileUpdateResponse>

    @POST("profile/change-password")
    suspend fun changePassword(@Body request: ChangePasswordRequest): Response<ProfileResponse>
}
