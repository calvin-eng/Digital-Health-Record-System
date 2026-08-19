package com.dhrs.app.ui.viewmodel

import androidx.annotation.StringRes
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.dhrs.app.BuildConfig
import com.dhrs.app.R
import com.dhrs.app.data.local.ServerUrlManager
import com.dhrs.app.repository.AuthRepository
import com.dhrs.app.util.Resource
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class LoginUiState(
    val email: String = "",
    val password: String = "",
    val serverUrl: String = "",
    val showServerUrlField: Boolean = false,
    val isLoading: Boolean = false,
    @StringRes val errorRes: Int? = null,
    val isLoggedIn: Boolean = false,
    val role: String? = null
)

class LoginViewModel(
    private val authRepository: AuthRepository,
    private val serverUrlManager: ServerUrlManager?
) : ViewModel() {

    private val _uiState = MutableStateFlow(LoginUiState())
    val uiState: StateFlow<LoginUiState> = _uiState.asStateFlow()

    init {
        serverUrlManager?.let { manager ->
            viewModelScope.launch {
                _uiState.value = _uiState.value.copy(serverUrl = manager.getServerUrl())
            }
        }
    }

    /**
     * Dev-only reveal of the server URL field. Only honored on debug builds,
     * and only when the user long-presses the DHRS logo 5 times on login.
     */
    fun revealServerUrlField() {
        if (BuildConfig.DEBUG) {
            _uiState.value = _uiState.value.copy(showServerUrlField = true)
        }
    }

    fun onEmailChanged(email: String) {
        _uiState.value = _uiState.value.copy(email = email, errorRes = null)
    }

    fun onPasswordChanged(password: String) {
        _uiState.value = _uiState.value.copy(password = password, errorRes = null)
    }

    fun onServerUrlChanged(url: String) {
        _uiState.value = _uiState.value.copy(serverUrl = url, errorRes = null)
    }

    fun login() {
        val state = _uiState.value
        if (state.email.isBlank() || state.password.isBlank()) {
            _uiState.value = state.copy(errorRes = R.string.err_credentials_required)
            return
        }

        viewModelScope.launch {
            serverUrlManager?.let { manager ->
                val trimmed = state.serverUrl.trim()
                if (trimmed.isNotEmpty() && manager.getServerUrl() != trimmed) {
                    manager.saveServerUrl(trimmed)
                }
            }

            _uiState.value = _uiState.value.copy(isLoading = true, errorRes = null)
            when (val result = authRepository.login(state.email, state.password)) {
                is Resource.Success -> {
                    // Enforce mobile-app role restriction: only 'parent' may sign in here.
                    val userRole = result.data.role
                    if (userRole != "parent") {
                        // clear any saved tokens/role and show a clear message directing staff to web portal
                        try {
                            authRepository.logout()
                        } catch (_: Exception) { }
                        _uiState.value = _uiState.value.copy(
                            isLoading = false,
                            isLoggedIn = false,
                            role = userRole,
                            errorRes = R.string.parent_only_app
                        )
                    } else {
                        _uiState.value = _uiState.value.copy(
                            isLoading = false,
                            isLoggedIn = true,
                            role = userRole
                        )
                    }
                }
                is Resource.Error -> {
                    _uiState.value = _uiState.value.copy(isLoading = false, errorRes = result.messageRes)
                }
                is Resource.Loading -> { }
            }
        }
    }

    class Factory(
        private val authRepository: AuthRepository,
        private val serverUrlManager: ServerUrlManager?
    ) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return LoginViewModel(authRepository, serverUrlManager) as T
        }
    }
}