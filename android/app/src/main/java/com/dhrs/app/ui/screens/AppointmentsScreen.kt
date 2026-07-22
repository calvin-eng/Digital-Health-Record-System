package com.dhrs.app.ui.screens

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
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.dhrs.app.data.remote.dto.AppointmentResponse
import com.dhrs.app.R
import com.dhrs.app.ui.theme.StatusCancelled
import com.dhrs.app.ui.theme.StatusCompleted
import com.dhrs.app.ui.theme.StatusConfirmed
import com.dhrs.app.ui.theme.StatusPending
import com.dhrs.app.ui.viewmodel.AppointmentsViewModel

@Composable
fun AppointmentsScreen(
    onLoggedOut: () -> Unit,
    viewModel: AppointmentsViewModel = viewModel()
) {
    val state by viewModel.uiState.collectAsState()

    if (state.isLoggedOut) {
        onLoggedOut()
        return
    }

    Column(modifier = Modifier.fillMaxSize().padding(16.dp)) {
        Text(
            text = stringResource(R.string.appointments),
            style = MaterialTheme.typography.titleLarge
        )

        Spacer(modifier = Modifier.height(16.dp))

        when {
            state.isLoading -> {
                CircularProgressIndicator(modifier = Modifier.align(Alignment.CenterHorizontally))
            }
            state.error != null -> {
                Card(
                    modifier = Modifier.fillMaxWidth(),
                    colors = CardDefaults.cardColors(
                        containerColor = MaterialTheme.colorScheme.errorContainer
                    )
                ) {
                    Text(
                        text = state.error!!,
                        modifier = Modifier.padding(16.dp),
                        color = MaterialTheme.colorScheme.onErrorContainer
                    )
                }
            }
            state.appointments.isEmpty() -> {
                Text(
                    text = stringResource(R.string.no_appointments),
                    style = MaterialTheme.typography.bodyLarge
                )
            }
            else -> {
                LazyColumn {
                    items(state.appointments, key = { it.id }) { appointment ->
                        AppointmentCard(appointment)
                    }
                }
            }
        }
    }
}

@Composable
private fun AppointmentCard(appointment: AppointmentResponse) {
    val statusColor = when (appointment.status) {
        "pending" -> StatusPending
        "confirmed" -> StatusConfirmed
        "completed" -> StatusCompleted
        "cancelled" -> StatusCancelled
        else -> Color.Gray
    }

    Card(
        modifier = Modifier.fillMaxWidth().padding(vertical = 4.dp),
        colors = CardDefaults.cardColors(
            containerColor = MaterialTheme.colorScheme.surfaceVariant
        )
    ) {
        Row(
            modifier = Modifier.padding(12.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Surface(
                shape = CircleShape,
                color = statusColor,
                modifier = Modifier.size(12.dp)
            ) { }

            Spacer(modifier = Modifier.width(12.dp))

            Column(modifier = Modifier.weight(1f)) {
                Text(
                    text = appointment.scheduledAt,
                    style = MaterialTheme.typography.titleSmall
                )
                Spacer(modifier = Modifier.height(2.dp))
                Text(
                    text = appointment.type.replaceFirstChar { it.uppercase() },
                    style = MaterialTheme.typography.bodyMedium
                )
                if (!appointment.rchStaff.isNullOrBlank()) {
                    Text(
                        text = stringResource(R.string.staff_label, appointment.rchStaff),
                        style = MaterialTheme.typography.bodySmall
                    )
                }
            }

            Text(
                text = appointment.status.replaceFirstChar { it.uppercase() },
                style = MaterialTheme.typography.labelSmall,
                color = statusColor
            )
        }
    }
}
