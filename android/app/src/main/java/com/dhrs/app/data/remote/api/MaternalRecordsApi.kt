package com.dhrs.app.data.remote.api

import com.dhrs.app.data.remote.dto.MaternalProgressResponse
import com.dhrs.app.data.remote.dto.MaternalRecordResponse
import retrofit2.Response
import retrofit2.http.GET

interface MaternalRecordsApi {
    @GET("maternal-records")
    suspend fun getMaternalRecords(): Response<List<MaternalRecordResponse>>

    @GET("patient/maternal-progress")
    suspend fun getMaternalProgress(): Response<MaternalProgressResponse>
}
