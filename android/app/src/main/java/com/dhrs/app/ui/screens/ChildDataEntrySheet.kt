package com.dhrs.app.ui.screens

import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material3.Button
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.DropdownMenuItem
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.ExposedDropdownMenuBox
import androidx.compose.material3.ExposedDropdownMenuDefaults
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalBottomSheet
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.SegmentedButton
import androidx.compose.material3.SegmentedButtonDefaults
import androidx.compose.material3.SingleChoiceSegmentedButtonRow
import androidx.compose.material3.Tab
import androidx.compose.material3.TabRow
import androidx.compose.material3.Text
import androidx.compose.material3.rememberModalBottomSheetState
import androidx.compose.runtime.Composable
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableIntStateOf
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Modifier
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.dhrs.app.data.remote.dto.DewormingRequest
import com.dhrs.app.data.remote.dto.GrowthRecordRequest
import com.dhrs.app.data.remote.dto.VaccinationRequest
import com.dhrs.app.data.remote.dto.VaccineScheduleEntryDto
import com.dhrs.app.data.remote.dto.VitaminRequest
import com.dhrs.app.ui.viewmodel.ChildHealthCardViewModel
import java.time.LocalDate
import java.time.format.DateTimeFormatter

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ChildDataEntrySheet(
    childId: Int,
    schedule: List<VaccineScheduleEntryDto>,
    childAgeMonths: Int,
    viewModel: ChildHealthCardViewModel,
    onDismiss: () -> Unit
) {
    val sheetState = rememberModalBottomSheetState(skipPartiallyExpanded = true)
    var tabIndex by remember { mutableIntStateOf(0) }
    val uiState by viewModel.uiState.collectAsState()

    val tabs = listOf("Chanjo", "Ukuzaji", "Vitamini A", "Minyoo")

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
            TabRow(selectedTabIndex = tabIndex) {
                tabs.forEachIndexed { index, title ->
                    Tab(
                        selected = tabIndex == index,
                        onClick = { tabIndex = index },
                        text = { Text(title, fontWeight = if (tabIndex == index) FontWeight.Bold else FontWeight.Normal) }
                    )
                }
            }

            Spacer(modifier = Modifier.height(16.dp))

            Box(modifier = Modifier.height(400.dp).verticalScroll(rememberScrollState())) {
                when (tabIndex) {
                    0 -> ChanjoTab(childId, schedule, uiState.isSaving, viewModel)
                    1 -> UkuzajiTab(childId, uiState.isSaving, viewModel)
                    2 -> VitaminiATab(childId, childAgeMonths, uiState.isSaving, viewModel)
                    3 -> MinyooTab(childId, childAgeMonths, uiState.isSaving, viewModel)
                }
            }
        }
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun ChanjoTab(
    childId: Int,
    schedule: List<VaccineScheduleEntryDto>,
    isSaving: Boolean,
    viewModel: ChildHealthCardViewModel
) {
    val formatter = DateTimeFormatter.ofPattern("yyyy-MM-dd")
    var selectedVaccine by remember { mutableStateOf<VaccineScheduleEntryDto?>(null) }
    var vaccineExpanded by remember { mutableStateOf(false) }
    var doseNumber by remember { mutableIntStateOf(1) }
    var dateGiven by remember { mutableStateOf(LocalDate.now().format(formatter)) }
    var notes by remember { mutableStateOf("") }

    val pendingVaccines = schedule.filter { !it.isComplete }

    Column {
        Text("Chanjo", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.SemiBold)
        Spacer(modifier = Modifier.height(12.dp))

        ExposedDropdownMenuBox(
            expanded = vaccineExpanded,
            onExpandedChange = { vaccineExpanded = !vaccineExpanded }
        ) {
            OutlinedTextField(
                value = selectedVaccine?.vaccineName ?: "",
                onValueChange = {},
                readOnly = true,
                label = { Text("Aina ya Chanjo") },
                trailingIcon = { ExposedDropdownMenuDefaults.TrailingIcon(expanded = vaccineExpanded) },
                modifier = Modifier.fillMaxWidth().menuAnchor()
            )
            ExposedDropdownMenu(
                expanded = vaccineExpanded,
                onDismissRequest = { vaccineExpanded = false }
            ) {
                pendingVaccines.forEach { vax ->
                    DropdownMenuItem(
                        text = { Text("${vax.vaccineName} (${vax.dosesGiven}/${vax.dosesExpected})") },
                        onClick = {
                            selectedVaccine = vax
                            doseNumber = vax.dosesGiven + 1
                            vaccineExpanded = false
                        }
                    )
                }
            }
        }

        Spacer(modifier = Modifier.height(12.dp))

        OutlinedTextField(
            value = doseNumber.toString(),
            onValueChange = { it.toIntOrNull()?.let { n -> doseNumber = n } },
            label = { Text("Namba ya Dozi") },
            modifier = Modifier.fillMaxWidth()
        )

        Spacer(modifier = Modifier.height(12.dp))

        OutlinedTextField(
            value = dateGiven,
            onValueChange = { dateGiven = it },
            label = { Text("Tarehe ya Chanjo (YYYY-MM-DD)") },
            modifier = Modifier.fillMaxWidth()
        )

        Spacer(modifier = Modifier.height(12.dp))

        OutlinedTextField(
            value = notes,
            onValueChange = { notes = it },
            label = { Text("Maelezo (si lazima)") },
            modifier = Modifier.fillMaxWidth(),
            maxLines = 3
        )

        Spacer(modifier = Modifier.height(16.dp))

        Button(
            onClick = {
                selectedVaccine?.let { vax ->
                    viewModel.createVaccination(
                        childId,
                        VaccinationRequest(
                            vaccineName = vax.vaccineName,
                            doseNumber = doseNumber,
                            dateGiven = dateGiven,
                            notes = notes.ifBlank { null }
                        )
                    )
                }
            },
            modifier = Modifier.fillMaxWidth(),
            enabled = selectedVaccine != null && !isSaving
        ) {
            if (isSaving) CircularProgressIndicator(strokeWidth = 2.dp, color = MaterialTheme.colorScheme.onPrimary)
            else Text("Hifadhi Chanjo")
        }
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun UkuzajiTab(
    childId: Int,
    isSaving: Boolean,
    viewModel: ChildHealthCardViewModel
) {
    val formatter = DateTimeFormatter.ofPattern("yyyy-MM-dd")
    var visitDate by remember { mutableStateOf(LocalDate.now().format(formatter)) }
    var weightKg by remember { mutableStateOf("") }
    var heightCm by remember { mutableStateOf("") }
    var status by remember { mutableStateOf("nzuri") }
    var returnDate by remember { mutableStateOf("") }
    var notes by remember { mutableStateOf("") }

    Column {
        Text("Hudhurio la Ukuaji", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.SemiBold)
        Spacer(modifier = Modifier.height(12.dp))

        OutlinedTextField(
            value = visitDate,
            onValueChange = { visitDate = it },
            label = { Text("Tarehe ya Hudhurio (YYYY-MM-DD)") },
            modifier = Modifier.fillMaxWidth()
        )

        Spacer(modifier = Modifier.height(12.dp))

        OutlinedTextField(
            value = weightKg,
            onValueChange = { weightKg = it },
            label = { Text("Uzito (kg)") },
            modifier = Modifier.fillMaxWidth()
        )

        Spacer(modifier = Modifier.height(12.dp))

        OutlinedTextField(
            value = heightCm,
            onValueChange = { heightCm = it },
            label = { Text("Urefu (cm) \u2014 si lazima") },
            modifier = Modifier.fillMaxWidth()
        )

        Spacer(modifier = Modifier.height(12.dp))

        Text("Hali ya Ukuaji", style = MaterialTheme.typography.labelLarge)
        Spacer(modifier = Modifier.height(4.dp))
        SingleChoiceSegmentedButtonRow(modifier = Modifier.fillMaxWidth()) {
            val options = listOf("NZURI" to "nzuri", "HAFIFU" to "hafifu", "MBAYA" to "mbaya")
            options.forEachIndexed { index, (label, value) ->
                SegmentedButton(
                    selected = status == value,
                    onClick = { status = value },
                    shape = SegmentedButtonDefaults.itemShape(index = index, count = options.size)
                ) {
                    Text(label, fontWeight = FontWeight.SemiBold)
                }
            }
        }

        Spacer(modifier = Modifier.height(12.dp))

        OutlinedTextField(
            value = returnDate,
            onValueChange = { returnDate = it },
            label = { Text("Tarehe ya Kurudi (YYYY-MM-DD) \u2014 si lazima") },
            modifier = Modifier.fillMaxWidth()
        )

        Spacer(modifier = Modifier.height(12.dp))

        OutlinedTextField(
            value = notes,
            onValueChange = { notes = it },
            label = { Text("Maelezo (si lazima)") },
            modifier = Modifier.fillMaxWidth(),
            maxLines = 3
        )

        Spacer(modifier = Modifier.height(16.dp))

        Button(
            onClick = {
                val weight = weightKg.toDoubleOrNull()
                if (weight != null) {
                    viewModel.createGrowthRecord(
                        childId,
                        GrowthRecordRequest(
                            visitDate = visitDate,
                            weightKg = weight,
                            heightCm = heightCm.toDoubleOrNull(),
                            status = status,
                            returnDate = returnDate.ifBlank { null },
                            notes = notes.ifBlank { null }
                        )
                    )
                }
            },
            modifier = Modifier.fillMaxWidth(),
            enabled = weightKg.toDoubleOrNull() != null && !isSaving
        ) {
            if (isSaving) CircularProgressIndicator(strokeWidth = 2.dp, color = MaterialTheme.colorScheme.onPrimary)
            else Text("Hifadhi Hudhurio")
        }
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun VitaminiATab(
    childId: Int,
    childAgeMonths: Int,
    isSaving: Boolean,
    viewModel: ChildHealthCardViewModel
) {
    val formatter = DateTimeFormatter.ofPattern("yyyy-MM-dd")
    var dateGiven by remember { mutableStateOf(LocalDate.now().format(formatter)) }
    var selectedMonth by remember { mutableIntStateOf(6) }
    var monthExpanded by remember { mutableStateOf(false) }
    val uiState by viewModel.uiState.collectAsState()

    val allMonths = listOf(6, 12, 18, 24, 30, 36, 42, 48, 54).filter { it <= childAgeMonths }
    val givenMonths = uiState.summary?.vitaminA?.milestones
        ?.filter { it.given != null }?.map { it.month } ?: emptyList()
    val pendingMonths = allMonths.filter { it !in givenMonths }

    Column {
        Text("Vitamini A", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.SemiBold)
        Spacer(modifier = Modifier.height(12.dp))

        ExposedDropdownMenuBox(
            expanded = monthExpanded,
            onExpandedChange = { monthExpanded = !monthExpanded }
        ) {
            OutlinedTextField(
                value = "Miezi $selectedMonth",
                onValueChange = {},
                readOnly = true,
                label = { Text("Miezi") },
                trailingIcon = { ExposedDropdownMenuDefaults.TrailingIcon(expanded = monthExpanded) },
                modifier = Modifier.fillMaxWidth().menuAnchor()
            )
            ExposedDropdownMenu(
                expanded = monthExpanded,
                onDismissRequest = { monthExpanded = false }
            ) {
                pendingMonths.forEach { month ->
                    DropdownMenuItem(
                        text = { Text("Miezi $month") },
                        onClick = {
                            selectedMonth = month
                            monthExpanded = false
                        }
                    )
                }
            }
        }

        Spacer(modifier = Modifier.height(12.dp))

        OutlinedTextField(
            value = dateGiven,
            onValueChange = { dateGiven = it },
            label = { Text("Tarehe (YYYY-MM-DD)") },
            modifier = Modifier.fillMaxWidth()
        )

        Spacer(modifier = Modifier.height(16.dp))

        Button(
            onClick = {
                viewModel.createVitaminRecord(
                    childId,
                    VitaminRequest(dateGiven = dateGiven, month = selectedMonth)
                )
            },
            modifier = Modifier.fillMaxWidth(),
            enabled = pendingMonths.isNotEmpty() && !isSaving
        ) {
            if (isSaving) CircularProgressIndicator(strokeWidth = 2.dp, color = MaterialTheme.colorScheme.onPrimary)
            else Text("Hifadhi Vitamini A")
        }
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun MinyooTab(
    childId: Int,
    childAgeMonths: Int,
    isSaving: Boolean,
    viewModel: ChildHealthCardViewModel
) {
    val formatter = DateTimeFormatter.ofPattern("yyyy-MM-dd")
    var dateGiven by remember { mutableStateOf(LocalDate.now().format(formatter)) }
    var selectedMonth by remember { mutableIntStateOf(12) }
    var monthExpanded by remember { mutableStateOf(false) }
    var drugUsed by remember { mutableStateOf("") }
    val uiState by viewModel.uiState.collectAsState()

    val allMonths = listOf(12, 18, 24, 30, 36, 42, 48, 54).filter { it <= childAgeMonths }
    val givenMonths = uiState.summary?.deworming?.milestones
        ?.filter { it.given != null }?.map { it.month } ?: emptyList()
    val pendingMonths = allMonths.filter { it !in givenMonths }

    Column {
        Text("Dawa za Minyoo", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.SemiBold)
        Spacer(modifier = Modifier.height(12.dp))

        ExposedDropdownMenuBox(
            expanded = monthExpanded,
            onExpandedChange = { monthExpanded = !monthExpanded }
        ) {
            OutlinedTextField(
                value = "Miezi $selectedMonth",
                onValueChange = {},
                readOnly = true,
                label = { Text("Miezi") },
                trailingIcon = { ExposedDropdownMenuDefaults.TrailingIcon(expanded = monthExpanded) },
                modifier = Modifier.fillMaxWidth().menuAnchor()
            )
            ExposedDropdownMenu(
                expanded = monthExpanded,
                onDismissRequest = { monthExpanded = false }
            ) {
                pendingMonths.forEach { month ->
                    DropdownMenuItem(
                        text = { Text("Miezi $month") },
                        onClick = {
                            selectedMonth = month
                            monthExpanded = false
                        }
                    )
                }
            }
        }

        Spacer(modifier = Modifier.height(12.dp))

        OutlinedTextField(
            value = dateGiven,
            onValueChange = { dateGiven = it },
            label = { Text("Tarehe (YYYY-MM-DD)") },
            modifier = Modifier.fillMaxWidth()
        )

        Spacer(modifier = Modifier.height(12.dp))

        OutlinedTextField(
            value = drugUsed,
            onValueChange = { drugUsed = it },
            label = { Text("Dawa iliyotumika (si lazima)") },
            modifier = Modifier.fillMaxWidth()
        )

        Spacer(modifier = Modifier.height(16.dp))

        Button(
            onClick = {
                viewModel.createDewormingRecord(
                    childId,
                    DewormingRequest(
                        dateGiven = dateGiven,
                        month = selectedMonth,
                        drugUsed = drugUsed.ifBlank { null }
                    )
                )
            },
            modifier = Modifier.fillMaxWidth(),
            enabled = pendingMonths.isNotEmpty() && !isSaving
        ) {
            if (isSaving) CircularProgressIndicator(strokeWidth = 2.dp, color = MaterialTheme.colorScheme.onPrimary)
            else Text("Hifadhi Dawa za Minyoo")
        }
    }
}
