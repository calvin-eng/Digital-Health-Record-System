package com.dhrs.app.ui.screens

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.aspectRatio
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.AccountCircle
import androidx.compose.material.icons.filled.BarChart
import androidx.compose.material.icons.filled.CalendarMonth
import androidx.compose.material.icons.filled.ChildCare
import androidx.compose.material.icons.filled.Vaccines
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.dhrs.app.ui.theme.ClinicalCard
import com.dhrs.app.R
import com.dhrs.app.ui.theme.DHRSAppBar
import com.dhrs.app.ui.theme.MedicalBlue
import com.dhrs.app.ui.viewmodel.RchHomeViewModel

private data class RchActionCard(
    val icon: ImageVector,
    val label: String,
    val badge: String,
    val route: String
)

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun RchHomeScreen(
    onNavigateToMyChildren: () -> Unit,
    onNavigateToAppointments: () -> Unit,
    onNavigateToVaccinations: () -> Unit,
    onNavigateToStats: () -> Unit,
    onNavigateToAccount: () -> Unit,
    onLoggedOut: () -> Unit,
    viewModel: RchHomeViewModel = viewModel(),
    currentLanguage: String = "en",
    onToggleLanguage: () -> Unit = {}
) {
    val state by viewModel.uiState.collectAsState()

    val childrenLabel = stringResource(R.string.children)
    val appointmentsTodayLabel = stringResource(R.string.appointments_today)
    val vaccinationsLabel = stringResource(R.string.vaccinations)
    val statisticsLabel = stringResource(R.string.statistics)

    if (state.isLoggedOut) {
        onLoggedOut()
        return
    }

    Scaffold(
        topBar = {
            DHRSAppBar(title = stringResource(R.string.rch_dashboard_title), onBack = null, avatarUrl = state.avatarUrl, currentLanguage = currentLanguage, onToggleLanguage = onToggleLanguage)
        }
    ) { padding ->
        Column(
            modifier = Modifier.fillMaxSize().padding(padding)
        ) {
            when {
                state.isLoading -> {
                    Box(
                        modifier = Modifier.fillMaxSize(),
                        contentAlignment = Alignment.Center
                    ) {
                        CircularProgressIndicator()
                    }
                }
                state.error != null -> {
                    Box(
                        modifier = Modifier.fillMaxSize().padding(16.dp),
                        contentAlignment = Alignment.Center
                    ) {
                        ClinicalCard {
                            Text(
                                text = state.error!!,
                                modifier = Modifier.padding(16.dp),
                                color = MaterialTheme.colorScheme.error
                            )
                        }
                    }
                }
                else -> {
                    Text(
                        text = stringResource(R.string.welcome, state.userName),
                        style = MaterialTheme.typography.headlineMedium,
                        modifier = Modifier.padding(start = 16.dp, top = 16.dp)
                    )

                    Spacer(modifier = Modifier.height(16.dp))

                    LazyVerticalGrid(
                        columns = GridCells.Fixed(2),
                        modifier = Modifier.weight(1f).padding(horizontal = 16.dp),
                        horizontalArrangement = Arrangement.spacedBy(12.dp),
                        verticalArrangement = Arrangement.spacedBy(12.dp)
                    ) {
                        val cards = listOf(
                            RchActionCard(
                                icon = Icons.Default.ChildCare,
                                label = childrenLabel,
                                badge = "${state.totalChildren}",
                                route = "children"
                            ),
                            RchActionCard(
                                icon = Icons.Default.CalendarMonth,
                                label = appointmentsTodayLabel,
                                badge = "${state.todayAppointments}",
                                route = "appointments"
                            ),
                            RchActionCard(
                                icon = Icons.Default.Vaccines,
                                label = vaccinationsLabel,
                                badge = "\u2014",
                                route = "vaccinations"
                            ),
                            RchActionCard(
                                icon = Icons.Default.BarChart,
                                label = statisticsLabel,
                                badge = "${state.totalChildren}",
                                route = "stats"
                            )
                        )
                        items(cards, key = { it.route }) { card ->
                            StaffActionCard(
                                card = card,
                                onClick = {
                                    when (card.route) {
                                        "children" -> onNavigateToMyChildren()
                                        "appointments" -> onNavigateToAppointments()
                                        "vaccinations" -> onNavigateToVaccinations()
                                        "stats" -> onNavigateToStats()
                                        else -> {}
                                    }
                                }
                            )
                        }
                    }

                    Row(
                        modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp, vertical = 4.dp),
                        horizontalArrangement = Arrangement.spacedBy(12.dp)
                    ) {
                        Button(
                            onClick = onNavigateToAccount,
                            modifier = Modifier.weight(1f),
                            colors = ButtonDefaults.buttonColors(
                                containerColor = MedicalBlue.copy(alpha = 0.1f),
                                contentColor = MedicalBlue
                            )
                        ) {
                            Icon(Icons.Default.AccountCircle, contentDescription = null, modifier = Modifier.size(18.dp))
                            Text(stringResource(R.string.account), modifier = Modifier.padding(start = 4.dp))
                        }

                        Button(
                            onClick = viewModel::logout,
                            modifier = Modifier.weight(1f),
                            colors = ButtonDefaults.buttonColors(
                                containerColor = MaterialTheme.colorScheme.error
                            )
                        ) {
                            Text(stringResource(R.string.logout))
                        }
                    }

                    Spacer(modifier = Modifier.height(8.dp))
                }
            }
        }
    }
}

@Composable
private fun StaffActionCard(card: RchActionCard, onClick: () -> Unit) {
    Card(
        modifier = Modifier.aspectRatio(1f),
        shape = RoundedCornerShape(12.dp),
        elevation = CardDefaults.cardElevation(defaultElevation = 3.dp),
        colors = CardDefaults.cardColors(containerColor = androidx.compose.ui.graphics.Color.White),
        border = BorderStroke(width = 1.dp, color = MedicalBlue.copy(alpha = 0.15f)),
        onClick = onClick
    ) {
        Column(
            modifier = Modifier.fillMaxSize().padding(12.dp),
            horizontalAlignment = Alignment.CenterHorizontally,
            verticalArrangement = Arrangement.Center
        ) {
            Box(
                modifier = Modifier.size(48.dp),
                contentAlignment = Alignment.Center
            ) {
                Icon(
                    imageVector = card.icon,
                    contentDescription = card.label,
                    tint = MaterialTheme.colorScheme.primary,
                    modifier = Modifier.size(32.dp)
                )
            }
            Spacer(modifier = Modifier.height(8.dp))
            Text(
                text = card.label,
                style = MaterialTheme.typography.labelMedium,
                fontWeight = FontWeight.SemiBold,
                textAlign = TextAlign.Center,
                color = MaterialTheme.colorScheme.onSurface
            )
            Spacer(modifier = Modifier.height(4.dp))
            Text(
                text = card.badge,
                style = MaterialTheme.typography.titleLarge,
                fontWeight = FontWeight.Bold,
                color = MaterialTheme.colorScheme.primary,
                fontSize = 28.sp
            )
        }
    }
}
