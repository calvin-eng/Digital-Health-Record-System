package com.dhrs.app.ui.screens

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.horizontalScroll
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Add
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.FloatingActionButton
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedButton
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.dhrs.app.data.remote.dto.DewormingSummaryDto
import com.dhrs.app.data.remote.dto.GrowthSummaryDto
import com.dhrs.app.data.remote.dto.MilestoneDto
import com.dhrs.app.data.remote.dto.VaccinationSummaryDto
import com.dhrs.app.data.remote.dto.VitaminSummaryDto
import com.dhrs.app.R
import com.dhrs.app.ui.theme.ClinicalCard
import com.dhrs.app.ui.theme.DHRSAppBar
import com.dhrs.app.ui.theme.MedicalBlue
import com.dhrs.app.ui.theme.SuccessGreen
import com.dhrs.app.ui.theme.WarningOrange
import com.dhrs.app.ui.viewmodel.ChildHealthCardViewModel
import kotlinx.coroutines.launch

private val Green = SuccessGreen
private val Amber = WarningOrange
private val Red = Color(0xFFEF4444)
private val Grey = Color(0xFF9CA3AF)
private val DarkBlueText = MedicalBlue

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ChildHealthCardScreen(
    childId: Int,
    onBack: () -> Unit,
    onLoggedOut: () -> Unit,
    isRchStaff: Boolean = false,
    viewModel: ChildHealthCardViewModel = viewModel(),
    currentLanguage: String = "en",
    onToggleLanguage: () -> Unit = {}
) {
    val state by viewModel.uiState.collectAsState()
    val snackbarHostState = remember { SnackbarHostState() }
    val scope = rememberCoroutineScope()
    var showDataEntry by remember { mutableStateOf(false) }

    val pdfSaved = stringResource(R.string.pdf_saved)
    val errorStr = stringResource(R.string.error)
    val recordSaved = stringResource(R.string.record_saved)

    LaunchedEffect(childId) {
        viewModel.loadSummary(childId)
    }

    LaunchedEffect(state.downloadSuccess) {
        state.downloadSuccess?.let {
            scope.launch { snackbarHostState.showSnackbar(pdfSaved); viewModel.clearDownloadState() }
        }
    }

    LaunchedEffect(state.downloadError) {
        state.downloadError?.let {
            scope.launch { snackbarHostState.showSnackbar("$errorStr: $it"); viewModel.clearDownloadState() }
        }
    }

    LaunchedEffect(state.saveSuccess) {
        state.saveSuccess?.let {
            scope.launch { snackbarHostState.showSnackbar(recordSaved); viewModel.clearSaveState() }
        }
    }

    LaunchedEffect(state.saveError) {
        state.saveError?.let {
            scope.launch { snackbarHostState.showSnackbar("$errorStr: $it"); viewModel.clearSaveState() }
        }
    }

    if (state.isLoggedOut) {
        onLoggedOut()
        return
    }

    Scaffold(
        topBar = {
            DHRSAppBar(title = stringResource(R.string.child_health_card), onBack = onBack, currentLanguage = currentLanguage, onToggleLanguage = onToggleLanguage)
        },
        snackbarHost = { SnackbarHost(snackbarHostState) },
        floatingActionButton = {
            if (isRchStaff && state.summary != null) {
                FloatingActionButton(
                    onClick = { showDataEntry = true },
                    containerColor = MedicalBlue
                ) {
                    Icon(Icons.Default.Add, contentDescription = stringResource(R.string.new_record), tint = Color.White)
                }
            }
        }
    ) { padding ->
        when {
            state.isLoading -> {
                Box(modifier = Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) {
                    CircularProgressIndicator()
                }
            }
            state.error != null -> {
                Box(modifier = Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) {
                    ClinicalCard {
                        Text(text = state.error!!, modifier = Modifier.padding(16.dp), color = MaterialTheme.colorScheme.error)
                    }
                }
            }
            else -> {
                val child = state.childInfo ?: return@Scaffold
                val summary = state.summary ?: return@Scaffold
                val context = LocalContext.current

                LazyColumn(
                    modifier = Modifier.fillMaxSize().padding(padding),
                    contentPadding = PaddingValues(16.dp),
                    verticalArrangement = Arrangement.spacedBy(16.dp)
                ) {
                    item { IdentityCard(child.name, child.dob, child.ageInMonths, child.gender, child.birthWeight) }
                    item { SectionHeader(stringResource(R.string.section_attendance)) }
                    item { VisitLogTableCard(summary.growth) }
                    item { SectionHeader(stringResource(R.string.section_vaccinations)) }
                    item { VaccinationChecklistCard(summary.vaccinations) }
                    item { SectionHeader(stringResource(R.string.section_vitamin_deworming)) }
                    item { VitaminDewormingCard(summary.vitaminA, summary.deworming, child.ageInMonths) }
                    item { SectionHeader(stringResource(R.string.section_overall_progress)) }
                    item { OverallProgressCard(summary.overallCompletionPercent, summary.vaccinations.vaccinationCompletionPercent, summary.vitaminA.vitaminCompletionPercent, summary.deworming.dewormingCompletionPercent, summary.growth.totalVisits) }
                    item { SectionHeader(stringResource(R.string.section_download_pdf)) }
                    item {
                        DownloadButtons(
                            childId = childId,
                            downloadingType = state.downloadingType,
                            onDownloadPdf = { type -> viewModel.downloadPdf(childId, type, context) }
                        )
                    }
                }
            }
        }
    }

    if (showDataEntry && state.summary != null && state.childInfo != null) {
        ChildDataEntrySheet(
            childId = childId,
            schedule = state.summary!!.vaccinations.schedule,
            childAgeMonths = state.childInfo!!.ageInMonths,
            viewModel = viewModel,
            onDismiss = { showDataEntry = false }
        )
    }
}

@Composable
private fun SectionHeader(title: String) {
    Text(
        text = title,
        style = MaterialTheme.typography.labelSmall,
        color = MedicalBlue,
        fontWeight = FontWeight.Bold,
        modifier = Modifier.fillMaxWidth()
    )
    HorizontalDivider(modifier = Modifier.padding(top = 4.dp), thickness = 1.dp, color = MedicalBlue.copy(alpha = 0.2f))
}

@Composable
private fun IdentityCard(name: String, dob: String, ageInMonths: Int, gender: String, birthWeight: Double?) {
    ClinicalCard(modifier = Modifier.fillMaxWidth()) {
        Column(modifier = Modifier.padding(16.dp).fillMaxWidth(), horizontalAlignment = Alignment.CenterHorizontally) {
            Text(
                text = stringResource(R.string.child_clinic_card).uppercase(),
                style = MaterialTheme.typography.titleMedium,
                fontWeight = FontWeight.Bold,
                textAlign = TextAlign.Center,
                color = DarkBlueText
            )
            Spacer(modifier = Modifier.height(12.dp))
            Column(modifier = Modifier.fillMaxWidth()) {
                InfoRow(stringResource(R.string.name), name)
                InfoRow(stringResource(R.string.dob), dob.take(10))
                InfoRow(stringResource(R.string.age), stringResource(R.string.age_months_value, ageInMonths))
                InfoRow(stringResource(R.string.gender), gender.replaceFirstChar { it.uppercase() })
                InfoRow(stringResource(R.string.birth_weight), birthWeight?.let { stringResource(R.string.weight_value, it) } ?: "\u2014")
            }
        }
    }
}

@Composable
private fun InfoRow(label: String, value: String) {
    Row(modifier = Modifier.fillMaxWidth().padding(vertical = 2.dp)) {
        Text(text = label, modifier = Modifier.width(140.dp), style = MaterialTheme.typography.bodySmall, color = Color(0xFF4B5563))
        Text(text = value, style = MaterialTheme.typography.bodySmall, fontWeight = FontWeight.Medium)
    }
}

@Composable
private fun VisitLogTableCard(growth: GrowthSummaryDto) {
    ClinicalCard(modifier = Modifier.fillMaxWidth()) {
        Column(modifier = Modifier.padding(16.dp)) {
            if (growth.totalVisits == 0 || growth.weightTrend.isEmpty()) {
                EmptyState(stringResource(R.string.no_visits_yet))
            } else {
                Column(modifier = Modifier.horizontalScroll(rememberScrollState())) {
                    Row(modifier = Modifier.padding(vertical = 4.dp), verticalAlignment = Alignment.CenterVertically) {
                        Text(stringResource(R.string.header_date), modifier = Modifier.width(80.dp), style = MaterialTheme.typography.labelSmall, fontWeight = FontWeight.Bold)
                        Text(stringResource(R.string.header_weight_kg), modifier = Modifier.width(80.dp), style = MaterialTheme.typography.labelSmall, fontWeight = FontWeight.Bold, textAlign = TextAlign.Center)
                        Text(stringResource(R.string.header_growth_status), modifier = Modifier.width(100.dp), style = MaterialTheme.typography.labelSmall, fontWeight = FontWeight.Bold, textAlign = TextAlign.Center)
                        Text(stringResource(R.string.header_return_date), modifier = Modifier.width(80.dp), style = MaterialTheme.typography.labelSmall, fontWeight = FontWeight.Bold, textAlign = TextAlign.Center)
                    }
                    growth.weightTrend.forEach { visit ->
                        Row(modifier = Modifier.padding(vertical = 6.dp), verticalAlignment = Alignment.CenterVertically) {
                            Text(visit.date?.take(10) ?: "\u2014", modifier = Modifier.width(80.dp), style = MaterialTheme.typography.bodySmall)
                            Text(visit.weightKg?.let { stringResource(R.string.weight_value, it) } ?: "\u2014", modifier = Modifier.width(80.dp), style = MaterialTheme.typography.bodySmall, textAlign = TextAlign.Center)
                            val sColor = when (visit.status) { "nzuri" -> Green; "hafifu" -> Amber; "mbaya" -> Red; else -> Grey }
                            val sLabel = when (visit.status) { "nzuri" -> stringResource(R.string.good); "hafifu" -> stringResource(R.string.fair); "mbaya" -> stringResource(R.string.poor); else -> visit.status?.uppercase() ?: "\u2014" }
                            Text(sLabel, modifier = Modifier.width(100.dp), style = MaterialTheme.typography.labelSmall, fontWeight = FontWeight.Bold, color = sColor, textAlign = TextAlign.Center)
                            Text("\u2014", modifier = Modifier.width(80.dp), style = MaterialTheme.typography.bodySmall, color = Grey, textAlign = TextAlign.Center)
                        }
                    }
                }
                Spacer(modifier = Modifier.height(8.dp))
                Text(stringResource(R.string.total_visits, growth.totalVisits), style = MaterialTheme.typography.bodySmall, color = Color(0xFF4B5563))
            }
        }
    }
}

private fun vaccineDescription(name: String): String = when (name) {
    "BCG" -> "BCG (Kifua Kikuu) \u2014 Sindano-Bega kulia"
    "OPV" -> "Polio (kupooza)-OPV \u2014 Matone Mdomoni"
    "IPV" -> "Polio (kupooza)-IPV \u2014 Sindano-Paja la kulia"
    "DTP-HepB-Hib" -> "DTP-Hep b-Hip \u2014 Sindano-Paja la kushoto"
    "PCV13" -> "PCV13 (Nimonia) \u2014 Sindano-Paja la kulia"
    "Rotarix" -> "ROTARIX (Kuharisha) \u2014 Matone Mdomoni"
    "MR" -> "SURUA RUBELLA (MR) \u2014 Sindano-Bega la kushoto"
    else -> name
}

private fun doseLabel(vaccineName: String, doseNum: Int): String = when (vaccineName) {
    "OPV" -> when (doseNum) { 1 -> "0(Anapozaliwa)"; 2 -> "1(wiki 6)"; 3 -> "2(wiki 10)"; 4 -> "3(wiki 14)"; else -> "$doseNum" }
    "MR" -> when (doseNum) { 1 -> "MIEZI 9"; 2 -> "MIEZI 18"; else -> "$doseNum" }
    else -> ""
}

@Composable
private fun VaccinationChecklistCard(summary: VaccinationSummaryDto) {
    ClinicalCard(modifier = Modifier.fillMaxWidth()) {
        Column(modifier = Modifier.padding(16.dp)) {
            if (summary.schedule.isEmpty()) {
                EmptyState(stringResource(R.string.no_vaccination_records))
            } else {
                summary.schedule.forEach { vax ->
                    Row(modifier = Modifier.fillMaxWidth().padding(vertical = 6.dp), verticalAlignment = Alignment.CenterVertically) {
                        Column(modifier = Modifier.weight(1f)) {
                            Text(vaccineDescription(vax.vaccineName), style = MaterialTheme.typography.bodySmall)
                            Spacer(modifier = Modifier.height(4.dp))
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                for (d in 1..vax.dosesExpected) {
                                    val doseLabel = doseLabel(vax.vaccineName, d)
                                    val given = d <= vax.dosesGiven
                                    val isOverdue = d == vax.dosesGiven + 1 && vax.overdue
                                    val chipColor = when { given -> Green; isOverdue -> Red; else -> Grey }
                                    val chipBg = when { given -> Green.copy(alpha = 0.1f); else -> MaterialTheme.colorScheme.surface }
                                    val borderClr = when { given -> Green; isOverdue -> Red; else -> Color(0xFFD1D5DB) }

                                    CardDefaults.let {
                                        androidx.compose.material3.Card(
                                            modifier = Modifier.padding(end = 4.dp),
                                            shape = CircleShape,
                                            colors = it.cardColors(containerColor = chipBg),
                                            border = BorderStroke(0.5.dp, borderClr)
                                        ) {
                                            Text(
                                                text = if (doseLabel.isNotEmpty()) doseLabel else "$d",
                                                modifier = Modifier.padding(horizontal = 6.dp, vertical = 3.dp),
                                                style = MaterialTheme.typography.labelSmall,
                                                fontWeight = FontWeight.Bold,
                                                color = chipColor,
                                                fontSize = 9.sp
                                            )
                                        }
                                    }
                                }
                            }
                        }
                        if (vax.isComplete) {
                            Text("\u2713", color = Green, fontWeight = FontWeight.Bold, fontSize = 18.sp, modifier = Modifier.padding(start = 8.dp))
                        } else {
                            Text("\u25CB", color = Grey, fontSize = 14.sp, modifier = Modifier.padding(start = 8.dp))
                        }
                    }
                    if (vax != summary.schedule.last()) {
                        Spacer(modifier = Modifier.height(4.dp))
                    }
                }
            }

            Spacer(modifier = Modifier.height(8.dp))
            Text(
                text = stringResource(R.string.doses_count, summary.totalDosesGiven, summary.totalDosesExpected, summary.vaccinationCompletionPercent),
                style = MaterialTheme.typography.bodySmall,
                fontWeight = FontWeight.Medium,
                color = Color(0xFF4B5563)
            )
        }
    }
}

@Composable
private fun EmptyState(message: String) {
    Column(
        modifier = Modifier.fillMaxWidth().padding(vertical = 24.dp),
        horizontalAlignment = Alignment.CenterHorizontally
    ) {
        Text(
            text = message,
            style = MaterialTheme.typography.bodyMedium,
            color = Grey,
            textAlign = TextAlign.Center
        )
    }
}

@Composable
private fun VitaminDewormingCard(vitamin: VitaminSummaryDto, deworming: DewormingSummaryDto, childAgeMonths: Int) {
    ClinicalCard(modifier = Modifier.fillMaxWidth()) {
        Column(modifier = Modifier.padding(16.dp)) {
            Text(stringResource(R.string.vitamin_a_label), style = MaterialTheme.typography.labelSmall, fontWeight = FontWeight.Medium, color = Color(0xFF4B5563))
            Spacer(modifier = Modifier.height(4.dp))
            val vaMonths = listOf(6, 12, 18, 24, 30, 36, 42, 48, 54).filter { it <= childAgeMonths }
            if (vaMonths.isEmpty()) {
                EmptyState(stringResource(R.string.child_too_young))
            } else {
                MilestoneRow(vaMonths, vitamin.milestones, vitamin.overdueMilestones)
            }

            Spacer(modifier = Modifier.height(12.dp))
            HorizontalDivider(thickness = 0.5.dp, color = Grey.copy(alpha = 0.3f))
            Spacer(modifier = Modifier.height(12.dp))

            Text(stringResource(R.string.deworming_label), style = MaterialTheme.typography.labelSmall, fontWeight = FontWeight.Medium, color = Color(0xFF4B5563))
            Spacer(modifier = Modifier.height(4.dp))
            val dwMonths = listOf(12, 18, 24, 30, 36, 42, 48, 54).filter { it <= childAgeMonths }
            if (dwMonths.isEmpty()) {
                EmptyState(stringResource(R.string.child_too_young))
            } else {
                MilestoneRow(dwMonths, deworming.milestones, deworming.overdueMilestones)
            }
        }
    }
}

@Composable
private fun MilestoneRow(months: List<Int>, apiMilestones: List<MilestoneDto>, overdueMilestones: List<Int>) {
    Row(modifier = Modifier.horizontalScroll(rememberScrollState())) {
        months.forEach { month ->
            val apiMs = apiMilestones.find { it.month == month }
            val completed = apiMs?.given != null
            val isOverdue = overdueMilestones.contains(month)
            val chipColor = when { completed -> Green; isOverdue -> Red; else -> Grey }
            val borderClr = when { completed -> Green; isOverdue -> Red; else -> Color(0xFFD1D5DB) }
            val bgColor = when { completed -> Green.copy(alpha = 0.1f); else -> MaterialTheme.colorScheme.surface }

            androidx.compose.material3.Card(
                modifier = Modifier.padding(end = 6.dp),
                shape = CircleShape,
                colors = CardDefaults.cardColors(containerColor = bgColor),
                border = BorderStroke(1.dp, borderClr)
            ) {
                Row(modifier = Modifier.padding(horizontal = 10.dp, vertical = 6.dp), verticalAlignment = Alignment.CenterVertically) {
                    Text("$month", style = MaterialTheme.typography.bodySmall, fontWeight = FontWeight.Medium, color = chipColor)
                    Spacer(modifier = Modifier.width(3.dp))
                    Text(text = if (completed) "\u2713" else if (isOverdue) "!" else "\u25CB", color = chipColor, fontWeight = FontWeight.Bold, fontSize = 12.sp)
                }
            }
        }
    }
}

@Composable
private fun OverallProgressCard(overallPercent: Int, vaxPercent: Int, vitaminPercent: Int, dewormingPercent: Int, totalVisits: Int) {
    val progressColor = when { overallPercent >= 80 -> Green; overallPercent >= 50 -> Amber; else -> Red }

    ClinicalCard(modifier = Modifier.fillMaxWidth()) {
        Column(modifier = Modifier.padding(16.dp).fillMaxWidth(), horizontalAlignment = Alignment.CenterHorizontally) {
            Box(contentAlignment = Alignment.Center) {
                CircularProgressIndicator(
                    progress = { overallPercent / 100f },
                    modifier = Modifier.size(80.dp),
                    color = progressColor,
                    strokeWidth = 8.dp,
                    trackColor = progressColor.copy(alpha = 0.15f)
                )
                Column(horizontalAlignment = Alignment.CenterHorizontally) {
                    Text(text = "$overallPercent%", style = MaterialTheme.typography.headlineMedium, fontWeight = FontWeight.Bold, color = progressColor)
                }
            }
            Spacer(modifier = Modifier.height(4.dp))
            Text(text = stringResource(R.string.overall_progress), style = MaterialTheme.typography.labelLarge, fontWeight = FontWeight.Bold, color = Color(0xFF4B5563))

            Spacer(modifier = Modifier.height(16.dp))

            MiniProgressBar(stringResource(R.string.vaccinations), vaxPercent)
            Spacer(modifier = Modifier.height(6.dp))
            MiniProgressBar(stringResource(R.string.vitamin_a_short), vitaminPercent)
            Spacer(modifier = Modifier.height(6.dp))
            MiniProgressBar(stringResource(R.string.deworming_short), dewormingPercent)
            Spacer(modifier = Modifier.height(6.dp))

            Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
                Text(stringResource(R.string.growth_label), modifier = Modifier.width(80.dp), style = MaterialTheme.typography.bodySmall, color = Color(0xFF4B5563))
                Text(stringResource(R.string.visits_recorded, totalVisits), style = MaterialTheme.typography.bodySmall, fontWeight = FontWeight.Medium, color = Color(0xFF374151))
            }
        }
    }
}

@Composable
private fun MiniProgressBar(label: String, percent: Int) {
    val barColor = when { percent >= 80 -> Green; percent >= 50 -> Amber; else -> Red }
    Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
        Text("$label:", modifier = Modifier.width(80.dp), style = MaterialTheme.typography.bodySmall, color = Color(0xFF4B5563))
        LinearProgressIndicator(
            progress = { percent / 100f },
            modifier = Modifier.weight(1f).height(8.dp).padding(end = 8.dp),
            color = barColor,
            trackColor = barColor.copy(alpha = 0.15f),
        )
        Text("$percent%", style = MaterialTheme.typography.labelSmall, color = Color(0xFF6B7280))
    }
}

@Composable
private fun DownloadButtons(childId: Int, downloadingType: String?, onDownloadPdf: (type: String) -> Unit) {
    ClinicalCard(modifier = Modifier.fillMaxWidth()) {
        Column(modifier = Modifier.padding(16.dp)) {
            PdfDownloadButton(label = stringResource(R.string.download_summary_pdf), isDownloading = downloadingType == "summary", onClick = { onDownloadPdf("summary") })
            Spacer(modifier = Modifier.height(8.dp))
            PdfDownloadButton(label = stringResource(R.string.download_vaccinations_pdf), isDownloading = downloadingType == "vaccinations", onClick = { onDownloadPdf("vaccinations") })
            Spacer(modifier = Modifier.height(8.dp))
            PdfDownloadButton(label = stringResource(R.string.download_growth_pdf), isDownloading = downloadingType == "growth", onClick = { onDownloadPdf("growth") })
        }
    }
}

@Composable
private fun PdfDownloadButton(label: String, isDownloading: Boolean, onClick: () -> Unit) {
    Column {
        OutlinedButton(onClick = onClick, enabled = !isDownloading, modifier = Modifier.fillMaxWidth()) {
            Text(text = label)
        }
        if (isDownloading) {
            Spacer(modifier = Modifier.height(4.dp))
            LinearProgressIndicator(modifier = Modifier.fillMaxWidth())
        }
    }
}
