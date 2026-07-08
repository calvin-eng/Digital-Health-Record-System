package com.dhrs.app.data.remote.api

import com.dhrs.app.data.remote.dto.PatientResponse
import retrofit2.Response
import retrofit2.http.GET

interface PatientApi {
    @GET("patient")
    suspend fun getPatient(): Response<PatientResponse>
}
