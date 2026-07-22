package com.dhrs.app.ui.viewmodel

import android.content.Context
import android.net.Uri
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.dhrs.app.data.remote.api.ProfileApi
import com.dhrs.app.data.remote.dto.UserDto
import com.dhrs.app.repository.AuthRepository
import com.dhrs.app.util.Resource
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import okhttp3.MediaType.Companion.toMediaTypeOrNull
import okhttp3.MultipartBody
import okhttp3.RequestBody.Companion.toRequestBody

data class AccountUiState(
    val isLoading: Boolean = false,
    val name: String = "",
    val email: String = "",
    val phone: String? = null,
    val role: String = "parent",
    val avatarUrl: String? = null,
    val isUploading: Boolean = false,
    val error: String? = null,
    val isLoggedOut: Boolean = false
)

class AccountViewModel(
    private val authRepository: AuthRepository,
    private val profileApi: ProfileApi
) : ViewModel() {

    private val _uiState = MutableStateFlow(AccountUiState())
    val uiState: StateFlow<AccountUiState> = _uiState.asStateFlow()

    init {
        loadProfile()
        viewModelScope.launch {
            authRepository.avatarUrlFlow.collect { url ->
                if (url != _uiState.value.avatarUrl) {
                    _uiState.value = _uiState.value.copy(avatarUrl = url)
                }
            }
        }
    }

    private fun loadProfile() {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isLoading = true)
            val name = authRepository.getCachedUser()?.name ?: ""
            val email = authRepository.getCachedUser()?.email ?: ""
            val phone = authRepository.getCachedUser()?.phone
            val role = authRepository.getRole() ?: "parent"
            val avatarUrl = authRepository.getAvatarUrl()
            _uiState.value = _uiState.value.copy(
                isLoading = false,
                name = name,
                email = email,
                phone = phone,
                role = role,
                avatarUrl = avatarUrl
            )
        }
    }

    fun uploadProfilePicture(uri: Uri, context: Context) {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isUploading = true, error = null)
            try {
                val inputStream = context.contentResolver.openInputStream(uri)
                val bytes = inputStream?.readBytes() ?: run {
                    _uiState.value = _uiState.value.copy(isUploading = false, error = "Could not read image")
                    return@launch
                }
                inputStream.close()

                val requestBody = bytes.toRequestBody("image/*".toMediaTypeOrNull())
                val part = MultipartBody.Part.createFormData("profile_picture", "avatar.jpg", requestBody)

                val response = profileApi.uploadProfilePicture(part)
                if (response.isSuccessful) {
                    val url = response.body()?.avatarUrl
                    if (url != null) {
                        authRepository.saveAvatarUrl(url)
                        _uiState.value = _uiState.value.copy(isUploading = false, avatarUrl = url)
                    } else {
                        _uiState.value = _uiState.value.copy(isUploading = false, error = "Hitilafu ya kupakia picha")
                    }
                } else {
                    _uiState.value = _uiState.value.copy(isUploading = false, error = "Hitilafu ya kupakia picha")
                }
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(isUploading = false, error = "Hitilafu ya kupakia picha")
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
        private val authRepository: AuthRepository,
        private val profileApi: ProfileApi
    ) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return AccountViewModel(authRepository, profileApi) as T
        }
    }
}
