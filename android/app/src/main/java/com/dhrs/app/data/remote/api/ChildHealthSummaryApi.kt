package com.dhrs.app.data.remote.api

import com.dhrs.app.data.remote.dto.ChildHealthSummaryResponse
import com.dhrs.app.data.remote.dto.DewormingRequest
import com.dhrs.app.data.remote.dto.GrowthRecordRequest
import com.dhrs.app.data.remote.dto.VaccinationRequest
import com.dhrs.app.data.remote.dto.VitaminRequest
import okhttp3.ResponseBody
import retrofit2.Response
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.POST
import retrofit2.http.Path

interface ChildHealthSummaryApi {
    @GET("children/{child}/health-summary")
    suspend fun getHealthSummary(@Path("child") childId: Int): Response<ChildHealthSummaryResponse>

    @GET("children/{child}/pdf/{type}")
    suspend fun downloadPdf(
        @Path("child") childId: Int,
        @Path("type") type: String
    ): Response<ResponseBody>

    @POST("children/{child}/vaccinations")
    suspend fun createVaccination(
        @Path("child") childId: Int,
        @Body request: VaccinationRequest
    ): Response<Unit>

    @POST("children/{child}/growth-records")
    suspend fun createGrowthRecord(
        @Path("child") childId: Int,
        @Body request: GrowthRecordRequest
    ): Response<Unit>

    @POST("children/{child}/vitamin-records")
    suspend fun createVitaminRecord(
        @Path("child") childId: Int,
        @Body request: VitaminRequest
    ): Response<Unit>

    @POST("children/{child}/deworming-records")
    suspend fun createDewormingRecord(
        @Path("child") childId: Int,
        @Body request: DewormingRequest
    ): Response<Unit>
}
