package com.dhrs.app.repository

import android.content.ContentValues
import android.content.Context
import android.net.Uri
import android.os.Build
import android.provider.MediaStore
import com.dhrs.app.data.local.TokenManager
import com.dhrs.app.data.remote.api.ChildHealthSummaryApi
import com.dhrs.app.data.remote.dto.ChildHealthSummaryResponse
import com.dhrs.app.data.remote.dto.DewormingRequest
import com.dhrs.app.data.remote.dto.GrowthRecordRequest
import com.dhrs.app.data.remote.dto.VaccinationRequest
import com.dhrs.app.data.remote.dto.VitaminRequest
import com.dhrs.app.util.Resource
import okhttp3.ResponseBody

class ChildHealthRepository(
    private val api: ChildHealthSummaryApi,
    private val tokenManager: TokenManager
) {
    suspend fun getHealthSummary(childId: Int): Resource<ChildHealthSummaryResponse> {
        return try {
            val response = api.getHealthSummary(childId)
            when (response.code()) {
                200 -> Resource.Success(response.body()!!)
                401 -> {
                    tokenManager.clearToken()
                    Resource.Error("Session expired. Please login again.")
                }
                else -> Resource.Error("Failed to load health summary (${response.code()})")
            }
        } catch (e: Exception) {
            Resource.Error("Network error: ${e.localizedMessage}")
        }
    }

    suspend fun createVaccination(
        childId: Int,
        request: VaccinationRequest
    ): Resource<Unit> {
        return try {
            val response = api.createVaccination(childId, request)
            when (response.code()) {
                200, 201 -> Resource.Success(Unit)
                401 -> {
                    tokenManager.clearToken()
                    Resource.Error("Session expired. Please login again.")
                }
                422 -> Resource.Error("Invalid data: ${response.errorBody()?.string() ?: "Unknown error"}")
                else -> Resource.Error("Failed to save vaccination (${response.code()})")
            }
        } catch (e: Exception) {
            Resource.Error("Network error: ${e.localizedMessage}")
        }
    }

    suspend fun createGrowthRecord(
        childId: Int,
        request: GrowthRecordRequest
    ): Resource<Unit> {
        return try {
            val response = api.createGrowthRecord(childId, request)
            when (response.code()) {
                200, 201 -> Resource.Success(Unit)
                401 -> {
                    tokenManager.clearToken()
                    Resource.Error("Session expired. Please login again.")
                }
                422 -> Resource.Error("Invalid data: ${response.errorBody()?.string() ?: "Unknown error"}")
                else -> Resource.Error("Failed to save growth record (${response.code()})")
            }
        } catch (e: Exception) {
            Resource.Error("Network error: ${e.localizedMessage}")
        }
    }

    suspend fun createVitaminRecord(
        childId: Int,
        request: VitaminRequest
    ): Resource<Unit> {
        return try {
            val response = api.createVitaminRecord(childId, request)
            when (response.code()) {
                200, 201 -> Resource.Success(Unit)
                401 -> {
                    tokenManager.clearToken()
                    Resource.Error("Session expired. Please login again.")
                }
                422 -> Resource.Error("Invalid data: ${response.errorBody()?.string() ?: "Unknown error"}")
                else -> Resource.Error("Failed to save vitamin record (${response.code()})")
            }
        } catch (e: Exception) {
            Resource.Error("Network error: ${e.localizedMessage}")
        }
    }

    suspend fun createDewormingRecord(
        childId: Int,
        request: DewormingRequest
    ): Resource<Unit> {
        return try {
            val response = api.createDewormingRecord(childId, request)
            when (response.code()) {
                200, 201 -> Resource.Success(Unit)
                401 -> {
                    tokenManager.clearToken()
                    Resource.Error("Session expired. Please login again.")
                }
                422 -> Resource.Error("Invalid data: ${response.errorBody()?.string() ?: "Unknown error"}")
                else -> Resource.Error("Failed to save deworming record (${response.code()})")
            }
        } catch (e: Exception) {
            Resource.Error("Network error: ${e.localizedMessage}")
        }
    }

    suspend fun downloadAndSavePdf(
        childId: Int,
        type: String,
        context: Context
    ): Resource<Uri> {
        return try {
            val response = api.downloadPdf(childId, type)
            if (!response.isSuccessful) {
                return if (response.code() == 401) {
                    tokenManager.clearToken()
                    Resource.Error("Session expired. Please login again.")
                } else {
                    Resource.Error("Download failed (${response.code()})")
                }
            }
            val body = response.body() ?: return Resource.Error("Empty response")
            val fileName = "child_${childId}_${type}.pdf"
            val uri = saveToDownloads(context, fileName, body)
            Resource.Success(uri)
        } catch (e: Exception) {
            Resource.Error("Download error: ${e.localizedMessage}")
        }
    }

    private fun saveToDownloads(
        context: Context,
        fileName: String,
        body: ResponseBody
    ): Uri {
        val contentValues = ContentValues().apply {
            put(MediaStore.Downloads.DISPLAY_NAME, fileName)
            put(MediaStore.Downloads.MIME_TYPE, "application/pdf")
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
                put(MediaStore.Downloads.IS_PENDING, 1)
            }
        }

        val resolver = context.contentResolver
        val uri = resolver.insert(
            MediaStore.Downloads.EXTERNAL_CONTENT_URI,
            contentValues
        ) ?: throw Exception("Failed to create MediaStore entry")

        resolver.openOutputStream(uri)?.use { outputStream ->
            body.byteStream().use { inputStream ->
                inputStream.copyTo(outputStream)
            }
        } ?: throw Exception("Failed to open output stream")

        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.Q) {
            contentValues.clear()
            contentValues.put(MediaStore.Downloads.IS_PENDING, 0)
            resolver.update(uri, contentValues, null, null)
        }

        return uri
    }
}
