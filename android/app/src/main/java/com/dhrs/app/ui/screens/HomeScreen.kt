package com.dhrs.app.ui.screens

import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.AccountCircle
import androidx.compose.material.icons.filled.CalendarMonth
import androidx.compose.material.icons.filled.ChildCare
import androidx.compose.material.icons.filled.MedicalServices
import androidx.compose.material.icons.filled.Notifications
import androidx.compose.material3.Button
import androidx.compose.material3.ButtonDefaults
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
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.dhrs.app.R
import com.dhrs.app.data.remote.dto.PatientResponse
import com.dhrs.app.ui.theme.ClinicalCard
import com.dhrs.app.ui.theme.DHRSAppBar
import com.dhrs.app.ui.theme.MedicalBlue
import com.dhrs.app.ui.viewmodel.HomeViewModel

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun HomeScreen(
    onNavigateToHealthRecords: () -> Unit,
    onNavigateToMyChildren: () -> Unit,
    onNavigateToAppointments: () -> Unit,
    onNavigateToNotifications: () -> Unit,
    onNavigateToAccount: () -> Unit,
    onLoggedOut: () -> Unit,
    viewModel: HomeViewModel = viewModel(),
    currentLanguage: String = "en",
    onToggleLanguage: () -> Unit = {}
) {
    val state by viewModel.uiState.collectAsState()

    if (state.isLoggedOut) {
        onLoggedOut()
        return
    }

    Scaffold(
        topBar = {
            DHRSAppBar(title = stringResource(R.string.home), onBack = null, avatarUrl = state.avatarUrl, currentLanguage = currentLanguage, onToggleLanguage = onToggleLanguage)
        }
    ) { padding ->
        Column(
            modifier = Modifier
                .fillMaxSize()
                .padding(padding)
                .padding(16.dp)
                .verticalScroll(rememberScrollState())
        ) {
            Text(
                text = stringResource(R.string.welcome, state.patient?.name?.split(" ")?.firstOrNull() ?: "Mzazi"),
                style = MaterialTheme.typography.headlineMedium
            )

            Spacer(modifier = Modifier.height(16.dp))

            when {
                state.isLoading -> {
                    CircularProgressIndicator(modifier = Modifier.align(Alignment.CenterHorizontally))
                }
                state.error != null -> {
                    ClinicalCard(modifier = Modifier.fillMaxWidth()) {
                        Text(
                            text = state.error!!,
                            modifier = Modifier.padding(16.dp),
                            color = MaterialTheme.colorScheme.error
                        )
                    }
                }
                state.patient != null -> {
                    PatientCard(state.patient!!)
                }
            }

            Spacer(modifier = Modifier.height(24.dp))

            if (state.patient != null) {
                Text(
                    text = stringResource(R.string.menu),
                    style = MaterialTheme.typography.titleMedium,
                    fontWeight = FontWeight.Bold
                )

                Spacer(modifier = Modifier.height(12.dp))

                NavButton(
                    icon = Icons.Default.MedicalServices,
                    label = stringResource(R.string.health_records),
                    onClick = onNavigateToHealthRecords
                )
                NavButton(
                    icon = Icons.Default.ChildCare,
                    label = stringResource(R.string.my_children),
                    onClick = onNavigateToMyChildren
                )
                NavButton(
                    icon = Icons.Default.CalendarMonth,
                    label = stringResource(R.string.appointments),
                    onClick = onNavigateToAppointments
                )
                NavButton(
                    icon = Icons.Default.Notifications,
                    label = stringResource(R.string.notifications),
                    onClick = onNavigateToNotifications
                )
                NavButton(
                    icon = Icons.Default.AccountCircle,
                    label = stringResource(R.string.account),
                    onClick = onNavigateToAccount
                )

                Spacer(modifier = Modifier.height(24.dp))

                Button(
                    onClick = viewModel::logout,
                    modifier = Modifier.fillMaxWidth(),
                    colors = ButtonDefaults.buttonColors(
                        containerColor = MaterialTheme.colorScheme.error
                    )
                ) {
                    Text(stringResource(R.string.logout))
                }
            }
        }
    }
}

@Composable
private fun PatientCard(patient: PatientResponse) {
    ClinicalCard(modifier = Modifier.fillMaxWidth()) {
        Column(modifier = Modifier.padding(16.dp)) {
            Text(
                text = patient.name,
                style = MaterialTheme.typography.titleMedium
            )
            Spacer(modifier = Modifier.height(4.dp))
            Text(
                text = stringResource(R.string.reg_number, patient.regNumber),
                style = MaterialTheme.typography.bodyMedium,
                color = MaterialTheme.colorScheme.onSurfaceVariant
            )
        }
    }
}

@Composable
private fun NavButton(icon: ImageVector, label: String, onClick: () -> Unit) {
    Button(
        onClick = onClick,
        modifier = Modifier.fillMaxWidth().padding(vertical = 4.dp),
        shape = RoundedCornerShape(12.dp),
        colors = ButtonDefaults.buttonColors(
            containerColor = MedicalBlue.copy(alpha = 0.08f),
            contentColor = MedicalBlue
        )
    ) {
        Row(
            modifier = Modifier.fillMaxWidth(),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.Start
        ) {
            Icon(
                imageVector = icon,
                contentDescription = label,
                modifier = Modifier.padding(end = 12.dp).size(20.dp)
            )
            Text(text = label, fontWeight = FontWeight.SemiBold)
        }
    }
}
