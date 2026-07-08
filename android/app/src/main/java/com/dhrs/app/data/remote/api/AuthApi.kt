package com.dhrs.app.data.remote.api

import com.dhrs.app.data.remote.dto.LoginRequest
import com.dhrs.app.data.remote.dto.LoginResponse
import com.dhrs.app.data.remote.dto.UserDto
import retrofit2.Response
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.POST

interface AuthApi {
    @POST("login")
    suspend fun login(@Body request: LoginRequest): Response<LoginResponse>

    @POST("logout")
    suspend fun logout(): Response<Unit>

    @GET("me")
    suspend fun getMe(): Response<UserDto>
}
