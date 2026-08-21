package com.dhrs.app.data.local

import com.dhrs.app.data.remote.dto.NotificationResponse
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow

class NotificationUnreadStore {
    private val _unreadCount = MutableStateFlow(0)
    val unreadCount: StateFlow<Int> = _unreadCount.asStateFlow()

    fun update(notifications: List<NotificationResponse>) {
        _unreadCount.value = notifications.count { it.readAt.isNullOrBlank() }
    }

    fun markAllRead() {
        _unreadCount.value = 0
    }
}
