package com.dhrs.app.ui.screens

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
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
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Add
import androidx.compose.material.icons.filled.Cake
import androidx.compose.material.icons.filled.Celebration
import androidx.compose.material.icons.filled.DateRange
import androidx.compose.material.icons.filled.EmojiEvents
import androidx.compose.material.icons.filled.Insights
import androidx.compose.material.icons.filled.KeyboardArrowDown
import androidx.compose.material.icons.filled.KeyboardArrowUp
import androidx.compose.material.icons.filled.Shield
import androidx.compose.material.icons.filled.Star
import androidx.compose.material.icons.filled.Vaccines
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.DropdownMenuItem
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.ExposedDropdownMenuBox
import androidx.compose.material3.ExposedDropdownMenuDefaults
import androidx.compose.material3.FloatingActionButton
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalBottomSheet
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.Scaffold
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Tab
import androidx.compose.material3.TabRow
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.rememberModalBottomSheetState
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
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.dhrs.app.data.remote.dto.BadgeDto
import com.dhrs.app.data.remote.dto.DewormingRequest
import com.dhrs.app.data.remote.dto.DewormingSummaryDto
import com.dhrs.app.data.remote.dto.GrowthRecordRequest
import com.dhrs.app.data.remote.dto.GrowthSummaryDto
import com.dhrs.app.data.remote.dto.MilestoneDto
import com.dhrs.app.data.remote.dto.VaccinationRequest
import com.dhrs.app.data.remote.dto.VaccinationSummaryDto
import com.dhrs.app.data.remote.dto.VaccineScheduleEntryDto
import com.dhrs.app.data.remote.dto.VitaminRequest
import com.dhrs.app.data.remote.dto.VitaminSummaryDto
import com.dhrs.app.R
import com.dhrs.app.ui.theme.Border
import com.dhrs.app.ui.theme.ClinicalCard
import com.dhrs.app.ui.theme.DHRSAppBar
import com.dhrs.app.ui.theme.Danger
import com.dhrs.app.ui.theme.MedicalBlue
import com.dhrs.app.ui.theme.PrimaryButton
import com.dhrs.app.ui.theme.PrimaryDark
import com.dhrs.app.ui.theme.PrimaryTint
import com.dhrs.app.ui.theme.Secondary
import com.dhrs.app.ui.theme.SectionCard
import com.dhrs.app.ui.theme.StatusChip
import com.dhrs.app.ui.theme.StatusVariant
import com.dhrs.app.ui.theme.Success
import com.dhrs.app.ui.theme.TextMuted
import com.dhrs.app.ui.theme.TextPrimary
import com.dhrs.app.ui.theme.TextSecondary
import com.dhrs.app.ui.theme.Warning
import com.dhrs.app.ui.theme.White
import com.dhrs.app.ui.theme.WarningOrange
import com.dhrs.app.ui.viewmodel.ChildHealthCardViewModel
import kotlinx.coroutines.launch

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
    var showCelebration by remember { mutableStateOf(false) }

    val errorStr = stringResource(R.string.error)
    val recordSaved = stringResource(R.string.record_saved)

    LaunchedEffect(childId) {
        viewModel.loadSummary(childId)
    }

    LaunchedEffect(state.newlyAwardedBadges) {
        showCelebration = state.newlyAwardedBadges.isNotEmpty()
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
                    Icon(Icons.Default.Add, contentDescription = stringResource(R.string.new_record), tint = White)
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
                        Text(text = state.error!!, modifier = Modifier.padding(16.dp), color = Danger)
                    }
                }
            }
            else -> {
                val child = state.childInfo ?: return@Scaffold
                val summary = state.summary ?: return@Scaffold

                LazyColumn(
                    modifier = Modifier.fillMaxSize().padding(padding),
                    contentPadding = PaddingValues(16.dp),
                    verticalArrangement = Arrangement.spacedBy(12.dp)
                ) {
                    item { IdentityCard(child.name, child.dob, child.ageInMonths, child.gender, child.birthWeight) }
                    item { SectionCard(title = stringResource(R.string.section_badges)) { BadgesSection(state.badges) } }
                    item {
                        ExpandableSection(title = stringResource(R.string.section_attendance)) {
                            VisitLogTableCard(summary.growth)
                        }
                    }
                    item {
                        ExpandableSection(title = stringResource(R.string.section_vaccinations)) {
                            VaccinationChecklistCard(summary.vaccinations)
                        }
                    }
                    item {
                        ExpandableSection(title = stringResource(R.string.section_vitamin_deworming)) {
                            VitaminDewormingCard(summary.vitaminA, summary.deworming, child.ageInMonths)
                        }
                    }
                    item { SectionCard(title = stringResource(R.string.section_overall_progress)) { OverallProgressCard(summary.overallCompletionPercent, summary.vaccinations.vaccinationCompletionPercent, summary.vitaminA.vitaminCompletionPercent, summary.deworming.dewormingCompletionPercent, summary.growth.totalVisits) } }
                }
            }
        }
    }

    if (showCelebration && state.newlyAwardedBadges.isNotEmpty()) {
        val childName = state.childInfo?.name ?: ""
        val completed = state.newlyAwardedBadges.joinToString(", ") { it.name }
        AlertDialog(
            onDismissRequest = {
                showCelebration = false
                viewModel.clearNewlyAwardedBadges()
            },
            icon = {
                Icon(
                    imageVector = Icons.Filled.Celebration,
                    contentDescription = null,
                    tint = WarningOrange,
                    modifier = Modifier.size(36.dp)
                )
            },
            title = {
                Text(
                    text = stringResource(R.string.badge_celebrate_title),
                    style = MaterialTheme.typography.titleMedium,
                    fontWeight = FontWeight.Bold
                )
            },
            text = {
                Text(
                    text = stringResource(R.string.badge_celebrate_message, childName, completed),
                    style = MaterialTheme.typography.bodyMedium
                )
            },
            confirmButton = {
                TextButton(onClick = {
                    showCelebration = false
                    viewModel.clearNewlyAwardedBadges()
                }) {
                    Text(text = stringResource(R.string.ok), color = MedicalBlue, fontWeight = FontWeight.Bold)
                }
            }
        )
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
private fun ExpandableSection(
    title: String,
    defaultExpanded: Boolean = true,
    content: @Composable () -> Unit
) {
    var expanded by remember { mutableStateOf(defaultExpanded) }
    SectionCard(modifier = Modifier.fillMaxWidth()) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .clickable { expanded = !expanded }
                .padding(vertical = 4.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Text(
                text = title,
                style = MaterialTheme.typography.titleSmall,
                color = TextPrimary,
                modifier = Modifier.weight(1f)
            )
            Icon(
                imageVector = if (expanded) Icons.Filled.KeyboardArrowUp else Icons.Filled.KeyboardArrowDown,
                contentDescription = stringResource(if (expanded) R.string.collapse else R.string.expand),
                tint = TextSecondary,
                modifier = Modifier.size(20.dp)
            )
        }
        if (expanded) {
            Spacer(modifier = Modifier.height(8.dp))
            HorizontalDivider(thickness = 1.dp, color = Border)
            Spacer(modifier = Modifier.height(8.dp))
            content()
        }
    }
}

@Composable
private fun IdentityCard(name: String, dob: String, ageInMonths: Int, gender: String, birthWeight: Double?) {
    ClinicalCard(modifier = Modifier.fillMaxWidth()) {
        Column(modifier = Modifier.padding(16.dp).fillMaxWidth()) {
            Row(verticalAlignment = Alignment.CenterVertically) {
                Box(
                    modifier = Modifier
                        .size(48.dp)
                        .clip(CircleShape)
                        .background(PrimaryTint),
                    contentAlignment = Alignment.Center
                ) {
                    Text(
                        text = name.trim().split("\\s+".toRegex()).take(2).joinToString("") { it.firstOrNull()?.toString() ?: "" }.uppercase(),
                        color = PrimaryDark,
                        style = MaterialTheme.typography.titleMedium,
                        fontWeight = FontWeight.SemiBold
                    )
                }
                Spacer(modifier = Modifier.width(12.dp))
                Column(modifier = Modifier.weight(1f)) {
                    Text(
                        text = stringResource(R.string.child_clinic_card).uppercase(),
                        style = MaterialTheme.typography.titleMedium,
                        fontWeight = FontWeight.Bold,
                        color = TextPrimary
                    )
                    Text(
                        text = name,
                        style = MaterialTheme.typography.bodyMedium,
                        fontWeight = FontWeight.Medium,
                        color = TextSecondary
                    )
                }
            }
            Spacer(modifier = Modifier.height(12.dp))
            Column(modifier = Modifier.fillMaxWidth()) {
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
        Text(text = label, modifier = Modifier.width(140.dp), style = MaterialTheme.typography.bodySmall, color = TextSecondary)
        Text(text = value, style = MaterialTheme.typography.bodySmall, fontWeight = FontWeight.Medium)
    }
}

@Composable
private fun BadgesSection(badges: List<BadgeDto>) {
    if (badges.isEmpty()) {
        EmptyState(stringResource(R.string.no_badges_yet))
    } else {
        LazyRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            items(badges, key = { it.id }) { badge ->
                BadgePill(badge)
            }
        }
    }
}

@Composable
private fun BadgePill(badge: BadgeDto) {
    val tint = badgePillColor(badge.icon)
    Box(
        modifier = Modifier
            .clip(RoundedCornerShape(8.dp))
            .background(PrimaryTint)
    ) {
        Row(
            modifier = Modifier.padding(horizontal = 10.dp, vertical = 6.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Icon(
                imageVector = badgeIcon(badge.icon),
                contentDescription = null,
                tint = tint,
                modifier = Modifier.size(16.dp)
            )
            Spacer(modifier = Modifier.width(6.dp))
            Text(
                text = badge.name,
                style = MaterialTheme.typography.labelSmall,
                fontWeight = FontWeight.Medium,
                color = tint,
                maxLines = 1
            )
        }
    }
}

private fun badgePillColor(icon: String?): Color = when (icon) {
    "syringe" -> Success
    "progress" -> MedicalBlue
    "shield" -> Secondary
    "calendar" -> MedicalBlue
    "star" -> Warning
    "cake" -> Secondary
    "celebration" -> Warning
    else -> TextMuted
}

private fun badgeIcon(key: String?): ImageVector = when (key) {
    "syringe" -> Icons.Filled.Vaccines
    "progress" -> Icons.Filled.Insights
    "shield" -> Icons.Filled.Shield
    "calendar" -> Icons.Filled.DateRange
    "star" -> Icons.Filled.Star
    "cake" -> Icons.Filled.Cake
    "celebration" -> Icons.Filled.Celebration
    else -> Icons.Filled.EmojiEvents
}

@Composable
private fun VisitLogTableCard(growth: GrowthSummaryDto) {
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
                    val sColor = when (visit.status) { "nzuri" -> Success; "hafifu" -> Warning; "mbaya" -> Danger; else -> TextMuted }
                    val sLabel = when (visit.status) { "nzuri" -> stringResource(R.string.good); "hafifu" -> stringResource(R.string.fair); "mbaya" -> stringResource(R.string.poor); else -> visit.status?.uppercase() ?: "\u2014" }
                    Text(sLabel, modifier = Modifier.width(100.dp), style = MaterialTheme.typography.labelSmall, fontWeight = FontWeight.Bold, color = sColor, textAlign = TextAlign.Center)
                    Text("\u2014", modifier = Modifier.width(80.dp), style = MaterialTheme.typography.bodySmall, color = TextMuted, textAlign = TextAlign.Center)
                }
            }
        }
        Spacer(modifier = Modifier.height(8.dp))
        Text(stringResource(R.string.total_visits, growth.totalVisits), style = MaterialTheme.typography.bodySmall, color = TextSecondary)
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
    if (summary.schedule.isEmpty()) {
        EmptyState(stringResource(R.string.no_vaccination_records))
    } else {
        Column {
            summary.schedule.forEachIndexed { index, vax ->
                VaccineGroupHeader(vax)
                for (dose in 1..vax.dosesExpected) {
                    DoseRow(vax, dose, isLast = dose == vax.dosesExpected)
                }
                if (index != summary.schedule.lastIndex) {
                    Spacer(modifier = Modifier.height(8.dp))
                    HorizontalDivider(thickness = 1.dp, color = Border)
                    Spacer(modifier = Modifier.height(8.dp))
                }
            }
        }

        Spacer(modifier = Modifier.height(12.dp))
        HorizontalDivider(thickness = 1.dp, color = Border)
        Spacer(modifier = Modifier.height(12.dp))
        Text(
            text = stringResource(R.string.doses_count, summary.totalDosesGiven, summary.totalDosesExpected, summary.vaccinationCompletionPercent),
            style = MaterialTheme.typography.bodySmall,
            fontWeight = FontWeight.Medium,
            color = TextSecondary
        )
    }
}

@Composable
private fun VaccineGroupHeader(vax: VaccineScheduleEntryDto) {
    val (chipLabel, chipVariant) = when {
        vax.isComplete -> stringResource(R.string.status_completed) to StatusVariant.Success
        vax.overdue -> stringResource(R.string.status_overdue) to StatusVariant.Danger
        else -> stringResource(R.string.status_pending) to StatusVariant.Pending
    }
    Row(modifier = Modifier.fillMaxWidth().padding(bottom = 4.dp), verticalAlignment = Alignment.CenterVertically) {
        Text(
            text = vaccineDescription(vax.vaccineName),
            style = MaterialTheme.typography.bodyMedium,
            fontWeight = FontWeight.SemiBold,
            color = TextPrimary,
            modifier = Modifier.weight(1f)
        )
        StatusChip(label = chipLabel, variant = chipVariant)
    }
}

@Composable
private fun DoseRow(vax: VaccineScheduleEntryDto, doseNumber: Int, isLast: Boolean) {
    val given = doseNumber <= vax.dosesGiven
    val isNext = doseNumber == vax.dosesGiven + 1
    val isOverdue = isNext && vax.overdue

    val (chipLabel, chipVariant) = when {
        given -> stringResource(R.string.status_completed) to StatusVariant.Success
        isOverdue -> stringResource(R.string.status_overdue) to StatusVariant.Danger
        isNext -> stringResource(R.string.due) to StatusVariant.Warning
        else -> stringResource(R.string.status_pending) to StatusVariant.Pending
    }
    val subtitle = when {
        given && doseNumber == vax.dosesGiven && !vax.lastGivenDate.isNullOrBlank() ->
            stringResource(R.string.given_on, vax.lastGivenDate.take(10))
        isNext && !vax.nextDueDate.isNullOrBlank() ->
            stringResource(R.string.due_on, vax.nextDueDate.take(10))
        else -> null
    }
    val rawDoseLabel = doseLabel(vax.vaccineName, doseNumber)
    val doseText = if (rawDoseLabel.isNotEmpty()) rawDoseLabel else stringResource(R.string.dose_n, doseNumber)

    Row(modifier = Modifier.fillMaxWidth().padding(vertical = 8.dp), verticalAlignment = Alignment.CenterVertically) {
        Column(modifier = Modifier.weight(1f)) {
            Text(
                text = doseText,
                style = MaterialTheme.typography.bodyMedium,
                fontWeight = FontWeight.Medium,
                color = TextPrimary
            )
            subtitle?.let {
                Spacer(modifier = Modifier.height(2.dp))
                Text(
                    text = it,
                    style = MaterialTheme.typography.bodySmall,
                    color = TextSecondary
                )
            }
        }
        StatusChip(label = chipLabel, variant = chipVariant)
    }
    if (!isLast) {
        HorizontalDivider(thickness = 1.dp, color = Border)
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
            color = TextMuted,
            textAlign = TextAlign.Center
        )
    }
}

@Composable
private fun VitaminDewormingCard(vitamin: VitaminSummaryDto, deworming: DewormingSummaryDto, childAgeMonths: Int) {
    Column {
        Text(stringResource(R.string.vitamin_a_label), style = MaterialTheme.typography.labelSmall, fontWeight = FontWeight.Medium, color = TextSecondary)
        Spacer(modifier = Modifier.height(4.dp))
        val vaMonths = listOf(6, 12, 18, 24, 30, 36, 42, 48, 54).filter { it <= childAgeMonths }
        if (vaMonths.isEmpty()) {
            EmptyState(stringResource(R.string.child_too_young))
        } else {
            MilestoneRow(vaMonths, vitamin.milestones, vitamin.overdueMilestones)
        }

        Spacer(modifier = Modifier.height(12.dp))
        HorizontalDivider(thickness = 1.dp, color = Border)
        Spacer(modifier = Modifier.height(12.dp))

        Text(stringResource(R.string.deworming_label), style = MaterialTheme.typography.labelSmall, fontWeight = FontWeight.Medium, color = TextSecondary)
        Spacer(modifier = Modifier.height(4.dp))
        val dwMonths = listOf(12, 18, 24, 30, 36, 42, 48, 54).filter { it <= childAgeMonths }
        if (dwMonths.isEmpty()) {
            EmptyState(stringResource(R.string.child_too_young))
        } else {
            MilestoneRow(dwMonths, deworming.milestones, deworming.overdueMilestones)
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
            val chipColor = when { completed -> Success; isOverdue -> Danger; else -> TextMuted }
            val borderClr = when { completed -> Success; isOverdue -> Danger; else -> Border }
            val bgColor = when { completed -> PrimaryTint; else -> White }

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
    val progressColor = when { overallPercent >= 80 -> Success; overallPercent >= 50 -> Warning; else -> Danger }

    Column(modifier = Modifier.fillMaxWidth(), horizontalAlignment = Alignment.CenterHorizontally) {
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
        Text(text = stringResource(R.string.overall_progress), style = MaterialTheme.typography.labelLarge, fontWeight = FontWeight.Bold, color = TextSecondary)

        Spacer(modifier = Modifier.height(16.dp))

        MiniProgressBar(stringResource(R.string.vaccinations), vaxPercent)
        Spacer(modifier = Modifier.height(6.dp))
        MiniProgressBar(stringResource(R.string.vitamin_a_short), vitaminPercent)
        Spacer(modifier = Modifier.height(6.dp))
        MiniProgressBar(stringResource(R.string.deworming_short), dewormingPercent)
        Spacer(modifier = Modifier.height(6.dp))

        Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
            Text(stringResource(R.string.growth_label), modifier = Modifier.width(80.dp), style = MaterialTheme.typography.bodySmall, color = TextSecondary)
            Text(stringResource(R.string.visits_recorded, totalVisits), style = MaterialTheme.typography.bodySmall, fontWeight = FontWeight.Medium, color = TextPrimary)
        }
    }
}

@Composable
private fun MiniProgressBar(label: String, percent: Int) {
    val barColor = when { percent >= 80 -> Success; percent >= 50 -> Warning; else -> Danger }
    Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
        Text("$label:", modifier = Modifier.width(80.dp), style = MaterialTheme.typography.bodySmall, color = TextSecondary)
        LinearProgressIndicator(
            progress = { percent / 100f },
            modifier = Modifier.weight(1f).height(8.dp).padding(end = 8.dp),
            color = barColor,
            trackColor = barColor.copy(alpha = 0.15f),
        )
        Text("$percent%", style = MaterialTheme.typography.labelSmall, color = TextMuted)
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun ChildDataEntrySheet(
    childId: Int,
    schedule: List<VaccineScheduleEntryDto>,
    childAgeMonths: Int,
    viewModel: ChildHealthCardViewModel,
    onDismiss: () -> Unit
) {
    val sheetState = rememberModalBottomSheetState(skipPartiallyExpanded = true)
    val state by viewModel.uiState.collectAsState()
    var tabIndex by remember { mutableStateOf(0) }
    val tabs = listOf(
        stringResource(R.string.vaccination_tab),
        stringResource(R.string.growth_tab),
        stringResource(R.string.vitamin_tab),
        stringResource(R.string.deworming_tab)
    )

    LaunchedEffect(state.saveSuccess) {
        if (state.saveSuccess != null) onDismiss()
    }

    ModalBottomSheet(onDismissRequest = onDismiss, sheetState = sheetState) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .padding(horizontal = 16.dp)
                .padding(bottom = 32.dp)
        ) {
            Text(
                text = stringResource(R.string.new_record_title),
                style = MaterialTheme.typography.titleLarge,
                color = TextPrimary
            )
            Spacer(modifier = Modifier.height(12.dp))
            TabRow(selectedTabIndex = tabIndex) {
                tabs.forEachIndexed { index, title ->
                    Tab(
                        selected = tabIndex == index,
                        onClick = { tabIndex = index },
                        text = { Text(title) }
                    )
                }
            }
            Spacer(modifier = Modifier.height(16.dp))

            when (tabIndex) {
                0 -> VaccinationForm(schedule = schedule, isSaving = state.isSaving) { request ->
                    viewModel.createVaccination(childId, request)
                }
                1 -> GrowthForm(isSaving = state.isSaving) { request ->
                    viewModel.createGrowthRecord(childId, request)
                }
                2 -> VitaminForm(childAgeMonths = childAgeMonths, isSaving = state.isSaving) { request ->
                    viewModel.createVitaminRecord(childId, request)
                }
                3 -> DewormingForm(childAgeMonths = childAgeMonths, isSaving = state.isSaving) { request ->
                    viewModel.createDewormingRecord(childId, request)
                }
            }

            state.saveError?.let { error ->
                Spacer(modifier = Modifier.height(12.dp))
                Text(
                    text = error,
                    style = MaterialTheme.typography.bodySmall,
                    color = Danger
                )
            }
        }
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun VaccinationForm(
    schedule: List<VaccineScheduleEntryDto>,
    isSaving: Boolean,
    onSubmit: (VaccinationRequest) -> Unit
) {
    var vaccineName by remember { mutableStateOf(schedule.firstOrNull()?.vaccineName ?: "") }
    var vaccineExpanded by remember { mutableStateOf(false) }
    var doseNumber by remember { mutableStateOf(1) }
    var doseExpanded by remember { mutableStateOf(false) }
    var dateGiven by remember { mutableStateOf("") }
    var notes by remember { mutableStateOf("") }

    val selected = schedule.find { it.vaccineName == vaccineName }
    Column {
        ExposedDropdownMenuBox(
            expanded = vaccineExpanded,
            onExpandedChange = { vaccineExpanded = !vaccineExpanded }
        ) {
            OutlinedTextField(
                value = vaccineName,
                onValueChange = {},
                readOnly = true,
                label = { Text(stringResource(R.string.select_vaccine)) },
                trailingIcon = { ExposedDropdownMenuDefaults.TrailingIcon(expanded = vaccineExpanded) },
                modifier = Modifier.fillMaxWidth().menuAnchor()
            )
            ExposedDropdownMenu(
                expanded = vaccineExpanded,
                onDismissRequest = { vaccineExpanded = false }
            ) {
                schedule.forEach { vax ->
                    DropdownMenuItem(
                        text = { Text(vaccineDescription(vax.vaccineName)) },
                        onClick = {
                            vaccineName = vax.vaccineName
                            doseNumber = 1
                            vaccineExpanded = false
                        }
                    )
                }
            }
        }

        Spacer(modifier = Modifier.height(8.dp))

        ExposedDropdownMenuBox(
            expanded = doseExpanded,
            onExpandedChange = { doseExpanded = !doseExpanded }
        ) {
            OutlinedTextField(
                value = doseNumber.toString(),
                onValueChange = {},
                readOnly = true,
                label = { Text(stringResource(R.string.dose_number)) },
                trailingIcon = { ExposedDropdownMenuDefaults.TrailingIcon(expanded = doseExpanded) },
                modifier = Modifier.fillMaxWidth().menuAnchor()
            )
            ExposedDropdownMenu(
                expanded = doseExpanded,
                onDismissRequest = { doseExpanded = false }
            ) {
                (1..(selected?.dosesExpected ?: 1)).forEach { dose ->
                    DropdownMenuItem(
                        text = { Text(doseNumberLabel(selected?.vaccineName, dose)) },
                        onClick = {
                            doseNumber = dose
                            doseExpanded = false
                        }
                    )
                }
            }
        }

        Spacer(modifier = Modifier.height(8.dp))

        OutlinedTextField(
            value = dateGiven,
            onValueChange = { dateGiven = it },
            label = { Text(stringResource(R.string.date_given)) },
            placeholder = { Text(stringResource(R.string.date_format_hint)) },
            modifier = Modifier.fillMaxWidth()
        )
        Spacer(modifier = Modifier.height(8.dp))
        OutlinedTextField(
            value = notes,
            onValueChange = { notes = it },
            label = { Text(stringResource(R.string.notes_optional)) },
            modifier = Modifier.fillMaxWidth(),
            maxLines = 3
        )
        Spacer(modifier = Modifier.height(16.dp))
        PrimaryButton(
            onClick = {
                if (vaccineName.isNotBlank() && dateGiven.isNotBlank()) {
                    onSubmit(
                        VaccinationRequest(
                            vaccineName = vaccineName,
                            doseNumber = doseNumber,
                            dateGiven = dateGiven,
                            notes = notes.ifBlank { null }
                        )
                    )
                }
            },
            text = stringResource(R.string.save_vaccination),
            enabled = vaccineName.isNotBlank() && dateGiven.isNotBlank() && !isSaving
        )
    }
}

private fun doseNumberLabel(vaccineName: String?, dose: Int): String {
    val raw = vaccineName?.let { doseLabel(it, dose) } ?: ""
    return if (raw.isNotEmpty()) raw else "$dose"
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun GrowthForm(
    isSaving: Boolean,
    onSubmit: (GrowthRecordRequest) -> Unit
) {
    var visitDate by remember { mutableStateOf("") }
    var weightKg by remember { mutableStateOf("") }
    var heightCm by remember { mutableStateOf("") }
    var status by remember { mutableStateOf("nzuri") }
    var statusExpanded by remember { mutableStateOf(false) }
    var returnDate by remember { mutableStateOf("") }
    var notes by remember { mutableStateOf("") }

    val statusOptions = listOf(
        "nzuri" to stringResource(R.string.status_nzuri),
        "hafifu" to stringResource(R.string.status_hafifu),
        "mbaya" to stringResource(R.string.status_mbaya)
    )

    Column {
        OutlinedTextField(
            value = visitDate,
            onValueChange = { visitDate = it },
            label = { Text(stringResource(R.string.date)) },
            placeholder = { Text(stringResource(R.string.visit_date_format_hint)) },
            modifier = Modifier.fillMaxWidth()
        )
        Spacer(modifier = Modifier.height(8.dp))
        OutlinedTextField(
            value = weightKg,
            onValueChange = { weightKg = it },
            label = { Text(stringResource(R.string.weight_kg)) },
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Decimal),
            modifier = Modifier.fillMaxWidth()
        )
        Spacer(modifier = Modifier.height(8.dp))
        OutlinedTextField(
            value = heightCm,
            onValueChange = { heightCm = it },
            label = { Text(stringResource(R.string.height_optional)) },
            keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Decimal),
            modifier = Modifier.fillMaxWidth()
        )
        Spacer(modifier = Modifier.height(8.dp))
        ExposedDropdownMenuBox(
            expanded = statusExpanded,
            onExpandedChange = { statusExpanded = !statusExpanded }
        ) {
            OutlinedTextField(
                value = statusOptions.first { it.first == status }.second,
                onValueChange = {},
                readOnly = true,
                label = { Text(stringResource(R.string.growth_status_label)) },
                trailingIcon = { ExposedDropdownMenuDefaults.TrailingIcon(expanded = statusExpanded) },
                modifier = Modifier.fillMaxWidth().menuAnchor()
            )
            ExposedDropdownMenu(
                expanded = statusExpanded,
                onDismissRequest = { statusExpanded = false }
            ) {
                statusOptions.forEach { (value, label) ->
                    DropdownMenuItem(
                        text = { Text(label) },
                        onClick = {
                            status = value
                            statusExpanded = false
                        }
                    )
                }
            }
        }
        Spacer(modifier = Modifier.height(8.dp))
        OutlinedTextField(
            value = returnDate,
            onValueChange = { returnDate = it },
            label = { Text(stringResource(R.string.return_date)) },
            placeholder = { Text(stringResource(R.string.return_date_format_hint)) },
            modifier = Modifier.fillMaxWidth()
        )
        Spacer(modifier = Modifier.height(8.dp))
        OutlinedTextField(
            value = notes,
            onValueChange = { notes = it },
            label = { Text(stringResource(R.string.notes_optional)) },
            modifier = Modifier.fillMaxWidth(),
            maxLines = 3
        )
        Spacer(modifier = Modifier.height(16.dp))
        PrimaryButton(
            onClick = {
                val weight = weightKg.toDoubleOrNull()
                if (visitDate.isNotBlank() && weight != null) {
                    onSubmit(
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
            text = stringResource(R.string.save_growth),
            enabled = visitDate.isNotBlank() && weightKg.toDoubleOrNull() != null && !isSaving
        )
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun VitaminForm(
    childAgeMonths: Int,
    isSaving: Boolean,
    onSubmit: (VitaminRequest) -> Unit
) {
    val months = listOf(6, 12, 18, 24, 30, 36, 42, 48, 54).filter { it <= childAgeMonths }
    var month by remember { mutableStateOf(months.firstOrNull() ?: 6) }
    var monthExpanded by remember { mutableStateOf(false) }
    var dateGiven by remember { mutableStateOf("") }

    Column {
        ExposedDropdownMenuBox(
            expanded = monthExpanded,
            onExpandedChange = { monthExpanded = !monthExpanded }
        ) {
            OutlinedTextField(
                value = stringResource(R.string.age_months_value, month),
                onValueChange = {},
                readOnly = true,
                label = { Text(stringResource(R.string.select_month)) },
                trailingIcon = { ExposedDropdownMenuDefaults.TrailingIcon(expanded = monthExpanded) },
                modifier = Modifier.fillMaxWidth().menuAnchor()
            )
            ExposedDropdownMenu(
                expanded = monthExpanded,
                onDismissRequest = { monthExpanded = false }
            ) {
                months.forEach { m ->
                    DropdownMenuItem(
                        text = { Text(stringResource(R.string.age_months_value, m)) },
                        onClick = {
                            month = m
                            monthExpanded = false
                        }
                    )
                }
            }
        }
        Spacer(modifier = Modifier.height(8.dp))
        OutlinedTextField(
            value = dateGiven,
            onValueChange = { dateGiven = it },
            label = { Text(stringResource(R.string.date_given)) },
            placeholder = { Text(stringResource(R.string.date_format_hint)) },
            modifier = Modifier.fillMaxWidth()
        )
        Spacer(modifier = Modifier.height(16.dp))
        PrimaryButton(
            onClick = {
                if (dateGiven.isNotBlank()) {
                    onSubmit(VitaminRequest(dateGiven = dateGiven, month = month))
                }
            },
            text = stringResource(R.string.save_vitamin),
            enabled = dateGiven.isNotBlank() && !isSaving
        )
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun DewormingForm(
    childAgeMonths: Int,
    isSaving: Boolean,
    onSubmit: (DewormingRequest) -> Unit
) {
    val months = listOf(12, 18, 24, 30, 36, 42, 48, 54).filter { it <= childAgeMonths }
    var month by remember { mutableStateOf(months.firstOrNull() ?: 12) }
    var monthExpanded by remember { mutableStateOf(false) }
    var dateGiven by remember { mutableStateOf("") }
    var drugUsed by remember { mutableStateOf("") }

    Column {
        ExposedDropdownMenuBox(
            expanded = monthExpanded,
            onExpandedChange = { monthExpanded = !monthExpanded }
        ) {
            OutlinedTextField(
                value = stringResource(R.string.age_months_value, month),
                onValueChange = {},
                readOnly = true,
                label = { Text(stringResource(R.string.select_month)) },
                trailingIcon = { ExposedDropdownMenuDefaults.TrailingIcon(expanded = monthExpanded) },
                modifier = Modifier.fillMaxWidth().menuAnchor()
            )
            ExposedDropdownMenu(
                expanded = monthExpanded,
                onDismissRequest = { monthExpanded = false }
            ) {
                months.forEach { m ->
                    DropdownMenuItem(
                        text = { Text(stringResource(R.string.age_months_value, m)) },
                        onClick = {
                            month = m
                            monthExpanded = false
                        }
                    )
                }
            }
        }
        Spacer(modifier = Modifier.height(8.dp))
        OutlinedTextField(
            value = dateGiven,
            onValueChange = { dateGiven = it },
            label = { Text(stringResource(R.string.date_given)) },
            placeholder = { Text(stringResource(R.string.date_format_hint)) },
            modifier = Modifier.fillMaxWidth()
        )
        Spacer(modifier = Modifier.height(8.dp))
        OutlinedTextField(
            value = drugUsed,
            onValueChange = { drugUsed = it },
            label = { Text(stringResource(R.string.drug_used_optional)) },
            modifier = Modifier.fillMaxWidth()
        )
        Spacer(modifier = Modifier.height(16.dp))
        PrimaryButton(
            onClick = {
                if (dateGiven.isNotBlank()) {
                    onSubmit(
                        DewormingRequest(
                            dateGiven = dateGiven,
                            month = month,
                            drugUsed = drugUsed.ifBlank { null }
                        )
                    )
                }
            },
            text = stringResource(R.string.save_deworming),
            enabled = dateGiven.isNotBlank() && !isSaving
        )
    }
}