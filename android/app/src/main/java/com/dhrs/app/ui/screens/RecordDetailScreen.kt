package com.dhrs.app.ui.screens

import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.CalendarMonth
import androidx.compose.material.icons.outlined.Description
import androidx.compose.material.icons.outlined.FavoriteBorder
import androidx.compose.material.icons.outlined.Lock
import androidx.compose.material.icons.outlined.Person
import androidx.compose.material.icons.outlined.Shield
import androidx.compose.material.icons.outlined.ShoppingBag
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.remember
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.dhrs.app.R
import com.dhrs.app.data.remote.dto.MaternalRecordResponse
import com.dhrs.app.ui.navigation.AppDrawerHost
import com.dhrs.app.ui.theme.CurvedHeader
import com.dhrs.app.ui.theme.Danger
import com.dhrs.app.ui.theme.DangerBg
import com.dhrs.app.ui.theme.Info
import com.dhrs.app.ui.theme.InfoBg
import com.dhrs.app.ui.theme.Primary
import com.dhrs.app.ui.theme.Secondary
import com.dhrs.app.ui.theme.SectionCard
import com.dhrs.app.ui.theme.StatusChip
import com.dhrs.app.ui.theme.StatusVariant
import com.dhrs.app.ui.theme.White
import com.dhrs.app.ui.viewmodel.HealthRecordsViewModel
import java.time.LocalDate
import java.time.format.DateTimeFormatter

@Composable
fun RecordDetailScreen(
    recordId: Int,
    onBack: () -> Unit,
    onLoggedOut: () -> Unit,
    viewModel: HealthRecordsViewModel = viewModel(),
    currentLanguage: String = "en",
    onToggleLanguage: () -> Unit = {}
) {
    val state by viewModel.uiState.collectAsState()

    if (state.isLoggedOut) {
        onLoggedOut()
        return
    }

    val record = remember(state.records, recordId) {
        state.records.find { it.id == recordId }
    }

    AppDrawerHost(
        currentLanguage = currentLanguage,
        onToggleLanguage = onToggleLanguage
    ) { openDrawer ->
        Column(modifier = Modifier.fillMaxSize()) {
            CurvedHeader(
                onBack = { onBack() },
                onMenuClick = openDrawer,
                currentLanguage = currentLanguage,
                onToggleLanguage = onToggleLanguage
            ) {
                Column {
                    Text(
                        text = stringResource(R.string.record_details),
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
                when {
                    state.isLoading -> {
                        Box(
                            modifier = Modifier.fillMaxWidth(),
                            contentAlignment = Alignment.Center
                        ) {
                            CircularProgressIndicator()
                        }
                    }
                    record == null -> {
                        SectionCard(containerColor = DangerBg) {
                            Text(
                                text = stringResource(R.string.no_data),
                                style = MaterialTheme.typography.bodyMedium,
                                color = Danger
                            )
                        }
                    }
                    else -> {
                        RecordDetailCard(record = record)
                        Spacer(modifier = Modifier.height(12.dp))
                        RecordReadOnlyNote()
                    }
                }
            }
        }
    }
}

@Composable
private fun RecordDetailCard(record: MaternalRecordResponse) {
    SectionCard {
        Column {
            Row(
                modifier = Modifier.fillMaxWidth(),
                verticalAlignment = Alignment.CenterVertically
            ) {
                StatusChip(
                    label = record.visitType.replaceFirstChar { it.uppercase() },
                    variant = StatusVariant.Success
                )
                Spacer(modifier = Modifier.width(8.dp))
                Text(
                    text = formatDate(record.visitDate),
                    style = MaterialTheme.typography.labelLarge,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
            Spacer(modifier = Modifier.height(16.dp))

            DetailRow(
                icon = Icons.Outlined.CalendarMonth,
                tint = Primary,
                label = stringResource(R.string.date),
                value = formatDate(record.visitDate)
            )
            DetailRow(
                icon = Icons.Outlined.Person,
                tint = Secondary,
                label = stringResource(R.string.visit_type),
                value = record.visitType.replaceFirstChar { it.uppercase() }
            )
            record.gestationWeeks?.let {
                DetailRow(
                    icon = Icons.Outlined.ShoppingBag,
                    tint = Info,
                    label = stringResource(R.string.gestation),
                    value = "$it ${stringResource(R.string.weeks)}"
                )
            }
            record.weightKg?.let {
                DetailRow(
                    icon = Icons.Outlined.ShoppingBag,
                    tint = Info,
                    label = stringResource(R.string.weight),
                    value = "$it ${stringResource(R.string.kg)}"
                )
            }
            record.bloodPressure?.takeIf { it.isNotBlank() }?.let {
                DetailRow(
                    icon = Icons.Outlined.FavoriteBorder,
                    tint = Danger,
                    label = stringResource(R.string.bp),
                    value = it
                )
            }
            record.hemoglobin?.takeIf { it.isNotBlank() }?.let {
                DetailRow(
                    icon = Icons.Outlined.Description,
                    tint = Info,
                    label = stringResource(R.string.hemoglobin),
                    value = it
                )
            }
            record.diagnosis?.takeIf { it.isNotBlank() }?.let {
                DetailRow(
                    icon = Icons.Outlined.Shield,
                    tint = Info,
                    label = stringResource(R.string.diagnosis),
                    value = it
                )
            }
            record.treatment?.takeIf { it.isNotBlank() }?.let {
                DetailRow(
                    icon = Icons.Outlined.Description,
                    tint = Secondary,
                    label = stringResource(R.string.treatment),
                    value = it
                )
            }

            if (!record.notes.isNullOrBlank()) {
                Spacer(modifier = Modifier.height(4.dp))
                HorizontalDivider(thickness = 1.dp, color = MaterialTheme.colorScheme.outlineVariant)
                Spacer(modifier = Modifier.height(12.dp))
                Text(
                    text = stringResource(R.string.notes).uppercase(),
                    style = MaterialTheme.typography.labelMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant,
                    fontWeight = FontWeight.SemiBold
                )
                Spacer(modifier = Modifier.height(4.dp))
                Text(
                    text = record.notes.orEmpty(),
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurface
                )
            }
        }
    }
}

@Composable
private fun RecordReadOnlyNote() {
    SectionCard(containerColor = InfoBg) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            Icon(
                imageVector = Icons.Outlined.Lock,
                contentDescription = null,
                tint = Info,
                modifier = Modifier.padding(end = 10.dp)
            )
            Text(
                text = stringResource(R.string.record_read_only_note),
                style = MaterialTheme.typography.bodySmall,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }
    }
}

@Composable
private fun DetailRow(
    icon: ImageVector,
    tint: Color,
    label: String,
    value: String
) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .padding(vertical = 6.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Icon(
            imageVector = icon,
            contentDescription = null,
            tint = tint,
            modifier = Modifier.padding(end = 10.dp)
        )
        Text(
            text = label,
            style = MaterialTheme.typography.labelSmall,
            color = MaterialTheme.colorScheme.onSurfaceVariant,
            modifier = Modifier.fillMaxWidth(0.4f)
        )
        Text(
            text = value,
            style = MaterialTheme.typography.titleSmall,
            color = MaterialTheme.colorScheme.onSurface,
            fontWeight = FontWeight.SemiBold
        )
    }
}

private fun formatDate(value: String): String =
    runCatching { LocalDate.parse(value) }.getOrNull()?.let { date ->
        DateTimeFormatter.ofPattern("MMM d, yyyy").format(date)
    } ?: value