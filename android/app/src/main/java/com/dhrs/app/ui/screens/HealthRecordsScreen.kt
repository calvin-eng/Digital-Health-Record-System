package com.dhrs.app.ui.screens

import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.dhrs.app.data.remote.dto.MaternalRecordResponse
import com.dhrs.app.R
import com.dhrs.app.ui.viewmodel.HealthRecordsViewModel

@Composable
fun HealthRecordsScreen(
    onLoggedOut: () -> Unit,
    viewModel: HealthRecordsViewModel = viewModel()
) {
    val state by viewModel.uiState.collectAsState()

    if (state.isLoggedOut) {
        onLoggedOut()
        return
    }

    Column(modifier = Modifier.fillMaxSize().padding(16.dp)) {
        Text(
            text = stringResource(R.string.health_records),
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
            state.records.isEmpty() -> {
                Text(
                    text = stringResource(R.string.no_maternal_records),
                    style = MaterialTheme.typography.bodyLarge
                )
            }
            else -> {
                LazyColumn {
                    items(state.records, key = { it.id }) { record ->
                        RecordCard(record)
                    }
                }
            }
        }
    }
}

@Composable
private fun RecordCard(record: MaternalRecordResponse) {
    Card(
        modifier = Modifier.fillMaxWidth().padding(vertical = 4.dp),
        colors = CardDefaults.cardColors(
            containerColor = MaterialTheme.colorScheme.surfaceVariant
        )
    ) {
        Column(modifier = Modifier.padding(12.dp)) {
            Text(
                text = record.visitDate,
                style = MaterialTheme.typography.titleSmall
            )
            Spacer(modifier = Modifier.height(4.dp))
            Text(
                text = record.visitType.replaceFirstChar { it.uppercase() },
                style = MaterialTheme.typography.bodyMedium
            )

            if (!record.diagnosis.isNullOrBlank()) {
                Spacer(modifier = Modifier.height(4.dp))
                Text(
                    text = "${stringResource(R.string.diagnosis)}: ${record.diagnosis}",
                    style = MaterialTheme.typography.bodySmall
                )
            }

            if (record.gestationWeeks != null) {
                Spacer(modifier = Modifier.height(4.dp))
                Text(
                    text = "${stringResource(R.string.gestation)}: ${record.gestationWeeks} ${stringResource(R.string.weeks)}",
                    style = MaterialTheme.typography.bodySmall
                )
            }

            if (record.weightKg != null) {
                Spacer(modifier = Modifier.height(4.dp))
                Text(
                    text = "${stringResource(R.string.weight)}: ${record.weightKg} ${stringResource(R.string.kg)}",
                    style = MaterialTheme.typography.bodySmall
                )
            }

            if (!record.bloodPressure.isNullOrBlank()) {
                Spacer(modifier = Modifier.height(4.dp))
                Text(
                    text = "${stringResource(R.string.bp)}: ${record.bloodPressure}",
                    style = MaterialTheme.typography.bodySmall
                )
            }
        }
    }
}
