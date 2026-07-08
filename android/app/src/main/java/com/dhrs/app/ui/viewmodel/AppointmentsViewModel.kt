package com.dhrs.app.ui.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.dhrs.app.data.remote.dto.AppointmentResponse
import com.dhrs.app.repository.AppointmentsRepository
import com.dhrs.app.util.Resource
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class AppointmentsUiState(
    val isLoading: Boolean = true,
    val appointments: List<AppointmentResponse> = emptyList(),
    val error: String? = null,
    val isLoggedOut: Boolean = false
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
            _uiState.value = AppointmentsUiState(isLoading = true)
            when (val result = repository.getAppointments()) {
                is Resource.Success -> {
                    _uiState.value = AppointmentsUiState(
                        isLoading = false,
                        appointments = result.data
                    )
                }
                is Resource.Error -> {
                    _uiState.value = AppointmentsUiState(
                        isLoading = false,
                        error = result.message,
                        isLoggedOut = result.message == "Session expired. Please login again."
                    )
                }
                is Resource.Loading -> { }
            }
        }
    }

    class Factory(private val repository: AppointmentsRepository) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return AppointmentsViewModel(repository) as T
        }
    }
}
