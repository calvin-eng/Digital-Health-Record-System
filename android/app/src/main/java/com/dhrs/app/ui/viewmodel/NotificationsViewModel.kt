package com.dhrs.app.ui.viewmodel

import androidx.annotation.StringRes
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.dhrs.app.R
import com.dhrs.app.data.remote.dto.NotificationResponse
import com.dhrs.app.data.local.NotificationUnreadStore
import com.dhrs.app.data.local.NotificationSystemPresenter
import com.dhrs.app.repository.NotificationsRepository
import com.dhrs.app.util.Resource
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class NotificationsUiState(
    val isLoading: Boolean = true,
    val notifications: List<NotificationResponse> = emptyList(),
    @StringRes val errorRes: Int? = null,
    val isLoggedOut: Boolean = false,
    val isMarkingRead: Boolean = false
)

class NotificationsViewModel(
    private val repository: NotificationsRepository,
    private val notificationUnreadStore: NotificationUnreadStore,
    private val notificationSystemPresenter: NotificationSystemPresenter
) : ViewModel() {

    private val _uiState = MutableStateFlow(NotificationsUiState())
    val uiState: StateFlow<NotificationsUiState> = _uiState.asStateFlow()

    init {
        loadNotifications()
    }

    fun loadNotifications() {
        viewModelScope.launch {
            _uiState.value = NotificationsUiState(isLoading = true)
            when (val result = repository.getNotifications()) {
                is Resource.Success -> {
                    _uiState.value = NotificationsUiState(
                        isLoading = false,
                        notifications = result.data
                    )
                    notificationUnreadStore.update(result.data)
                    notificationSystemPresenter.showUnread(result.data)
                }
                is Resource.Error -> {
                    _uiState.value = NotificationsUiState(
                        isLoading = false,
                        errorRes = result.messageRes,
                        isLoggedOut = result.messageRes == R.string.session_expired
                    )
                }
                is Resource.Loading -> { }
            }
        }
    }

    fun markAllRead() {
        viewModelScope.launch {
            _uiState.value = _uiState.value.copy(isMarkingRead = true)
            when (val result = repository.markAllRead()) {
                is Resource.Success -> {
                    notificationUnreadStore.markAllRead()
                    loadNotifications()
                }
                is Resource.Error -> {
                    _uiState.value = _uiState.value.copy(
                        isMarkingRead = false,
                        errorRes = result.messageRes
                    )
                }
                is Resource.Loading -> { }
            }
        }
    }

    class Factory(
        private val repository: NotificationsRepository,
        private val notificationUnreadStore: NotificationUnreadStore,
        private val notificationSystemPresenter: NotificationSystemPresenter
    ) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return NotificationsViewModel(
                repository,
                notificationUnreadStore,
                notificationSystemPresenter
            ) as T
        }
    }
}
