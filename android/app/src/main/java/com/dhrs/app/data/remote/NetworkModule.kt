package com.dhrs.app.data.remote

import com.dhrs.app.BuildConfig
import com.dhrs.app.data.local.TokenManager
import com.dhrs.app.data.remote.api.AppointmentsApi
import com.dhrs.app.data.remote.api.AuthApi
import com.dhrs.app.data.remote.api.ChildHealthSummaryApi
import com.dhrs.app.data.remote.api.ChildrenApi
import com.dhrs.app.data.remote.api.MaternalRecordsApi
import com.dhrs.app.data.remote.api.NotificationsApi
import com.dhrs.app.data.remote.api.PatientApi
import com.dhrs.app.data.remote.api.ProfileApi
import com.squareup.moshi.Moshi
import com.squareup.moshi.kotlin.reflect.KotlinJsonAdapterFactory
import kotlinx.coroutines.runBlocking
import okhttp3.Interceptor
import okhttp3.OkHttpClient
import okhttp3.logging.HttpLoggingInterceptor
import retrofit2.Retrofit
import retrofit2.converter.moshi.MoshiConverterFactory

class NetworkModule(private val tokenManager: TokenManager) {

    companion object {
        /**
         * Base URL for the DHRS API.
         *
         * Controlled via build.gradle.kts buildConfigField "API_BASE_URL".
         *
         * Default (physical device on LAN): http://192.168.1.24:8005/api/
         * For emulator: ./gradlew assembleDebug -PapiBaseUrl=http://10.0.2.2:8005/api/
         * Or edit the default in app/build.gradle.kts.
         */
        private const val BASE_URL = BuildConfig.API_BASE_URL
    }

    private val moshi: Moshi = Moshi.Builder()
        .add(KotlinJsonAdapterFactory())
        .build()

    private val authInterceptor = Interceptor { chain ->
        val token = runBlocking { tokenManager.getToken() }
        val request = chain.request().newBuilder()
            .addHeader("Accept", "application/json")
        if (token != null) {
            request.addHeader("Authorization", "Bearer $token")
        }
        chain.proceed(request.build())
    }

    private val loggingInterceptor = HttpLoggingInterceptor().apply {
        level = HttpLoggingInterceptor.Level.BODY
    }

    private val okHttpClient: OkHttpClient = OkHttpClient.Builder()
        .addInterceptor(authInterceptor)
        .addInterceptor(loggingInterceptor)
        .build()

    private val retrofit: Retrofit = Retrofit.Builder()
        .baseUrl(BASE_URL)
        .client(okHttpClient)
        .addConverterFactory(MoshiConverterFactory.create(moshi))
        .build()

    val authApi: AuthApi = retrofit.create(AuthApi::class.java)
    val patientApi: PatientApi = retrofit.create(PatientApi::class.java)
    val maternalRecordsApi: MaternalRecordsApi = retrofit.create(MaternalRecordsApi::class.java)
    val childrenApi: ChildrenApi = retrofit.create(ChildrenApi::class.java)
    val childHealthSummaryApi: ChildHealthSummaryApi = retrofit.create(ChildHealthSummaryApi::class.java)
    val appointmentsApi: AppointmentsApi = retrofit.create(AppointmentsApi::class.java)
    val notificationsApi: NotificationsApi = retrofit.create(NotificationsApi::class.java)
    val profileApi: ProfileApi = retrofit.create(ProfileApi::class.java)
}
