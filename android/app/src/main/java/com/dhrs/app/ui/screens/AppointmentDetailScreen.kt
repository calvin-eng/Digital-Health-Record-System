package com.dhrs.app.ui.screens

import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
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
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.CalendarMonth
import androidx.compose.material.icons.outlined.Person
import androidx.compose.material3.Button
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.DatePicker
import androidx.compose.material3.DatePickerDialog
import androidx.compose.material3.DropdownMenuItem
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.ExposedDropdownMenuBox
import androidx.compose.material3.ExposedDropdownMenuDefaults
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalBottomSheet
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.rememberDatePickerState
import androidx.compose.material3.rememberModalBottomSheetState
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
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
import com.dhrs.app.ui.theme.Info
import com.dhrs.app.ui.theme.InfoBg
import com.dhrs.app.ui.theme.PrimaryButton
import com.dhrs.app.ui.theme.SectionCard
import com.dhrs.app.ui.theme.StatusChip
import com.dhrs.app.ui.theme.StatusVariant
import com.dhrs.app.ui.theme.White
import com.dhrs.app.ui.viewmodel.AppointmentsViewModel
import kotlinx.coroutines.delay
import java.time.Instant
import java.time.LocalDateTime
import java.time.ZoneOffset
import java.time.format.DateTimeFormatter

@Composable
fun AppointmentDetailScreen(
    appointmentId: Int,
    onBack: () -> Unit,
    onLoggedOut: () -> Unit,
    viewModel: AppointmentsViewModel = viewModel(),
    currentLanguage: String = "en",
    onToggleLanguage: () -> Unit = {}
) {
    val state by viewModel.uiState.collectAsState()
    var showRequestChange by remember { mutableStateOf(false) }

    if (state.isLoggedOut) {
        onLoggedOut()
        return
    }

    val appointment = state.appointments.find { it.id == appointmentId }
    val changeRequest = appointment?.latestChangeRequest
    val canRequest = appointment != null &&
        (appointment.status == "pending" || appointment.status == "confirmed") &&
        changeRequest?.status != "pending"

    AppDrawerHost(
        currentLanguage = currentLanguage,
        onToggleLanguage = onToggleLanguage
    ) { openDrawer ->
        Column(modifier = Modifier.fillMaxSize()) {
            CurvedHeader(
                onBack = { onBack() },
                onMenuClick = null,
                currentLanguage = currentLanguage,
                onToggleLanguage = onToggleLanguage
            ) {
            Column {
                Text(
                    text = stringResource(R.string.appointment_details),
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

        Column(
            modifier = Modifier
                .fillMaxSize()
                .verticalScroll(rememberScrollState())
                .padding(16.dp)
        ) {
            state.submitMessageRes?.let { res ->
                SectionCard(containerColor = InfoBg) {
                    Text(
                        text = stringResource(res),
                        style = MaterialTheme.typography.bodyMedium,
                        color = Info
                    )
                }
                Spacer(modifier = Modifier.height(8.dp))
            }
            state.submitErrorRes?.let { res ->
                SectionCard(containerColor = DangerBg) {
                    Text(
                        text = stringResource(res),
                        style = MaterialTheme.typography.bodyMedium,
                        color = Danger
                    )
                }
                Spacer(modifier = Modifier.height(8.dp))
            }
            LaunchedEffect(state.submitMessageRes, state.submitErrorRes) {
                if (state.submitMessageRes != null || state.submitErrorRes != null) {
                    delay(3500)
                    viewModel.clearSubmitMessage()
                }
            }

            when {
                state.isLoading -> {
                    Box(
                        modifier = Modifier.fillMaxWidth(),
                        contentAlignment = Alignment.Center
                    ) {
                        CircularProgressIndicator()
                    }
                }
                appointment == null -> {
                    SectionCard(containerColor = DangerBg) {
                        Text(
                            text = stringResource(R.string.no_data),
                            style = MaterialTheme.typography.bodyMedium,
                            color = Danger
                        )
                    }
                }
                else -> {
                    AppointmentSummaryCard(appointment = appointment)

                    Spacer(modifier = Modifier.height(12.dp))

                    ChangeRequestCard(
                        appointment = appointment,
                        enabled = canRequest,
                        onRequestChange = { showRequestChange = true }
                    )
                }
            }
        }
        }
    }

    if (showRequestChange && appointment != null) {
        RequestChangeSheet(
            appointment = appointment,
            isSubmitting = state.isSubmitting,
            onDismiss = { showRequestChange = false },
            onSubmit = { reason, customReason, requestedDate ->
                showRequestChange = false
                viewModel.requestChange(appointment.id, reason, customReason, requestedDate)
            }
        )
    }
}

@Composable
private fun AppointmentSummaryCard(appointment: AppointmentResponse) {
    val (statusLabel, statusVariant) = when (appointment.status) {
        "pending" -> stringResource(R.string.status_pending) to StatusVariant.Warning
        "confirmed" -> stringResource(R.string.status_confirmed) to StatusVariant.Info
        "completed" -> stringResource(R.string.status_completed) to StatusVariant.Success
        "cancelled" -> stringResource(R.string.status_cancelled) to StatusVariant.Danger
        else -> appointment.status.replaceFirstChar { it.uppercase() } to StatusVariant.Pending
    }

    SectionCard {
        Column {
            Text(
                text = formatAppointmentDateTime(appointment.scheduledAt),
                style = MaterialTheme.typography.titleSmall,
                color = MaterialTheme.colorScheme.onSurface,
                fontWeight = FontWeight.Bold
            )
            Spacer(modifier = Modifier.height(4.dp))
            Text(
                text = appointment.type.replaceFirstChar { it.uppercase() },
                style = MaterialTheme.typography.titleMedium,
                color = MaterialTheme.colorScheme.onSurface,
                fontWeight = FontWeight.SemiBold
            )
            Spacer(modifier = Modifier.height(8.dp))
            StatusChip(label = statusLabel, variant = statusVariant)
            if (!appointment.rchStaff.isNullOrBlank()) {
                Spacer(modifier = Modifier.height(10.dp))
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Icon(
                        imageVector = Icons.Outlined.Person,
                        contentDescription = null,
                        tint = MaterialTheme.colorScheme.onSurfaceVariant,
                        modifier = Modifier.size(16.dp)
                    )
                    Spacer(modifier = Modifier.width(6.dp))
                    Text(
                        text = stringResource(R.string.staff_label, appointment.rchStaff),
                        style = MaterialTheme.typography.bodyMedium,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }
            if (!appointment.notes.isNullOrBlank()) {
                Spacer(modifier = Modifier.height(10.dp))
                HorizontalDivider(thickness = 1.dp, color = MaterialTheme.colorScheme.outlineVariant)
                Spacer(modifier = Modifier.height(10.dp))
                Text(
                    text = stringResource(R.string.notes).uppercase(),
                    style = MaterialTheme.typography.labelMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    fontWeight = FontWeight.SemiBold
                )
                Spacer(modifier = Modifier.height(4.dp))
                Text(
                    text = appointment.notes,
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurface
                )
            }
        }
    }
}

@Composable
private fun ChangeRequestCard(
    appointment: AppointmentResponse,
    enabled: Boolean,
    onRequestChange: () -> Unit
) {
    SectionCard {
        Column {
            Text(
                text = stringResource(R.string.request_change).uppercase(),
                style = MaterialTheme.typography.labelMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant,
                fontWeight = FontWeight.SemiBold
            )

            val changeRequest = appointment.latestChangeRequest
            if (changeRequest != null) {
                Spacer(modifier = Modifier.height(8.dp))
                val chip = when (changeRequest.status) {
                    "pending" -> stringResource(R.string.change_requested) to StatusVariant.Pending
                    "approved" -> stringResource(R.string.approved_updated) to StatusVariant.Success
                    "rejected" -> stringResource(R.string.request_declined) to StatusVariant.Danger
                    else -> null
                }
                if (chip != null) {
                    StatusChip(label = chip.first, variant = chip.second)
                }
                val reason = reasonLabel(changeRequest.reason)
                if (reason.isNotBlank()) {
                    Spacer(modifier = Modifier.height(8.dp))
                    Text(
                        text = reason,
                        style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
                if (!changeRequest.customReason.isNullOrBlank()) {
                    Spacer(modifier = Modifier.height(4.dp))
                    Text(
                        text = changeRequest.customReason,
                        style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }

            if (enabled) {
                Spacer(modifier = Modifier.height(12.dp))
                PrimaryButton(
                    onClick = onRequestChange,
                    text = stringResource(R.string.request_change)
                )
            }
        }
    }
}

@Composable
private fun reasonLabel(code: String?): String = when (code) {
    "cancel" -> stringResource(R.string.reason_cancel)
    "reschedule_conflict" -> stringResource(R.string.reason_reschedule_conflict)
    "reschedule_distance" -> stringResource(R.string.reason_reschedule_distance)
    "other" -> stringResource(R.string.reason_other)
    else -> code?.replace('_', ' ')?.replaceFirstChar { it.uppercase() } ?: ""
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun RequestChangeSheet(
    appointment: AppointmentResponse,
    isSubmitting: Boolean,
    onDismiss: () -> Unit,
    onSubmit: (reason: String, customReason: String?, requestedDate: String?) -> Unit
) {
    val sheetState = rememberModalBottomSheetState(skipPartiallyExpanded = true)

    val reasonOptions = listOf(
        "cancel" to stringResource(R.string.reason_cancel),
        "reschedule_conflict" to stringResource(R.string.reason_reschedule_conflict),
        "reschedule_distance" to stringResource(R.string.reason_reschedule_distance),
        "other" to stringResource(R.string.reason_other)
    )

    var reason by remember { mutableStateOf("cancel") }
    var reasonExpanded by remember { mutableStateOf(false) }
    var customReason by remember { mutableStateOf("") }
    var requestedDate by remember { mutableStateOf("") }
    var showDatePicker by remember { mutableStateOf(false) }

    val isReschedule = reason == "reschedule_conflict" || reason == "reschedule_distance"
    val valid = when {
        reason == "other" -> customReason.isNotBlank()
        isReschedule -> requestedDate.isNotBlank()
        else -> true
    }

    ModalBottomSheet(
        onDismissRequest = onDismiss,
        sheetState = sheetState
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 16.dp)
                .padding(bottom = 32.dp)
        ) {
            Text(
                text = stringResource(R.string.request_change),
                style = MaterialTheme.typography.titleMedium
            )
            Spacer(modifier = Modifier.height(4.dp))
            Text(
                text = appointment.scheduledAt,
                style = MaterialTheme.typography.bodySmall,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )

            Spacer(modifier = Modifier.height(16.dp))

            ExposedDropdownMenuBox(
                expanded = reasonExpanded,
                onExpandedChange = { reasonExpanded = !reasonExpanded }
            ) {
                OutlinedTextField(
                    value = reasonOptions.first { it.first == reason }.second,
                    onValueChange = {},
                    readOnly = true,
                    label = { Text(stringResource(R.string.reason)) },
                    trailingIcon = { ExposedDropdownMenuDefaults.TrailingIcon(expanded = reasonExpanded) },
                    modifier = Modifier.fillMaxWidth().menuAnchor()
                )
                ExposedDropdownMenu(
                    expanded = reasonExpanded,
                    onDismissRequest = { reasonExpanded = false }
                ) {
                    reasonOptions.forEach { (value, label) ->
                        DropdownMenuItem(
                            text = { Text(label) },
                            onClick = {
                                reason = value
                                reasonExpanded = false
                            }
                        )
                    }
                }
            }

            if (reason == "other") {
                Spacer(modifier = Modifier.height(12.dp))
                OutlinedTextField(
                    value = customReason,
                    onValueChange = { customReason = it },
                    label = { Text(stringResource(R.string.custom_reason)) },
                    modifier = Modifier.fillMaxWidth(),
                    maxLines = 3
                )
            }

            if (isReschedule) {
                Spacer(modifier = Modifier.height(12.dp))
                Box(
                    modifier = Modifier
                        .fillMaxWidth()
                        .clickable { showDatePicker = true }
                ) {
                    OutlinedTextField(
                        value = requestedDate,
                        onValueChange = {},
                        readOnly = true,
                        label = { Text(stringResource(R.string.requested_date)) },
                        placeholder = { Text(stringResource(R.string.requested_date_hint)) },
                        trailingIcon = {
                            Icon(
                                Icons.Default.CalendarMonth,
                                contentDescription = stringResource(R.string.requested_date)
                            )
                        },
                        modifier = Modifier.fillMaxWidth()
                    )
                }
            }

            Spacer(modifier = Modifier.height(20.dp))

            Button(
                onClick = {
                    onSubmit(
                        reason,
                        customReason.ifBlank { null },
                        requestedDate.ifBlank { null }
                    )
                },
                modifier = Modifier.fillMaxWidth(),
                enabled = valid && !isSubmitting
            ) {
                if (isSubmitting) {
                    CircularProgressIndicator(
                        strokeWidth = 2.dp,
                        color = MaterialTheme.colorScheme.onPrimary,
                        modifier = Modifier.size(18.dp)
                    )
                } else {
                    Text(stringResource(R.string.submit_request))
                }
            }
        }
    }

    if (showDatePicker) {
        val datePickerState = rememberDatePickerState()
        DatePickerDialog(
            onDismissRequest = { showDatePicker = false },
            confirmButton = {
                TextButton(onClick = {
                    datePickerState.selectedDateMillis?.let { millis ->
                        requestedDate = Instant.ofEpochMilli(millis)
                            .atZone(ZoneOffset.UTC)
                            .toLocalDate()
                            .toString()
                    }
                    showDatePicker = false
                }) { Text(stringResource(R.string.ok)) }
            },
            dismissButton = {
                TextButton(onClick = { showDatePicker = false }) {
                    Text(stringResource(R.string.cancel))
                }
            }
        ) {
            DatePicker(state = datePickerState)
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