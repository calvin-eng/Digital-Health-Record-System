package com.dhrs.app.ui.viewmodel

import androidx.annotation.StringRes
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.dhrs.app.R
import com.dhrs.app.data.remote.dto.AppointmentResponse
import com.dhrs.app.data.remote.dto.PatientResponse
import com.dhrs.app.data.local.NotificationUnreadStore
import com.dhrs.app.data.local.NotificationSystemPresenter
import com.dhrs.app.repository.AppointmentsRepository
import com.dhrs.app.repository.AuthRepository
import com.dhrs.app.repository.MaternalRecordsRepository
import com.dhrs.app.repository.NotificationsRepository
import com.dhrs.app.repository.PatientRepository
import com.dhrs.app.util.Resource
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.delay
import kotlinx.coroutines.isActive
import kotlinx.coroutines.launch
import java.time.LocalDate
import java.time.LocalDateTime

data class HomeUiState(
    val isLoading: Boolean = true,
    val patient: PatientResponse? = null,
    val upcomingAppointment: AppointmentResponse? = null,
    val upcomingAppointmentsCount: Int = 0,
    val newNotificationsCount: Int = 0,
    val recordsCount: Int = 0,
    val needsAttention: Boolean = false,
    val avatarUrl: String? = null,
    @StringRes val errorRes: Int? = null,
    val isLoggedOut: Boolean = false
)

class HomeViewModel(
    private val patientRepository: PatientRepository,
    private val appointmentsRepository: AppointmentsRepository,
    private val notificationsRepository: NotificationsRepository,
    private val recordsRepository: MaternalRecordsRepository,
    private val authRepository: AuthRepository,
    private val notificationUnreadStore: NotificationUnreadStore,
    private val notificationSystemPresenter: NotificationSystemPresenter
) : ViewModel() {

    private val _uiState = MutableStateFlow(HomeUiState())
    val uiState: StateFlow<HomeUiState> = _uiState.asStateFlow()

    init {
        viewModelScope.launch {
            notificationUnreadStore.unreadCount.collect { count ->
                _uiState.value = _uiState.value.copy(newNotificationsCount = count)
            }
        }
        loadData()
        viewModelScope.launch {
            while (isActive) {
                delay(NOTIFICATION_POLL_MS)
                loadNotifications()
            }
        }
    }

    fun loadData() {
        loadPatient()
        loadNotifications()
        loadRecords()
        loadAppointments()
        viewModelScope.launch {
            authRepository.avatarUrlFlow.collect { url ->
                _uiState.value = _uiState.value.copy(avatarUrl = url)
            }
        }
    }

    fun loadPatient() {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isLoading = true, errorRes = null)
            when (val result = patientRepository.getPatient()) {
                is Resource.Success -> {
                    _uiState.value = _uiState.value.copy(isLoading = false, patient = result.data)
                }
                is Resource.Error -> {
                    _uiState.value = _uiState.value.copy(isLoading = false, errorRes = result.messageRes)
                }
                is Resource.Loading -> { }
            }
        }
    }

    private fun loadAppointments() {
        viewModelScope.launch {
            when (val result = appointmentsRepository.getAppointments()) {
                is Resource.Success -> {
                    val upcoming = upcomingAppointments(result.data)
                    _uiState.value = _uiState.value.copy(
                        upcomingAppointment = upcoming.minByOrNull {
                            parseDateTime(it.scheduledAt) ?: LocalDateTime.MAX
                        },
                        upcomingAppointmentsCount = upcoming.size,
                        needsAttention = needsAppointmentAttention(result.data)
                    )
                }
                is Resource.Error -> {
                    if (result.messageRes == R.string.session_expired) {
                        _uiState.value = _uiState.value.copy(isLoggedOut = true)
                    }
                }
                is Resource.Loading -> { }
            }
        }
    }

    private fun loadNotifications() {
        viewModelScope.launch {
            when (val result = notificationsRepository.getNotifications()) {
                is Resource.Success -> {
                    notificationUnreadStore.update(result.data)
                    notificationSystemPresenter.showUnread(result.data)
                }
                is Resource.Error -> {
                    if (result.messageRes == R.string.session_expired) {
                        _uiState.value = _uiState.value.copy(isLoggedOut = true)
                    }
                }
                is Resource.Loading -> { }
            }
        }
    }

    private fun loadRecords() {
        viewModelScope.launch {
            when (val result = recordsRepository.getRecords()) {
                is Resource.Success -> {
                    _uiState.value = _uiState.value.copy(recordsCount = result.data.size)
                }
                is Resource.Error -> {
                    if (result.messageRes == R.string.session_expired) {
                        _uiState.value = _uiState.value.copy(isLoggedOut = true)
                    }
                }
                is Resource.Loading -> { }
            }
        }
    }

    /** Active (not past/completed) confirmed+pending appointments. */
    private fun upcomingAppointments(appointments: List<AppointmentResponse>): List<AppointmentResponse> {
        return appointments
            .filter { it.status == "confirmed" || it.status == "pending" || it.status == "arrived" }
            .filter { parseDateTime(it.scheduledAt)?.toLocalDate()?.let { d -> !d.isBefore(LocalDate.now()) } == true }
    }

    /**
     * Needs-attention flag for the alert dot: any active appointment that is
     * still pending or is due within the next 48 hours.
     */
    private fun needsAppointmentAttention(appointments: List<AppointmentResponse>): Boolean {
        val now = LocalDateTime.now()
        return appointments.any { appointment ->
            val scheduled = parseDateTime(appointment.scheduledAt) ?: return@any false
            val active = appointment.status == "confirmed" || appointment.status == "pending" || appointment.status == "arrived"
            val dueSoon = !scheduled.isBefore(now) && !scheduled.isAfter(now.plusHours(48))
            active && (appointment.status == "pending" || dueSoon)
        }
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
        private val notificationsRepository: NotificationsRepository,
        private val recordsRepository: MaternalRecordsRepository,
        private val authRepository: AuthRepository,
        private val notificationUnreadStore: NotificationUnreadStore,
        private val notificationSystemPresenter: NotificationSystemPresenter
    ) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return HomeViewModel(
                patientRepository,
                appointmentsRepository,
                notificationsRepository,
                recordsRepository,
                authRepository,
                notificationUnreadStore,
                notificationSystemPresenter
            ) as T
        }
    }

    companion object {
        private const val NOTIFICATION_POLL_MS = 60_000L
    }
}
