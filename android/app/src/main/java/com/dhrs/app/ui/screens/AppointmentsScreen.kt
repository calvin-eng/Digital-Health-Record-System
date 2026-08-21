package com.dhrs.app.ui.screens

import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Arrangement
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
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.ChevronRight
import androidx.compose.material.icons.outlined.CalendarMonth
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
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.dhrs.app.R
import com.dhrs.app.data.remote.dto.AppointmentResponse
import com.dhrs.app.ui.navigation.AppDrawerHost
import com.dhrs.app.ui.theme.CurvedHeader
import com.dhrs.app.ui.theme.Danger
import com.dhrs.app.ui.theme.DangerBg
import com.dhrs.app.ui.theme.Primary
import com.dhrs.app.ui.theme.PrimaryTint
import com.dhrs.app.ui.theme.SectionCard
import com.dhrs.app.ui.theme.StatusChip
import com.dhrs.app.ui.theme.StatusVariant
import com.dhrs.app.ui.theme.White
import com.dhrs.app.ui.viewmodel.AppointmentsViewModel
import java.time.LocalDateTime
import java.time.format.DateTimeFormatter

enum class AppointmentTab(val labelRes: Int) {
    All(R.string.filter_all),
    Upcoming(R.string.status_upcoming),
    Completed(R.string.status_completed),
    Cancelled(R.string.status_cancelled)
}

@OptIn(ExperimentalMaterialApi::class)
@Composable
fun AppointmentsScreen(
    onLoggedOut: () -> Unit,
    onAppointmentClick: (AppointmentResponse) -> Unit = {},
    onBack: (() -> Unit)? = null,
    viewModel: AppointmentsViewModel = viewModel(),
    currentLanguage: String = "en",
    onToggleLanguage: () -> Unit = {}
) {
    val state by viewModel.uiState.collectAsState()
    var selectedTab by remember { mutableStateOf(AppointmentTab.All) }
    val refreshState = rememberPullRefreshState(
        refreshing = state.isLoading,
        onRefresh = viewModel::loadAppointments
    )

    if (state.isLoggedOut) {
        onLoggedOut()
        return
    }

    val filteredAppointments = remember(state.appointments, selectedTab) {
        when (selectedTab) {
            AppointmentTab.All -> state.appointments
            AppointmentTab.Upcoming -> state.appointments
                .filter { it.status == "pending" || it.status == "confirmed" || it.status == "arrived" }
            AppointmentTab.Completed -> state.appointments.filter { it.status == "completed" }
            AppointmentTab.Cancelled -> state.appointments.filter { it.status == "cancelled" }
        }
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
                    text = stringResource(R.string.appointments),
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
                AppointmentTabs(
                    selected = selectedTab,
                    onSelect = { selectedTab = it },
                    modifier = Modifier.padding(horizontal = 16.dp)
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
                filteredAppointments.isEmpty() -> {
                    Box(
                        modifier = Modifier.fillMaxSize(),
                        contentAlignment = Alignment.Center
                    ) {
                        Text(
                            text = stringResource(R.string.no_appointments),
                            style = MaterialTheme.typography.bodyLarge,
                            color = MaterialTheme.colorScheme.onSurfaceVariant
                        )
                    }
                }
                else -> {
                    LazyColumn(
                        modifier = Modifier.fillMaxSize(),
                        verticalArrangement = Arrangement.spacedBy(12.dp)
                    ) {
                        items(filteredAppointments, key = { it.id }) { appointment ->
                            AppointmentRow(
                                appointment = appointment,
                                onClick = { onAppointmentClick(appointment) }
                            )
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
private fun AppointmentTabs(
    selected: AppointmentTab,
    onSelect: (AppointmentTab) -> Unit,
    modifier: Modifier = Modifier
) {
    Row(modifier = modifier.fillMaxWidth()) {
        AppointmentTab.entries.forEach { tab ->
            val isSelected = tab == selected
            Column(
                modifier = Modifier
                    .weight(1f)
                    .clickable { onSelect(tab) },
                horizontalAlignment = Alignment.CenterHorizontally
            ) {
                Spacer(modifier = Modifier.height(12.dp))
                Text(
                    text = stringResource(tab.labelRes),
                    style = MaterialTheme.typography.labelLarge,
                    color = if (isSelected) Primary else MaterialTheme.colorScheme.onSurfaceVariant,
                    fontWeight = if (isSelected) FontWeight.SemiBold else FontWeight.Normal
                )
                Spacer(modifier = Modifier.height(8.dp))
                Box(
                    modifier = Modifier
                        .fillMaxWidth()
                        .height(3.dp)
                        .clip(RoundedCornerShape(topStart = 2.dp, topEnd = 2.dp))
                        .background(if (isSelected) Primary else Color.Transparent)
                )
            }
        }
    }
}

@Composable
private fun AppointmentRow(
    appointment: AppointmentResponse,
    onClick: () -> Unit
) {
    val (statusLabel, statusVariant) = when (appointment.status) {
        "pending" -> stringResource(R.string.status_pending) to StatusVariant.Warning
        "confirmed" -> stringResource(R.string.status_confirmed) to StatusVariant.Info
        "arrived" -> stringResource(R.string.status_arrived) to StatusVariant.Info
        "completed" -> stringResource(R.string.status_completed) to StatusVariant.Success
        "cancelled" -> stringResource(R.string.status_cancelled) to StatusVariant.Danger
        else -> appointment.status.replaceFirstChar { it.uppercase() } to StatusVariant.Pending
    }

    SectionCard(
        modifier = Modifier
            .fillMaxWidth()
            .clickable(onClick = onClick)
    ) {
        Row(
            modifier = Modifier.fillMaxWidth(),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Box(
                modifier = Modifier
                    .size(40.dp)
                    .clip(CircleShape)
                    .background(PrimaryTint),
                contentAlignment = Alignment.Center
            ) {
                Icon(
                    imageVector = Icons.Outlined.CalendarMonth,
                    contentDescription = null,
                    tint = Primary,
                    modifier = Modifier.size(20.dp)
                )
            }

            Spacer(modifier = Modifier.width(12.dp))

            Column(modifier = Modifier.weight(1f)) {
                Text(
                    text = formatAppointmentDateTime(appointment.scheduledAt),
                    style = MaterialTheme.typography.titleSmall,
                    color = MaterialTheme.colorScheme.onSurface,
                    fontWeight = FontWeight.Bold
                )
                Spacer(modifier = Modifier.height(2.dp))
                Text(
                    text = appointment.type.replaceFirstChar { it.uppercase() },
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
                if (!appointment.rchStaff.isNullOrBlank()) {
                    Spacer(modifier = Modifier.height(2.dp))
                    Text(
                        text = stringResource(R.string.staff_label, appointment.rchStaff),
                        style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }

            Spacer(modifier = Modifier.width(8.dp))
            StatusChip(label = statusLabel, variant = statusVariant)
            Spacer(modifier = Modifier.width(8.dp))
            Icon(
                imageVector = Icons.Filled.ChevronRight,
                contentDescription = null,
                tint = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }
    }
}

private fun formatAppointmentDateTime(value: String): String {
    val dateTime = runCatching { LocalDateTime.parse(value.trim().replace(' ', 'T')) }.getOrNull()
        ?: return value
    val date = DateTimeFormatter.ofPattern("MMM d, yyyy").format(dateTime)
    val time = DateTimeFormatter.ofPattern("h:mm a").format(dateTime)
    return "$date · $time"
}
