package com.dhrs.app.ui.viewmodel

import androidx.annotation.StringRes
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.dhrs.app.R
import com.dhrs.app.data.remote.api.ProfileApi
import com.dhrs.app.data.remote.dto.UpdateProfileRequest
import com.dhrs.app.repository.AuthRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class EditProfileUiState(
    val isLoading: Boolean = true,
    val isSaving: Boolean = false,
    val name: String = "",
    val email: String = "",
    val phone: String = "",
    @StringRes val nameErrorRes: Int? = null,
    @StringRes val emailErrorRes: Int? = null,
    @StringRes val errorRes: Int? = null,
    val saved: Boolean = false,
    val isLoggedOut: Boolean = false
)

class EditProfileViewModel(
    private val authRepository: AuthRepository,
    private val profileApi: ProfileApi
) : ViewModel() {

    private val _uiState = MutableStateFlow(EditProfileUiState())
    val uiState: StateFlow<EditProfileUiState> = _uiState.asStateFlow()

    init {
        viewModelScope.launch {
            val name = authRepository.getUserName()
            val email = authRepository.getUserEmail()
            val phone = authRepository.getUserPhone()
            _uiState.value = _uiState.value.copy(
                isLoading = false,
                name = name ?: "",
                email = email ?: "",
                phone = phone ?: ""
            )
        }
    }

    fun onNameChanged(value: String) {
        _uiState.value = _uiState.value.copy(name = value, nameErrorRes = null, errorRes = null)
    }

    fun onEmailChanged(value: String) {
        _uiState.value = _uiState.value.copy(email = value, emailErrorRes = null, errorRes = null)
    }

    fun onPhoneChanged(value: String) {
        _uiState.value = _uiState.value.copy(phone = value, errorRes = null)
    }

    fun save() {
        val state = _uiState.value
        val nameError = if (state.name.isBlank()) R.string.err_name_required else null
        val emailError = when {
            state.email.isBlank() -> R.string.err_email_required
            !android.util.Patterns.EMAIL_ADDRESS.matcher(state.email).matches() -> R.string.err_email_invalid
            else -> null
        }
        if (nameError != null || emailError != null) {
            _uiState.value = _uiState.value.copy(nameErrorRes = nameError, emailErrorRes = emailError)
            return
        }

        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isSaving = true, errorRes = null, saved = false)
            try {
                val response = profileApi.updateProfile(
                    UpdateProfileRequest(
                        name = state.name.trim(),
                        email = state.email.trim(),
                        phone = state.phone.trim().ifEmpty { null }
                    )
                )
                if (response.isSuccessful) {
                    val body = response.body()
                    val name = body?.name ?: state.name.trim()
                    val email = body?.email ?: state.email.trim()
                    val phone = body?.phone
                    authRepository.saveUserInfo(name, email, phone)
                    _uiState.value = _uiState.value.copy(
                        isSaving = false,
                        saved = true,
                        name = name,
                        email = email,
                        phone = phone ?: ""
                    )
                } else if (response.code() == 401) {
                    _uiState.value = _uiState.value.copy(isSaving = false, isLoggedOut = true)
                } else {
                    _uiState.value = _uiState.value.copy(isSaving = false, errorRes = R.string.err_update_profile_failed)
                }
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(isSaving = false, errorRes = R.string.network_error)
            }
        }
    }

    class Factory(
        private val authRepository: AuthRepository,
        private val profileApi: ProfileApi
    ) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return EditProfileViewModel(authRepository, profileApi) as T
        }
    }
}