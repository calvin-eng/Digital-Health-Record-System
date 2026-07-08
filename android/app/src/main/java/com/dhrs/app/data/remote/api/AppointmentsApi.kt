package com.dhrs.app.data.remote.api

import com.dhrs.app.data.remote.dto.AppointmentResponse
import retrofit2.Response
import retrofit2.http.GET

interface AppointmentsApi {
    @GET("appointments")
    suspend fun getAppointments(): Response<List<AppointmentResponse>>
}
