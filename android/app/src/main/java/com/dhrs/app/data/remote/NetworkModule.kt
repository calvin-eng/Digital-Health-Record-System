package com.dhrs.app.data.remote

import com.dhrs.app.BuildConfig
import com.dhrs.app.data.local.ServerUrlManager
import com.dhrs.app.data.local.TokenManager
import com.dhrs.app.data.remote.api.AppointmentsApi
import com.dhrs.app.data.remote.api.AuthApi
import com.dhrs.app.data.remote.api.ChildHealthSummaryApi
import com.dhrs.app.data.remote.api.ChildrenApi
import com.dhrs.app.data.remote.api.MaternalRecordsApi
import com.dhrs.app.data.remote.api.NotificationsApi
import com.dhrs.app.data.remote.api.PatientApi
import com.dhrs.app.data.remote.api.ProfileApi
import com.dhrs.app.data.remote.api.TreatmentRequestsApi
import com.squareup.moshi.Moshi
import com.squareup.moshi.kotlin.reflect.KotlinJsonAdapterFactory
import kotlinx.coroutines.runBlocking
import kotlinx.coroutines.withTimeoutOrNull
import okhttp3.HttpUrl
import okhttp3.HttpUrl.Companion.toHttpUrlOrNull
import okhttp3.Interceptor
import okhttp3.OkHttpClient
import okhttp3.logging.HttpLoggingInterceptor
import retrofit2.Retrofit
import retrofit2.converter.moshi.MoshiConverterFactory

class NetworkModule(
    private val tokenManager: TokenManager,
    private val serverUrlManager: ServerUrlManager
) {

    /**
     * Structural Retrofit base URL (path template). The actual scheme/host/port
     * is rewritten per-request from the persisted server URL (see [serverUrlInterceptor]),
     * so a runtime server change applies immediately without rebuilding the client.
     */
    private val baseUrl: String = BuildConfig.API_BASE_URL

    private val moshi: Moshi = Moshi.Builder()
        .add(KotlinJsonAdapterFactory())
        .build()

    private val authInterceptor = Interceptor { chain ->
        val token = try {
            runBlocking { withTimeoutOrNull(3_000) { tokenManager.getToken() } }
        } catch (e: Exception) {
            null
        }
        val request = chain.request().newBuilder()
            .addHeader("Accept", "application/json")
        if (token != null) {
            request.addHeader("Authorization", "Bearer $token")
        }
        chain.proceed(request.build())
    }

    /**
     * Rewrites the request origin (scheme://host:port) to the currently persisted
     * server URL. No-op in staging/prod where the persisted value is always the
     * flavor default and never user-editable.
     */
    private val serverUrlInterceptor = Interceptor { chain ->
        val persisted = try {
            runBlocking { withTimeoutOrNull(3_000) { serverUrlManager.getServerUrl() } }
        } catch (e: Exception) {
            null
        }
        val target = persisted?.toHttpUrlOrNull()
        val request = if (target != null) {
            chain.request().newBuilder()
                .url(rewriteOrigin(chain.request().url, target))
                .build()
        } else {
            chain.request()
        }
        chain.proceed(request)
    }

    private fun rewriteOrigin(url: HttpUrl, target: HttpUrl): HttpUrl {
        return url.newBuilder()
            .scheme(target.scheme)
            .host(target.host)
            .port(target.port)
            .build()
    }

    private val loggingInterceptor = HttpLoggingInterceptor().apply {
        // Full BODY logging only in dev; never log request/response bodies elsewhere.
        level = if (BuildConfig.ALLOW_CUSTOM_API_URL) {
            HttpLoggingInterceptor.Level.BODY
        } else {
            HttpLoggingInterceptor.Level.NONE
        }
    }

    private val okHttpClient: OkHttpClient = OkHttpClient.Builder()
        .addInterceptor(serverUrlInterceptor)
        .addInterceptor(authInterceptor)
        .addInterceptor(loggingInterceptor)
        // Explicit bounds so a slow/unreachable backend fails fast instead of
        // keeping the launch splash and screens blocked on an unresponsive server.
        .connectTimeout(5, java.util.concurrent.TimeUnit.SECONDS)
        .readTimeout(10, java.util.concurrent.TimeUnit.SECONDS)
        .writeTimeout(10, java.util.concurrent.TimeUnit.SECONDS)
        .build()

    private val retrofit: Retrofit = Retrofit.Builder()
        .baseUrl(baseUrl)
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
    val treatmentRequestsApi: TreatmentRequestsApi = retrofit.create(TreatmentRequestsApi::class.java)
    val profileApi: ProfileApi = retrofit.create(ProfileApi::class.java)
}
