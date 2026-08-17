package com.dhrs.app.ui.viewmodel

import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.dhrs.app.data.remote.api.ProfileApi
import com.dhrs.app.data.remote.dto.ChangePasswordRequest
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class ChangePasswordUiState(
    val isSaving: Boolean = false,
    val currentPassword: String = "",
    val newPassword: String = "",
    val confirmPassword: String = "",
    val currentPasswordError: String? = null,
    val newPasswordError: String? = null,
    val confirmPasswordError: String? = null,
    val error: String? = null,
    val saved: Boolean = false,
    val isLoggedOut: Boolean = false
)

class ChangePasswordViewModel(
    private val profileApi: ProfileApi
) : ViewModel() {

    private val _uiState = MutableStateFlow(ChangePasswordUiState())
    val uiState: StateFlow<ChangePasswordUiState> = _uiState.asStateFlow()

    fun onCurrentPasswordChanged(value: String) {
        _uiState.value = _uiState.value.copy(currentPassword = value, currentPasswordError = null, error = null)
    }

    fun onNewPasswordChanged(value: String) {
        _uiState.value = _uiState.value.copy(newPassword = value, newPasswordError = null, error = null)
    }

    fun onConfirmPasswordChanged(value: String) {
        _uiState.value = _uiState.value.copy(confirmPassword = value, confirmPasswordError = null, error = null)
    }

    fun save() {
        val state = _uiState.value
        val currentPasswordError = if (state.currentPassword.isBlank()) "Enter your current password" else null
        val newPasswordError = when {
            state.newPassword.length < 8 -> "New password must be at least 8 characters"
            else -> null
        }
        val confirmPasswordError = when {
            state.confirmPassword.isBlank() -> "Confirm your new password"
            state.confirmPassword != state.newPassword -> "Passwords do not match"
            else -> null
        }
        if (currentPasswordError != null || newPasswordError != null || confirmPasswordError != null) {
            _uiState.value = _uiState.value.copy(
                currentPasswordError = currentPasswordError,
                newPasswordError = newPasswordError,
                confirmPasswordError = confirmPasswordError
            )
            return
        }

        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isSaving = true, error = null, saved = false)
            try {
                val response = profileApi.changePassword(
                    ChangePasswordRequest(
                        currentPassword = state.currentPassword,
                        password = state.newPassword,
                        passwordConfirmation = state.confirmPassword
                    )
                )
                if (response.isSuccessful) {
                    _uiState.value = _uiState.value.copy(isSaving = false, saved = true)
                } else if (response.code() == 401) {
                    _uiState.value = _uiState.value.copy(isSaving = false, isLoggedOut = true)
                } else {
                    val message = when (response.code()) {
                        422 -> "Check your current password or password requirements"
                        else -> "Failed to change password"
                    }
                    _uiState.value = _uiState.value.copy(isSaving = false, error = message)
                }
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(isSaving = false, error = "Network error: ${e.localizedMessage}")
            }
        }
    }

    class Factory(
        private val profileApi: ProfileApi
    ) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return ChangePasswordViewModel(profileApi) as T
        }
    }
}