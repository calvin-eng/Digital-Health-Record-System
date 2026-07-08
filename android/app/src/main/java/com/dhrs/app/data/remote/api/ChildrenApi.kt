package com.dhrs.app.data.remote.api

import com.dhrs.app.data.remote.dto.ChildResponse
import retrofit2.Response
import retrofit2.http.GET

interface ChildrenApi {
    @GET("children")
    suspend fun getChildren(): Response<List<ChildResponse>>
}
