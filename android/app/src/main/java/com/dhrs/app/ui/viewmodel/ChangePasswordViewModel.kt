package com.dhrs.app.ui.viewmodel

import androidx.annotation.StringRes
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.dhrs.app.R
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
    @StringRes val currentPasswordErrorRes: Int? = null,
    @StringRes val newPasswordErrorRes: Int? = null,
    @StringRes val confirmPasswordErrorRes: Int? = null,
    @StringRes val errorRes: Int? = null,
    val saved: Boolean = false,
    val isLoggedOut: Boolean = false
)

class ChangePasswordViewModel(
    private val profileApi: ProfileApi
) : ViewModel() {

    private val _uiState = MutableStateFlow(ChangePasswordUiState())
    val uiState: StateFlow<ChangePasswordUiState> = _uiState.asStateFlow()

    fun onCurrentPasswordChanged(value: String) {
        _uiState.value = _uiState.value.copy(currentPassword = value, currentPasswordErrorRes = null, errorRes = null)
    }

    fun onNewPasswordChanged(value: String) {
        _uiState.value = _uiState.value.copy(newPassword = value, newPasswordErrorRes = null, errorRes = null)
    }

    fun onConfirmPasswordChanged(value: String) {
        _uiState.value = _uiState.value.copy(confirmPassword = value, confirmPasswordErrorRes = null, errorRes = null)
    }

    fun save() {
        val state = _uiState.value
        val currentPasswordError = if (state.currentPassword.isBlank()) R.string.err_current_password_required else null
        val newPasswordError = when {
            state.newPassword.length < 8 -> R.string.err_new_password_min
            else -> null
        }
        val confirmPasswordError = when {
            state.confirmPassword.isBlank() -> R.string.err_confirm_password_required
            state.confirmPassword != state.newPassword -> R.string.err_password_mismatch
            else -> null
        }
        if (currentPasswordError != null || newPasswordError != null || confirmPasswordError != null) {
            _uiState.value = _uiState.value.copy(
                currentPasswordErrorRes = currentPasswordError,
                newPasswordErrorRes = newPasswordError,
                confirmPasswordErrorRes = confirmPasswordError
            )
            return
        }

        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isSaving = true, errorRes = null, saved = false)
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
                        422 -> R.string.err_check_current_password
                        else -> R.string.err_change_password_failed
                    }
                    _uiState.value = _uiState.value.copy(isSaving = false, errorRes = message)
                }
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(isSaving = false, errorRes = R.string.network_error)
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