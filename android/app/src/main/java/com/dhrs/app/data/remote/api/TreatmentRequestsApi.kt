package com.dhrs.app.data.remote.api

import com.dhrs.app.data.remote.dto.TreatmentRequestDto
import com.dhrs.app.data.remote.dto.TreatmentRequestResponse
import retrofit2.Response
import retrofit2.http.Body
import retrofit2.http.POST

interface TreatmentRequestsApi {
    @POST("appointment-requests")
    suspend fun submit(@Body request: TreatmentRequestDto): Response<TreatmentRequestResponse>
}
