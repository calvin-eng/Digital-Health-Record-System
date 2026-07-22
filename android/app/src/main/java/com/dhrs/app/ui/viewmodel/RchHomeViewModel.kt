package com.dhrs.app.ui.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.dhrs.app.repository.AppointmentsRepository
import com.dhrs.app.repository.AuthRepository
import com.dhrs.app.repository.ChildrenRepository
import com.dhrs.app.util.Resource
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class RchHomeUiState(
    val isLoading: Boolean = true,
    val totalChildren: Int = 0,
    val todayAppointments: Int = 0,
    val userName: String = "Mtumiaji",
    val avatarUrl: String? = null,
    val error: String? = null,
    val isLoggedOut: Boolean = false
)

class RchHomeViewModel(
    private val childrenRepository: ChildrenRepository,
    private val appointmentsRepository: AppointmentsRepository,
    private val authRepository: AuthRepository
) : ViewModel() {

    private val _uiState = MutableStateFlow(RchHomeUiState())
    val uiState: StateFlow<RchHomeUiState> = _uiState.asStateFlow()

    init {
        loadData()
        viewModelScope.launch {
            authRepository.avatarUrlFlow.collect { url ->
                _uiState.value = _uiState.value.copy(avatarUrl = url)
            }
        }
    }

    fun loadData() {
        viewModelScope.launch {
            val userName = authRepository.getUserName() ?: "Mtumiaji"
            val avatarUrl = authRepository.getAvatarUrl()
            _uiState.value = RchHomeUiState(isLoading = true, userName = userName, avatarUrl = avatarUrl)
            var children = 0
            var appointments = 0
            var loggedOut = false
            var errorMsg: String? = null

            when (val childrenResult = childrenRepository.getChildren()) {
                is Resource.Success -> children = childrenResult.data.size
                is Resource.Error -> {
                    if (childrenResult.message == "Session expired. Please login again.") {
                        loggedOut = true
                    } else {
                        errorMsg = childrenResult.message
                    }
                }
                is Resource.Loading -> { }
            }

            when (val apptResult = appointmentsRepository.getAppointments()) {
                is Resource.Success -> appointments = apptResult.data.size
                is Resource.Error -> {
                    if (apptResult.message == "Session expired. Please login again.") {
                        loggedOut = true
                    } else if (errorMsg == null) {
                        errorMsg = apptResult.message
                    }
                }
                is Resource.Loading -> { }
            }

            _uiState.value = RchHomeUiState(
                isLoading = false,
                totalChildren = children,
                todayAppointments = appointments,
                userName = userName,
                avatarUrl = avatarUrl,
                error = errorMsg,
                isLoggedOut = loggedOut
            )
        }
    }

    fun logout() {
        viewModelScope.launch {
            authRepository.logout()
            _uiState.value = _uiState.value.copy(isLoggedOut = true)
        }
    }

    class Factory(
        private val childrenRepository: ChildrenRepository,
        private val appointmentsRepository: AppointmentsRepository,
        private val authRepository: AuthRepository
    ) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return RchHomeViewModel(childrenRepository, appointmentsRepository, authRepository) as T
        }
    }
}
