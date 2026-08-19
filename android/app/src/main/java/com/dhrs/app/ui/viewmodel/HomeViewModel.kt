package com.dhrs.app.ui.viewmodel

import androidx.annotation.StringRes
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.dhrs.app.data.remote.dto.AppointmentResponse
import com.dhrs.app.data.remote.dto.PatientResponse
import com.dhrs.app.repository.AppointmentsRepository
import com.dhrs.app.repository.AuthRepository
import com.dhrs.app.repository.PatientRepository
import com.dhrs.app.util.Resource
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import java.time.LocalDate
import java.time.LocalDateTime

data class HomeUiState(
    val isLoading: Boolean = true,
    val patient: PatientResponse? = null,
    val upcomingAppointment: AppointmentResponse? = null,
    val avatarUrl: String? = null,
    @StringRes val errorRes: Int? = null,
    val isLoggedOut: Boolean = false
)

class HomeViewModel(
    private val patientRepository: PatientRepository,
    private val appointmentsRepository: AppointmentsRepository,
    private val authRepository: AuthRepository
) : ViewModel() {

    private val _uiState = MutableStateFlow(HomeUiState())
    val uiState: StateFlow<HomeUiState> = _uiState.asStateFlow()

    init {
        loadPatient()
        loadUpcomingAppointment()
        viewModelScope.launch {
            authRepository.avatarUrlFlow.collect { url ->
                _uiState.value = _uiState.value.copy(avatarUrl = url)
            }
        }
    }

    fun loadPatient() {
        viewModelScope.launch {
            val avatarUrl = authRepository.getAvatarUrl()
            _uiState.value = HomeUiState(isLoading = true, avatarUrl = avatarUrl)
            when (val result = patientRepository.getPatient()) {
                is Resource.Success -> {
                    _uiState.value = HomeUiState(isLoading = false, patient = result.data, avatarUrl = avatarUrl)
                }
                is Resource.Error -> {
                    _uiState.value = HomeUiState(isLoading = false, errorRes = result.messageRes, avatarUrl = avatarUrl)
                }
                is Resource.Loading -> { }
            }
        }
    }

    private fun loadUpcomingAppointment() {
        viewModelScope.launch {
            when (val result = appointmentsRepository.getAppointments()) {
                is Resource.Success -> {
                    _uiState.value = _uiState.value.copy(upcomingAppointment = nextUpcoming(result.data))
                }
                else -> { /* null upcoming if unavailable */ }
            }
        }
    }

    private fun nextUpcoming(appointments: List<AppointmentResponse>): AppointmentResponse? {
        return appointments
            .filter { it.status == "confirmed" || it.status == "pending" }
            .filter { parseDateTime(it.scheduledAt)?.toLocalDate()?.let { d -> !d.isBefore(LocalDate.now()) } == true }
            .minByOrNull { parseDateTime(it.scheduledAt) ?: LocalDateTime.MAX }
    }

    private fun parseDateTime(value: String): LocalDateTime? {
        return runCatching { LocalDateTime.parse(value.trim().replace(' ', 'T')) }.getOrNull()
    }

    fun logout() {
        viewModelScope.launch {
            authRepository.logout()
            _uiState.value = _uiState.value.copy(isLoggedOut = true)
        }
    }

    class Factory(
        private val patientRepository: PatientRepository,
        private val appointmentsRepository: AppointmentsRepository,
        private val authRepository: AuthRepository
    ) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return HomeViewModel(patientRepository, appointmentsRepository, authRepository) as T
        }
    }
}
