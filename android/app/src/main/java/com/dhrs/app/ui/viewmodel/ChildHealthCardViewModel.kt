package com.dhrs.app.ui.viewmodel

import android.content.Context
import android.net.Uri
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.dhrs.app.data.remote.dto.ChildSummaryInfo
import com.dhrs.app.data.remote.dto.DewormingRequest
import com.dhrs.app.data.remote.dto.GrowthRecordRequest
import com.dhrs.app.data.remote.dto.HealthSummaryDto
import com.dhrs.app.data.remote.dto.VaccinationRequest
import com.dhrs.app.data.remote.dto.VitaminRequest
import com.dhrs.app.repository.ChildHealthRepository
import com.dhrs.app.util.Resource
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class ChildHealthCardUiState(
    val isLoading: Boolean = true,
    val childInfo: ChildSummaryInfo? = null,
    val summary: HealthSummaryDto? = null,
    val error: String? = null,
    val isLoggedOut: Boolean = false,
    val downloadingType: String? = null,
    val downloadSuccess: Uri? = null,
    val downloadError: String? = null,
    val isSaving: Boolean = false,
    val saveSuccess: String? = null,
    val saveError: String? = null
)

class ChildHealthCardViewModel(
    private val repository: ChildHealthRepository
) : ViewModel() {

    private val _uiState = MutableStateFlow(ChildHealthCardUiState())
    val uiState: StateFlow<ChildHealthCardUiState> = _uiState.asStateFlow()

    fun loadSummary(childId: Int) {
        viewModelScope.launch {
            _uiState.value = ChildHealthCardUiState(isLoading = true)
            when (val result = repository.getHealthSummary(childId)) {
                is Resource.Success -> {
                    _uiState.value = ChildHealthCardUiState(
                        isLoading = false,
                        childInfo = result.data.child,
                        summary = result.data.summary
                    )
                }
                is Resource.Error -> {
                    _uiState.value = ChildHealthCardUiState(
                        isLoading = false,
                        error = result.message,
                        isLoggedOut = result.message == "Session expired. Please login again."
                    )
                }
                is Resource.Loading -> { }
            }
        }
    }

    fun createVaccination(childId: Int, request: VaccinationRequest) {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isSaving = true, saveError = null, saveSuccess = null)
            when (val result = repository.createVaccination(childId, request)) {
                is Resource.Success -> {
                    _uiState.value = _uiState.value.copy(
                        isSaving = false,
                        saveSuccess = "Chanjo imehifadhiwa"
                    )
                    loadSummary(childId)
                }
                is Resource.Error -> {
                    _uiState.value = _uiState.value.copy(
                        isSaving = false,
                        saveError = result.message,
                        isLoggedOut = result.message == "Session expired. Please login again."
                    )
                }
                is Resource.Loading -> { }
            }
        }
    }

    fun createGrowthRecord(childId: Int, request: GrowthRecordRequest) {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isSaving = true, saveError = null, saveSuccess = null)
            when (val result = repository.createGrowthRecord(childId, request)) {
                is Resource.Success -> {
                    _uiState.value = _uiState.value.copy(
                        isSaving = false,
                        saveSuccess = "Hudhurio limehifadhiwa"
                    )
                    loadSummary(childId)
                }
                is Resource.Error -> {
                    _uiState.value = _uiState.value.copy(
                        isSaving = false,
                        saveError = result.message,
                        isLoggedOut = result.message == "Session expired. Please login again."
                    )
                }
                is Resource.Loading -> { }
            }
        }
    }

    fun createVitaminRecord(childId: Int, request: VitaminRequest) {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isSaving = true, saveError = null, saveSuccess = null)
            when (val result = repository.createVitaminRecord(childId, request)) {
                is Resource.Success -> {
                    _uiState.value = _uiState.value.copy(
                        isSaving = false,
                        saveSuccess = "Vitamini A imehifadhiwa"
                    )
                    loadSummary(childId)
                }
                is Resource.Error -> {
                    _uiState.value = _uiState.value.copy(
                        isSaving = false,
                        saveError = result.message,
                        isLoggedOut = result.message == "Session expired. Please login again."
                    )
                }
                is Resource.Loading -> { }
            }
        }
    }

    fun createDewormingRecord(childId: Int, request: DewormingRequest) {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isSaving = true, saveError = null, saveSuccess = null)
            when (val result = repository.createDewormingRecord(childId, request)) {
                is Resource.Success -> {
                    _uiState.value = _uiState.value.copy(
                        isSaving = false,
                        saveSuccess = "Dawa za minyoo zimehifadhiwa"
                    )
                    loadSummary(childId)
                }
                is Resource.Error -> {
                    _uiState.value = _uiState.value.copy(
                        isSaving = false,
                        saveError = result.message,
                        isLoggedOut = result.message == "Session expired. Please login again."
                    )
                }
                is Resource.Loading -> { }
            }
        }
    }

    fun clearSaveState() {
        _uiState.value = _uiState.value.copy(saveSuccess = null, saveError = null)
    }

    fun downloadPdf(childId: Int, type: String, context: Context) {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(
                downloadingType = type,
                downloadError = null,
                downloadSuccess = null
            )
            when (val result = repository.downloadAndSavePdf(childId, type, context)) {
                is Resource.Success -> {
                    _uiState.value = _uiState.value.copy(
                        downloadingType = null,
                        downloadSuccess = result.data
                    )
                }
                is Resource.Error -> {
                    _uiState.value = _uiState.value.copy(
                        downloadingType = null,
                        downloadError = result.message
                    )
                }
                is Resource.Loading -> { }
            }
        }
    }

    fun clearDownloadState() {
        _uiState.value = _uiState.value.copy(
            downloadSuccess = null,
            downloadError = null
        )
    }

    class Factory(
        private val repository: ChildHealthRepository
    ) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return ChildHealthCardViewModel(repository) as T
        }
    }
}
