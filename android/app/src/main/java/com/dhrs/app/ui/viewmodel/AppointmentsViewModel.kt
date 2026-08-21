package com.dhrs.app.ui.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.dhrs.app.R
import com.dhrs.app.data.remote.dto.AppointmentResponse
import com.dhrs.app.repository.AppointmentsRepository
import com.dhrs.app.util.Resource
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch

data class AppointmentsUiState(
    val isLoading: Boolean = true,
    val appointments: List<AppointmentResponse> = emptyList(),
    val errorRes: Int? = null,
    val isLoggedOut: Boolean = false,
    val isSubmitting: Boolean = false,
    val submitMessageRes: Int? = null,
    val submitErrorRes: Int? = null
)

class AppointmentsViewModel(
    private val repository: AppointmentsRepository
) : ViewModel() {

    private val _uiState = MutableStateFlow(AppointmentsUiState())
    val uiState: StateFlow<AppointmentsUiState> = _uiState.asStateFlow()

    init {
        loadAppointments()
    }

    fun loadAppointments() {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, errorRes = null) }
            when (val result = repository.getAppointments()) {
                is Resource.Success -> {
                    _uiState.update {
                        it.copy(
                            isLoading = false,
                            appointments = result.data,
                            isLoggedOut = false
                        )
                    }
                }
                is Resource.Error -> {
                    _uiState.update {
                        it.copy(
                            isLoading = false,
                            errorRes = result.messageRes,
                            isLoggedOut = result.messageRes == R.string.session_expired
                        )
                    }
                }
                is Resource.Loading -> { }
            }
        }
    }

    fun requestChange(
        appointmentId: Int,
        reason: String,
        customReason: String?,
        requestedDate: String?,
        requestedTime: String?
    ) {
        viewModelScope.launch {
            _uiState.update { it.copy(isSubmitting = true, submitMessageRes = null, submitErrorRes = null) }
            when (val result = repository.requestChange(appointmentId, reason, customReason, requestedDate, requestedTime)) {
                is Resource.Success -> {
                    _uiState.update { it.copy(isSubmitting = false, submitMessageRes = result.data) }
                    loadAppointments()
                }
                is Resource.Error -> {
                    _uiState.update {
                        it.copy(
                            isSubmitting = false,
                            submitErrorRes = result.messageRes,
                            isLoggedOut = result.messageRes == R.string.session_expired
                        )
                    }
                }
                is Resource.Loading -> { }
            }
        }
    }

    fun markArrived(appointmentId: Int) {
        viewModelScope.launch {
            _uiState.update { it.copy(isSubmitting = true, submitMessageRes = null, submitErrorRes = null) }
            when (val result = repository.markArrived(appointmentId)) {
                is Resource.Success -> {
                    _uiState.update { it.copy(isSubmitting = false, submitMessageRes = result.data) }
                    loadAppointments()
                }
                is Resource.Error -> {
                    _uiState.update {
                        it.copy(
                            isSubmitting = false,
                            submitErrorRes = result.messageRes,
                            isLoggedOut = result.messageRes == R.string.session_expired
                        )
                    }
                }
                is Resource.Loading -> { }
            }
        }
    }

    fun clearSubmitMessage() {
        _uiState.update { it.copy(submitMessageRes = null, submitErrorRes = null) }
    }

    class Factory(private val repository: AppointmentsRepository) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return AppointmentsViewModel(repository) as T
        }
    }
}
