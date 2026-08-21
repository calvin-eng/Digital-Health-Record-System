package com.dhrs.app.ui.viewmodel

import android.content.Context
import android.net.Uri
import androidx.annotation.StringRes
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.dhrs.app.R
import com.dhrs.app.data.remote.dto.ParentBadgeResponse
import com.dhrs.app.repository.AuthRepository
import com.dhrs.app.repository.PatientRepository
import com.dhrs.app.repository.ProfileRepository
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
    val regNo: String? = null,
    val role: String = "parent",
    val badge: ParentBadgeResponse? = null,
    val avatarUrl: String? = null,
    val isUploading: Boolean = false,
    val isRemoving: Boolean = false,
    @StringRes val photoMessage: Int? = null,
    @StringRes val errorRes: Int? = null,
    val isLoggedOut: Boolean = false
)

class AccountViewModel(
    private val authRepository: AuthRepository,
    private val profileRepository: ProfileRepository,
    private val patientRepository: PatientRepository
) : ViewModel() {

    private val _uiState = MutableStateFlow(AccountUiState())
    val uiState: StateFlow<AccountUiState> = _uiState.asStateFlow()

    init {
        loadProfile()
        loadBadge()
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
            val cached = authRepository.getCachedUser()
            val name = authRepository.getUserName() ?: cached?.name ?: ""
            val email = authRepository.getUserEmail() ?: cached?.email ?: ""
            val phone = authRepository.getUserPhone() ?: cached?.phone
            val role = authRepository.getRole() ?: "parent"
            val avatarUrl = authRepository.getAvatarUrl()
            var regNo: String? = null
            when (val result = patientRepository.getPatient()) {
                is Resource.Success -> regNo = result.data.regNumber
                is Resource.Error -> {
                    if (result.messageRes == R.string.session_expired) {
                        _uiState.value = _uiState.value.copy(isLoggedOut = true)
                    }
                }
                is Resource.Loading -> { }
            }
            _uiState.value = _uiState.value.copy(
                isLoading = false,
                name = name,
                email = email,
                phone = phone,
                role = role,
                avatarUrl = avatarUrl,
                regNo = regNo
            )
        }
    }

    private fun loadBadge() {
        viewModelScope.launch {
            when (val result = profileRepository.getBadge()) {
                is Resource.Success -> {
                    _uiState.value = _uiState.value.copy(badge = result.data)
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

    fun uploadProfilePicture(uri: Uri, context: Context) {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isUploading = true, errorRes = null)
            try {
                val inputStream = context.contentResolver.openInputStream(uri)
                val bytes = inputStream?.readBytes() ?: run {
                    _uiState.value = _uiState.value.copy(isUploading = false, errorRes = R.string.err_could_not_read_image)
                    return@launch
                }
                inputStream.close()

                val requestBody = bytes.toRequestBody("image/*".toMediaTypeOrNull())
                val part = MultipartBody.Part.createFormData("profile_picture", "avatar.jpg", requestBody)

                when (val result = profileRepository.uploadProfilePicture(part)) {
                    is Resource.Success -> {
                        authRepository.saveAvatarUrl(result.data)
                        _uiState.value = _uiState.value.copy(isUploading = false, avatarUrl = result.data)
                    }
                    is Resource.Error -> {
                        if (result.messageRes == R.string.session_expired) {
                            _uiState.value = _uiState.value.copy(isUploading = false, isLoggedOut = true)
                        } else {
                            _uiState.value = _uiState.value.copy(isUploading = false, errorRes = R.string.err_upload_failed)
                        }
                    }
                    is Resource.Loading -> { }
                }
            } catch (e: Exception) {
                _uiState.value = _uiState.value.copy(isUploading = false, errorRes = R.string.err_upload_failed)
            }
        }
    }

    fun deleteProfilePicture() {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isRemoving = true, errorRes = null, photoMessage = null)
            when (val result = profileRepository.deleteProfilePicture()) {
                is Resource.Success -> {
                    authRepository.clearAvatarUrl()
                    _uiState.value = _uiState.value.copy(
                        isRemoving = false,
                        avatarUrl = null,
                        photoMessage = R.string.photo_removed
                    )
                }
                is Resource.Error -> {
                    if (result.messageRes == R.string.session_expired) {
                        _uiState.value = _uiState.value.copy(isRemoving = false, isLoggedOut = true)
                    } else {
                        _uiState.value = _uiState.value.copy(isRemoving = false, errorRes = R.string.err_remove_photo_failed)
                    }
                }
                is Resource.Loading -> { }
            }
        }
    }

    fun clearPhotoMessage() {
        _uiState.value = _uiState.value.copy(photoMessage = null)
    }

    fun refresh() {
        loadProfile()
        loadBadge()
    }

    fun logout() {
        viewModelScope.launch {
            authRepository.logout()
            _uiState.value = _uiState.value.copy(isLoggedOut = true)
        }
    }

    class Factory(
        private val authRepository: AuthRepository,
        private val profileRepository: ProfileRepository,
        private val patientRepository: PatientRepository
    ) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return AccountViewModel(authRepository, profileRepository, patientRepository) as T
        }
    }
}
