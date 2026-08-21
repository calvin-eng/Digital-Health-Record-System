package com.dhrs.app.data.remote.api

import com.dhrs.app.data.remote.dto.AppointmentChangeRequestDto
import com.dhrs.app.data.remote.dto.AppointmentChangeRequestResponse
import com.dhrs.app.data.remote.dto.AppointmentResponse
import retrofit2.Response
import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.POST
import retrofit2.http.Path

interface AppointmentsApi {
    @GET("appointments")
    suspend fun getAppointments(): Response<List<AppointmentResponse>>

    @POST("appointments/{id}/request-change")
    suspend fun requestChange(
        @Path("id") appointmentId: Int,
        @Body body: AppointmentChangeRequestDto
    ): Response<AppointmentChangeRequestResponse>

    @POST("appointments/{id}/arrive")
    suspend fun markArrived(@Path("id") appointmentId: Int): Response<Unit>
}
