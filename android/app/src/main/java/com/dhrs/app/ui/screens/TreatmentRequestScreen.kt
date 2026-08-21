package com.dhrs.app.ui.screens

import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.CalendarMonth
import androidx.compose.material3.Button
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.DatePicker
import androidx.compose.material3.DatePickerDialog
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.rememberDatePickerState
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
import com.dhrs.app.ui.navigation.AppDrawerHost
import com.dhrs.app.ui.theme.CurvedHeader
import com.dhrs.app.ui.theme.Danger
import com.dhrs.app.ui.theme.DangerBg
import com.dhrs.app.ui.theme.Info
import com.dhrs.app.ui.theme.InfoBg
import com.dhrs.app.ui.theme.PrimaryButton
import com.dhrs.app.ui.theme.SectionCard
import com.dhrs.app.ui.theme.White
import com.dhrs.app.ui.viewmodel.TreatmentRequestViewModel
import java.time.Instant
import java.time.ZoneOffset

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun TreatmentRequestScreen(
    onBack: () -> Unit,
    onLoggedOut: () -> Unit,
    viewModel: TreatmentRequestViewModel = viewModel(),
    currentLanguage: String = "en",
    onToggleLanguage: () -> Unit = {}
) {
    val state by viewModel.uiState.collectAsState()
    var reason by remember { mutableStateOf("") }
    var notes by remember { mutableStateOf("") }
    var preferredDate by remember { mutableStateOf("") }
    var showDatePicker by remember { mutableStateOf(false) }

    if (state.isLoggedOut) {
        onLoggedOut()
        return
    }

    LaunchedEffect(state.messageRes, state.errorRes) {
        if (state.messageRes != null || state.errorRes != null) {
            if (state.messageRes != null) {
                reason = ""
                notes = ""
                preferredDate = ""
            }
            kotlinx.coroutines.delay(3500)
            viewModel.clearMessage()
        }
    }

    AppDrawerHost(currentLanguage = currentLanguage, onToggleLanguage = onToggleLanguage) {
        Column(modifier = Modifier.fillMaxSize()) {
            CurvedHeader(
                onBack = onBack,
                onMenuClick = null,
                currentLanguage = currentLanguage,
                onToggleLanguage = onToggleLanguage
            ) {
                Column {
                    Text(
                        text = stringResource(R.string.treatment_request),
                        style = androidx.compose.material3.MaterialTheme.typography.titleLarge,
                        color = White,
                        fontWeight = FontWeight.SemiBold
                    )
                    Text(
                        text = stringResource(R.string.dhrs_ministry),
                        style = androidx.compose.material3.MaterialTheme.typography.labelMedium,
                        color = White.copy(alpha = 0.8f)
                    )
                }
            }

            Column(modifier = Modifier.padding(16.dp)) {
                state.messageRes?.let { message ->
                    SectionCard(containerColor = InfoBg) {
                        Text(stringResource(message), color = Info)
                    }
                    Spacer(modifier = Modifier.height(8.dp))
                }
                state.errorRes?.let { error ->
                    SectionCard(containerColor = DangerBg) {
                        Text(stringResource(error), color = Danger)
                    }
                    Spacer(modifier = Modifier.height(8.dp))
                }

                Text(
                    text = stringResource(R.string.treatment_request_intro),
                    style = androidx.compose.material3.MaterialTheme.typography.bodyMedium,
                    color = androidx.compose.material3.MaterialTheme.colorScheme.onSurfaceVariant
                )
                Spacer(modifier = Modifier.height(16.dp))
                OutlinedTextField(
                    value = reason,
                    onValueChange = { reason = it },
                    label = { Text(stringResource(R.string.treatment_reason)) },
                    placeholder = { Text(stringResource(R.string.treatment_reason_hint)) },
                    modifier = Modifier.fillMaxWidth(),
                    minLines = 3
                )
                Spacer(modifier = Modifier.height(12.dp))
                OutlinedTextField(
                    value = notes,
                    onValueChange = { notes = it },
                    label = { Text(stringResource(R.string.notes_optional)) },
                    modifier = Modifier.fillMaxWidth(),
                    minLines = 2
                )
                Spacer(modifier = Modifier.height(12.dp))
                Box(
                    modifier = Modifier
                        .fillMaxWidth()
                        .clickable { showDatePicker = true }
                ) {
                    OutlinedTextField(
                        value = preferredDate,
                        onValueChange = {},
                        readOnly = true,
                        label = { Text(stringResource(R.string.preferred_date)) },
                        placeholder = { Text(stringResource(R.string.preferred_date_hint)) },
                        trailingIcon = {
                            Icon(
                                Icons.Default.CalendarMonth,
                                contentDescription = stringResource(R.string.preferred_date)
                            )
                        },
                        modifier = Modifier.fillMaxWidth()
                    )
                }
                Spacer(modifier = Modifier.height(20.dp))
                PrimaryButton(
                    onClick = { viewModel.submit(reason.trim(), notes.trim().ifBlank { null }, preferredDate) },
                    text = stringResource(R.string.submit_treatment_request),
                    enabled = reason.isNotBlank() && preferredDate.isNotBlank() && !state.isSubmitting
                )
                if (state.isSubmitting) {
                    Spacer(modifier = Modifier.height(12.dp))
                    CircularProgressIndicator(modifier = Modifier.align(Alignment.CenterHorizontally))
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
                        preferredDate = Instant.ofEpochMilli(millis)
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
