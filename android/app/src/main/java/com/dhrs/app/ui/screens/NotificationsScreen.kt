package com.dhrs.app.ui.screens

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.Notifications
import androidx.compose.material.ExperimentalMaterialApi
import androidx.compose.material.pullrefresh.PullRefreshIndicator
import androidx.compose.material.pullrefresh.pullRefresh
import androidx.compose.material.pullrefresh.rememberPullRefreshState
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.dhrs.app.data.remote.dto.NotificationResponse
import com.dhrs.app.R
import com.dhrs.app.ui.navigation.AppDrawerHost
import com.dhrs.app.ui.theme.CurvedHeader
import com.dhrs.app.ui.theme.Danger
import com.dhrs.app.ui.theme.DangerBg
import com.dhrs.app.ui.theme.Primary
import com.dhrs.app.ui.theme.PrimaryButton
import com.dhrs.app.ui.theme.PrimaryTint
import com.dhrs.app.ui.theme.SectionCard
import com.dhrs.app.ui.theme.Secondary
import com.dhrs.app.ui.theme.Success
import com.dhrs.app.ui.theme.Warning
import com.dhrs.app.ui.theme.White
import com.dhrs.app.ui.viewmodel.NotificationsViewModel

@OptIn(ExperimentalMaterialApi::class)
@Composable
fun NotificationsScreen(
    onLoggedOut: () -> Unit,
    onBack: (() -> Unit)? = null,
    viewModel: NotificationsViewModel = viewModel(),
    currentLanguage: String = "en",
    onToggleLanguage: () -> Unit = {}
) {
    val state by viewModel.uiState.collectAsState()
    val refreshState = rememberPullRefreshState(
        refreshing = state.isLoading,
        onRefresh = viewModel::loadNotifications
    )

    if (state.isLoggedOut) {
        onLoggedOut()
        return
    }

    AppDrawerHost(
        currentLanguage = currentLanguage,
        onToggleLanguage = onToggleLanguage
    ) { openDrawer ->
        Column(modifier = Modifier.fillMaxSize()) {
            CurvedHeader(
                onBack = onBack,
                onMenuClick = openDrawer,
                currentLanguage = currentLanguage,
                onToggleLanguage = onToggleLanguage
            ) {
            Column {
                Text(
                    text = stringResource(R.string.notifications),
                    style = MaterialTheme.typography.titleLarge,
                    color = White,
                    fontWeight = FontWeight.SemiBold
                )
                Text(
                    text = stringResource(R.string.dhrs_ministry),
                    style = MaterialTheme.typography.labelMedium,
                    color = White.copy(alpha = 0.8f)
                )
            }
        }

        Box(modifier = Modifier.fillMaxSize().pullRefresh(refreshState)) {
            Column(modifier = Modifier.fillMaxSize()) {
                PrimaryButton(
                    onClick = viewModel::markAllRead,
                    text = stringResource(R.string.mark_all_read),
                    modifier = Modifier.padding(horizontal = 16.dp, vertical = 12.dp),
                    enabled = !state.isMarkingRead && state.notifications.isNotEmpty()
                )

                Column(modifier = Modifier.fillMaxSize().padding(horizontal = 16.dp)) {
            when {
                state.isLoading -> {
                    Box(
                        modifier = Modifier.fillMaxSize(),
                        contentAlignment = Alignment.Center
                    ) {
                        CircularProgressIndicator()
                    }
                }
                state.errorRes != null -> {
                    SectionCard(containerColor = DangerBg) {
                        Text(
                            text = stringResource(state.errorRes!!),
                            style = MaterialTheme.typography.bodyMedium,
                            color = Danger
                        )
                    }
                }
                state.notifications.isEmpty() -> {
                    Box(
                        modifier = Modifier.fillMaxSize(),
                        contentAlignment = Alignment.Center
                    ) {
                        Text(
                            text = stringResource(R.string.no_notifications),
                            style = MaterialTheme.typography.bodyLarge,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                    }
                }
                else -> {
                    LazyColumn(
                        modifier = Modifier.fillMaxSize(),
                        contentPadding = androidx.compose.foundation.layout.PaddingValues(bottom = 12.dp)
                    ) {
                        items(state.notifications, key = { it.id }) { notification ->
                            NotificationRow(notification)
                            Spacer(modifier = Modifier.height(12.dp))
                        }
                    }
                }
            }
                }
            }
            PullRefreshIndicator(
                refreshing = state.isLoading,
                state = refreshState,
                modifier = Modifier.align(Alignment.TopCenter)
            )
        }
    }
}
}

@Composable
private fun NotificationRow(notification: NotificationResponse) {
    val isUnread = notification.readAt == null

    SectionCard(modifier = Modifier.fillMaxWidth()) {
        Box(modifier = Modifier.fillMaxWidth()) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Box(
                    modifier = Modifier
                        .size(40.dp)
                        .clip(CircleShape)
                        .background(PrimaryTint),
                    contentAlignment = Alignment.Center
                ) {
                    Icon(
                        imageVector = Icons.Outlined.Notifications,
                        contentDescription = null,
                        tint = Primary,
                        modifier = Modifier.size(20.dp)
                    )
                }

                Spacer(modifier = Modifier.width(12.dp))

                Column(modifier = Modifier.weight(1f)) {
                    Text(
                        text = notification.message,
                        style = MaterialTheme.typography.bodyMedium,
                        fontWeight = if (isUnread) FontWeight.Bold else FontWeight.Normal,
                        color = MaterialTheme.colorScheme.onSurface
                    )
                    Spacer(modifier = Modifier.height(2.dp))
                    Text(
                        text = notification.createdAt,
                        style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }

            if (isUnread) {
                Box(
                    modifier = Modifier
                        .align(Alignment.TopEnd)
                        .size(8.dp)
                        .clip(CircleShape)
                        .background(notificationDotColor(notification.type))
                )
            }
        }
    }
}

private enum class NotificationCategory { Reminder, Approval, RecordUpdate, System }

private fun notificationCategory(type: String?): NotificationCategory = when (type) {
    "appointment_reminder", "vaccination_due", "milestone_due" -> NotificationCategory.Reminder
    "appointment_change_outcome", "appointment_request_outcome",
    "maternal_visit_suggestion_outcome", "appointment_change_approved" -> NotificationCategory.Approval
    "badge_earned" -> NotificationCategory.RecordUpdate
    else -> NotificationCategory.System
}

private fun notificationDotColor(type: String?): Color = when (notificationCategory(type)) {
    NotificationCategory.Reminder -> Warning
    NotificationCategory.Approval -> Success
    NotificationCategory.RecordUpdate -> Primary
    NotificationCategory.System -> Secondary
}
