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
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.ChevronRight
import androidx.compose.material.icons.outlined.FavoriteBorder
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
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.dhrs.app.R
import com.dhrs.app.data.remote.dto.ChildResponse
import com.dhrs.app.ui.common.localizedGender
import com.dhrs.app.ui.navigation.AppDrawerHost
import com.dhrs.app.ui.theme.CurvedHeader
import com.dhrs.app.ui.theme.Danger
import com.dhrs.app.ui.theme.DangerBg
import com.dhrs.app.ui.theme.Info
import com.dhrs.app.ui.theme.InfoBg
import com.dhrs.app.ui.theme.Primary
import com.dhrs.app.ui.theme.SectionCard
import com.dhrs.app.ui.theme.StatusChip
import com.dhrs.app.ui.theme.StatusVariant
import com.dhrs.app.ui.theme.White
import com.dhrs.app.ui.viewmodel.MyChildrenViewModel
import java.time.LocalDate
import java.time.format.DateTimeFormatter

@Composable
fun MyChildrenScreen(
    onLoggedOut: () -> Unit,
    onChildClick: (Int) -> Unit = {},
    onBack: (() -> Unit)? = null,
    viewModel: MyChildrenViewModel = viewModel(),
    currentLanguage: String = "en",
    onToggleLanguage: () -> Unit = {}
) {
    val state by viewModel.uiState.collectAsState()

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
                    text = stringResource(R.string.my_children),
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
            ChildrenBanner()

            Spacer(modifier = Modifier.height(12.dp))

            Box(modifier = Modifier.weight(1f).fillMaxWidth()) {
                when {
                    state.isLoading -> {
                        CircularProgressIndicator(modifier = Modifier.align(Alignment.Center))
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
                    state.children.isEmpty() -> {
                        Text(
                            text = stringResource(R.string.no_children_registered),
                            style = MaterialTheme.typography.bodyMedium,
                            color = MaterialTheme.colorScheme.onSurfaceVariant,
                            modifier = Modifier.align(Alignment.Center)
                        )
                    }
                    else -> {
                        LazyColumn(
                            modifier = Modifier.fillMaxSize(),
                            verticalArrangement = Arrangement.spacedBy(12.dp)
                        ) {
                            items(state.children, key = { it.id }) { child ->
                                ChildCard(child = child, onClick = { onChildClick(child.id) })
                            }
                        }
                    }
                }
            }
        }
        }
    }
}

@Composable
private fun ChildrenBanner() {
    SectionCard(containerColor = InfoBg) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            Box(
                modifier = Modifier
                    .size(40.dp)
                    .clip(CircleShape)
                    .background(Info.copy(alpha = 0.12f)),
                contentAlignment = Alignment.Center
            ) {
                Icon(
                    imageVector = Icons.Outlined.FavoriteBorder,
                    contentDescription = null,
                    tint = Info,
                    modifier = Modifier.size(22.dp)
                )
            }

            Spacer(modifier = Modifier.width(12.dp))

            Column {
                Text(
                    text = stringResource(R.string.children_blessing_title),
                    style = MaterialTheme.typography.titleSmall,
                    color = MaterialTheme.colorScheme.onSurface,
                    fontWeight = FontWeight.Bold
                )
                Spacer(modifier = Modifier.height(2.dp))
                Text(
                    text = stringResource(R.string.children_blessing_subtitle),
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        }
    }
}

@Composable
private fun ChildCard(child: ChildResponse, onClick: () -> Unit) {
    val initials = child.name.split(" ").filter { it.isNotEmpty() }
        .take(2).joinToString("") { it.first().uppercase() }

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
                    .size(44.dp)
                    .clip(CircleShape)
                    .background(Primary),
                contentAlignment = Alignment.Center
            ) {
                Text(
                    text = initials.ifEmpty { "?" },
                    color = White,
                    fontWeight = FontWeight.Bold,
                    style = MaterialTheme.typography.titleMedium
                )
            }

            Spacer(modifier = Modifier.width(12.dp))

            Column(modifier = Modifier.weight(1f)) {
                Text(
                    text = child.name,
                    style = MaterialTheme.typography.titleSmall,
                    color = MaterialTheme.colorScheme.onSurface,
                    fontWeight = FontWeight.Bold
                )
                Spacer(modifier = Modifier.height(2.dp))
                Text(
                    text = stringResource(R.string.born, formatDate(child.dob)),
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
                Spacer(modifier = Modifier.height(4.dp))
                Row(verticalAlignment = Alignment.CenterVertically) {
                    StatusChip(
                        label = stringResource(R.string.age_months, child.ageMonths),
                        variant = StatusVariant.Info
                    )
                    Spacer(modifier = Modifier.width(8.dp))
                    Text(
                        text = "${stringResource(R.string.gender)}: ${localizedGender(child.gender)}",
                        style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }

            Icon(
                imageVector = Icons.Filled.ChevronRight,
                contentDescription = null,
                tint = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }
    }
}

private fun formatDate(value: String): String =
    runCatching { LocalDate.parse(value) }.getOrNull()?.let { date ->
        DateTimeFormatter.ofPattern("MMM d, yyyy").format(date)
    } ?: value