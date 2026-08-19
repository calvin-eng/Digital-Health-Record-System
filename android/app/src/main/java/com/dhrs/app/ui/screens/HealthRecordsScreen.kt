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
import androidx.compose.foundation.text.BasicTextField
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowForward
import androidx.compose.material.icons.outlined.Event
import androidx.compose.material.icons.outlined.FavoriteBorder
import androidx.compose.material.icons.outlined.FilterList
import androidx.compose.material.icons.outlined.Schedule
import androidx.compose.material.icons.outlined.Search
import androidx.compose.material.icons.outlined.Shield
import androidx.compose.material.icons.outlined.ShoppingBag
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.DropdownMenu
import androidx.compose.material3.DropdownMenuItem
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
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
import androidx.compose.ui.graphics.SolidColor
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.dhrs.app.R
import com.dhrs.app.data.remote.dto.MaternalProgressResponse
import com.dhrs.app.data.remote.dto.MaternalRecordResponse
import com.dhrs.app.ui.navigation.AppDrawerHost
import com.dhrs.app.ui.theme.CurvedHeader
import com.dhrs.app.ui.theme.Danger
import com.dhrs.app.ui.theme.DangerBg
import com.dhrs.app.ui.theme.Info
import com.dhrs.app.ui.theme.Primary
import com.dhrs.app.ui.theme.PrimaryTint
import com.dhrs.app.ui.theme.Secondary
import com.dhrs.app.ui.theme.SectionCard
import com.dhrs.app.ui.theme.StatusChip
import com.dhrs.app.ui.theme.StatusVariant
import com.dhrs.app.ui.theme.Success
import com.dhrs.app.ui.theme.Warning
import com.dhrs.app.ui.theme.White
import com.dhrs.app.ui.viewmodel.HealthRecordsViewModel
import java.time.LocalDate
import java.time.format.DateTimeFormatter

@Composable
fun HealthRecordsScreen(
    onLoggedOut: () -> Unit,
    onRecordClick: (Int) -> Unit,
    onBack: (() -> Unit)? = null,
    viewModel: HealthRecordsViewModel = viewModel(),
    currentLanguage: String = "en",
    onToggleLanguage: () -> Unit = {}
) {
    val state by viewModel.uiState.collectAsState()
    var searchQuery by remember { mutableStateOf("") }
    var selectedType by remember { mutableStateOf<String?>(null) }
    var filterExpanded by remember { mutableStateOf(false) }

    if (state.isLoggedOut) {
        onLoggedOut()
        return
    }

    val visitTypes = remember(state.records) {
        state.records.map { it.visitType }.filter { it.isNotBlank() }.distinct().sorted()
    }

    val filteredRecords = remember(state.records, searchQuery, selectedType) {
        val query = searchQuery.trim()
        state.records.filter { record ->
            val typeOk = selectedType == null || record.visitType == selectedType
            val queryOk = query.isEmpty() ||
                record.visitType.contains(query, ignoreCase = true) ||
                record.diagnosis?.contains(query, ignoreCase = true) == true ||
                record.notes?.contains(query, ignoreCase = true) == true
            typeOk && queryOk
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
                    text = stringResource(R.string.health_records),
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

        Column(modifier = Modifier.fillMaxSize().padding(16.dp)) {
            SearchBar(
                query = searchQuery,
                onQueryChange = { searchQuery = it },
                selectedType = selectedType,
                visitTypes = visitTypes,
                onFilterSelected = { selectedType = it },
                expanded = filterExpanded,
                onExpandedChange = { filterExpanded = it }
            )

            Spacer(modifier = Modifier.height(12.dp))

            MaternalProgressCard(progress = state.progress)

            Spacer(modifier = Modifier.height(12.dp))

            when {
                state.isLoading -> {
                    CircularProgressIndicator(modifier = Modifier.align(Alignment.CenterHorizontally))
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
                state.records.isEmpty() -> {
                    Text(
                        text = stringResource(R.string.no_maternal_records),
                        style = MaterialTheme.typography.bodyLarge,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
                filteredRecords.isEmpty() -> {
                    Text(
                        text = stringResource(R.string.no_records_match),
                        style = MaterialTheme.typography.bodyLarge,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
                else -> {
                    LazyColumn(verticalArrangement = Arrangement.spacedBy(12.dp)) {
                        items(filteredRecords, key = { it.id }) { record ->
                            RecordCard(record = record, onViewDetails = { onRecordClick(record.id) })
                        }
                    }
                }
            }
        }
        }
    }
}

@Composable
private fun SearchBar(
    query: String,
    onQueryChange: (String) -> Unit,
    selectedType: String?,
    visitTypes: List<String>,
    onFilterSelected: (String?) -> Unit,
    expanded: Boolean,
    onExpandedChange: (Boolean) -> Unit
) {
    Row(
        modifier = Modifier.fillMaxWidth(),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Box(
            modifier = Modifier
                .weight(1f)
                .clip(RoundedCornerShape(12.dp))
                .background(MaterialTheme.colorScheme.surfaceVariant)
        ) {
            Row(
                modifier = Modifier.padding(horizontal = 12.dp, vertical = 4.dp),
                verticalAlignment = Alignment.CenterVertically
            ) {
                Icon(
                    imageVector = Icons.Outlined.Search,
                    contentDescription = null,
                    tint = MaterialTheme.colorScheme.onSurfaceVariant,
                    modifier = Modifier.size(20.dp)
                )
                Spacer(modifier = Modifier.width(8.dp))
                BasicTextField(
                    value = query,
                    onValueChange = onQueryChange,
                    modifier = Modifier.weight(1f),
                    singleLine = true,
                    textStyle = MaterialTheme.typography.bodyMedium.copy(color = MaterialTheme.colorScheme.onSurface),
                    cursorBrush = SolidColor(Primary),
                    decorationBox = { innerTextField ->
                        Box {
                            if (query.isEmpty()) {
                                Text(
                                    text = stringResource(R.string.search_records_hint),
                                    style = MaterialTheme.typography.bodyMedium,
                                    color = MaterialTheme.colorScheme.onSurfaceVariant
                                )
                            }
                            innerTextField()
                        }
                    }
                )
            }
        }

        Spacer(modifier = Modifier.width(8.dp))

        val filterActive = selectedType != null
        Box(
            modifier = Modifier
                .size(44.dp)
                .clip(RoundedCornerShape(12.dp))
                .background(if (filterActive) Primary else PrimaryTint)
                .clickable { onExpandedChange(true) },
            contentAlignment = Alignment.Center
        ) {
            Icon(
                imageVector = Icons.Outlined.FilterList,
                contentDescription = stringResource(R.string.filter),
                tint = if (filterActive) White else Primary,
                modifier = Modifier.size(22.dp)
            )
            DropdownMenu(
                expanded = expanded,
                onDismissRequest = { onExpandedChange(false) }
            ) {
                DropdownMenuItem(
                    text = { Text(stringResource(R.string.filter_all)) },
                    onClick = {
                        onFilterSelected(null)
                        onExpandedChange(false)
                    }
                )
                visitTypes.forEach { type ->
                    DropdownMenuItem(
                        text = { Text(type.replaceFirstChar { it.uppercase() }) },
                        onClick = {
                            onFilterSelected(type)
                            onExpandedChange(false)
                        }
                    )
                }
            }
        }
    }
}

@Composable
private fun MaternalProgressCard(progress: MaternalProgressResponse?) {
    if (progress == null) return

    val categoryName = when (progress.category) {
        "postnatal" -> stringResource(R.string.category_postnatal)
        else -> stringResource(R.string.category_antenatal)
    }

    SectionCard {
        Column {
            Row(
                modifier = Modifier.fillMaxWidth(),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.SpaceBetween
            ) {
                Text(
                    text = stringResource(R.string.maternal_visits),
                    style = MaterialTheme.typography.titleMedium,
                    color = MaterialTheme.colorScheme.onSurface,
                    fontWeight = FontWeight.SemiBold
                )
                StatusChip(
                    label = categoryName,
                    variant = if (progress.category == "postnatal") StatusVariant.Info else StatusVariant.Warning
                )
            }

            Spacer(modifier = Modifier.height(10.dp))

            Row(
                modifier = Modifier.fillMaxWidth(),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.SpaceBetween
            ) {
                Text(
                    text = stringResource(
                        R.string.visits_of_recommended,
                        progress.visitsCompleted,
                        progress.visitsRecommended,
                        categoryName
                    ),
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
                if (progress.isComplete) {
                    StatusChip(label = stringResource(R.string.complete), variant = StatusVariant.Success)
                }
            }

            Spacer(modifier = Modifier.height(8.dp))

            val fraction = if (progress.visitsRecommended > 0) {
                progress.visitsCompleted.toFloat() / progress.visitsRecommended
            } else {
                0f
            }
            Box(
                modifier = Modifier
                    .fillMaxWidth()
                    .height(6.dp)
                    .clip(RoundedCornerShape(3.dp))
                    .background(MaterialTheme.colorScheme.outlineVariant)
            ) {
                Box(
                    modifier = Modifier
                        .fillMaxWidth(fraction.coerceIn(0f, 1f))
                        .height(6.dp)
                        .clip(RoundedCornerShape(3.dp))
                        .background(if (progress.isComplete) Success else Primary)
                )
            }

            Spacer(modifier = Modifier.height(12.dp))
            HorizontalDivider(thickness = 1.dp, color = MaterialTheme.colorScheme.outlineVariant)
            Spacer(modifier = Modifier.height(12.dp))

            val nextVisit = progress.nextVisit
            if (nextVisit != null) {
                val confirmed = nextVisit.isConfirmed
                Row(
                    verticalAlignment = Alignment.CenterVertically,
                    modifier = Modifier.padding(vertical = 4.dp)
                ) {
                    Box(
                        modifier = Modifier
                            .size(40.dp)
                            .clip(CircleShape)
                            .background(if (confirmed) PrimaryTint else MaterialTheme.colorScheme.surfaceVariant),
                        contentAlignment = Alignment.Center
                    ) {
                        Icon(
                            imageVector = if (confirmed) Icons.Outlined.Event else Icons.Outlined.Schedule,
                            contentDescription = null,
                            tint = if (confirmed) Primary else Warning,
                            modifier = Modifier.size(22.dp)
                        )
                    }
                    Spacer(modifier = Modifier.width(12.dp))
                    Column {
                        Text(
                            text = stringResource(
                                if (confirmed) R.string.upcoming_appointment else R.string.estimated_next_visit
                            ),
                            style = MaterialTheme.typography.labelMedium,
                            color = if (confirmed) Primary else MaterialTheme.colorScheme.onSurfaceVariant,
                            fontWeight = if (confirmed) FontWeight.SemiBold else FontWeight.Normal
                        )
                        Text(
                            text = formatDate(nextVisit.date ?: ""),
                            style = MaterialTheme.typography.titleSmall,
                            color = MaterialTheme.colorScheme.onSurface,
                            fontWeight = FontWeight.SemiBold
                        )
                    }
                }
            } else {
                Text(
                    text = stringResource(R.string.no_next_visit_scheduled),
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        }
    }
}

private data class RecordStat(
    val label: String,
    val value: String,
    val icon: ImageVector,
    val tint: Color
)

@Composable
private fun RecordCard(
    record: MaternalRecordResponse,
    onViewDetails: () -> Unit
) {
    SectionCard {
        Column {
            Row(
                modifier = Modifier.fillMaxWidth(),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.SpaceBetween
            ) {
                StatusChip(
                    label = record.visitType.replaceFirstChar { it.uppercase() },
                    variant = StatusVariant.Success
                )
                Text(
                    text = formatDate(record.visitDate),
                    style = MaterialTheme.typography.labelLarge,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }

            if (record.gestationWeeks != null) {
                Spacer(modifier = Modifier.height(10.dp))
                Text(
                    text = "${stringResource(R.string.gestation)}: ${record.gestationWeeks} ${stringResource(R.string.weeks)}",
                    style = MaterialTheme.typography.titleSmall,
                    color = MaterialTheme.colorScheme.onSurface,
                    fontWeight = FontWeight.Bold
                )
            }

            val stats = buildList {
                record.weightKg?.let {
                    add(
                        RecordStat(
                            label = stringResource(R.string.weight),
                            value = "$it ${stringResource(R.string.kg)}",
                            icon = Icons.Outlined.ShoppingBag,
                            tint = Secondary
                        )
                    )
                }
                record.bloodPressure?.takeIf { it.isNotBlank() }?.let {
                    add(
                        RecordStat(
                            label = stringResource(R.string.bp),
                            value = it,
                            icon = Icons.Outlined.FavoriteBorder,
                            tint = Danger
                        )
                    )
                }
                record.diagnosis?.takeIf { it.isNotBlank() }?.let {
                    add(
                        RecordStat(
                            label = stringResource(R.string.diagnosis),
                            value = it,
                            icon = Icons.Outlined.Shield,
                            tint = Info
                        )
                    )
                }
            }

            if (stats.isNotEmpty()) {
                Spacer(modifier = Modifier.height(12.dp))
                Row(modifier = Modifier.fillMaxWidth()) {
                    stats.forEach { stat ->
                        StatItem(stat = stat, modifier = Modifier.weight(1f))
                    }
                }
            }

            if (!record.notes.isNullOrBlank()) {
                Spacer(modifier = Modifier.height(12.dp))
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
                    text = record.notes!!,
                    style = MaterialTheme.typography.bodyMedium,
                    color = MaterialTheme.colorScheme.onSurface
                )
            }

            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.End
            ) {
                TextButton(onClick = onViewDetails) {
                    Text(
                        text = stringResource(R.string.view_details),
                        style = MaterialTheme.typography.labelLarge,
                        color = Primary,
                        fontWeight = FontWeight.SemiBold
                    )
                    Spacer(modifier = Modifier.width(2.dp))
                    Icon(
                        imageVector = Icons.AutoMirrored.Filled.ArrowForward,
                        contentDescription = null,
                        tint = Primary,
                        modifier = Modifier.size(16.dp)
                    )
                }
            }
        }
    }
}

@Composable
private fun StatItem(stat: RecordStat, modifier: Modifier = Modifier) {
    Column(modifier = modifier) {
        Box(
            modifier = Modifier
                .size(36.dp)
                .clip(CircleShape)
                .background(stat.tint.copy(alpha = 0.12f)),
            contentAlignment = Alignment.Center
        ) {
            Icon(
                imageVector = stat.icon,
                contentDescription = null,
                tint = stat.tint,
                modifier = Modifier.size(18.dp)
            )
        }
        Spacer(modifier = Modifier.height(6.dp))
        Text(
            text = stat.label,
            style = MaterialTheme.typography.labelSmall,
            color = MaterialTheme.colorScheme.onSurfaceVariant
        )
        Spacer(modifier = Modifier.height(2.dp))
        Text(
            text = stat.value,
            style = MaterialTheme.typography.titleSmall,
            color = MaterialTheme.colorScheme.onSurface,
            fontWeight = FontWeight.SemiBold,
            maxLines = 2,
            overflow = TextOverflow.Ellipsis
        )
    }
}

private fun formatDate(value: String): String =
    runCatching { LocalDate.parse(value) }.getOrNull()?.let { date ->
        DateTimeFormatter.ofPattern("MMM d, yyyy").format(date)
    } ?: value