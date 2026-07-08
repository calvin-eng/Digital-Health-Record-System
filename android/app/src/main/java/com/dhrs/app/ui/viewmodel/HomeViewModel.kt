package com.dhrs.app.ui.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.dhrs.app.data.remote.dto.PatientResponse
import com.dhrs.app.repository.AuthRepository
import com.dhrs.app.repository.PatientRepository
import com.dhrs.app.util.Resource
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class HomeUiState(
    val isLoading: Boolean = true,
    val patient: PatientResponse? = null,
    val error: String? = null,
    val isLoggedOut: Boolean = false
)

class HomeViewModel(
    private val patientRepository: PatientRepository,
    private val authRepository: AuthRepository
) : ViewModel() {

    private val _uiState = MutableStateFlow(HomeUiState())
    val uiState: StateFlow<HomeUiState> = _uiState.asStateFlow()

    init {
        loadPatient()
    }

    fun loadPatient() {
        viewModelScope.launch {
            _uiState.value = HomeUiState(isLoading = true)
            when (val result = patientRepository.getPatient()) {
                is Resource.Success -> {
                    _uiState.value = HomeUiState(isLoading = false, patient = result.data)
                }
                is Resource.Error -> {
                    _uiState.value = HomeUiState(isLoading = false, error = result.message)
                }
                is Resource.Loading -> { }
            }
        }
    }

    fun logout() {
        viewModelScope.launch {
            authRepository.logout()
            _uiState.value = _uiState.value.copy(isLoggedOut = true)
        }
    }

    class Factory(
        private val patientRepository: PatientRepository,
        private val authRepository: AuthRepository
    ) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return HomeViewModel(patientRepository, authRepository) as T
        }
    }
}
