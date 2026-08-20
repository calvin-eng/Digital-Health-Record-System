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
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Cake
import androidx.compose.material.icons.filled.Celebration
import androidx.compose.material.icons.filled.DateRange
import androidx.compose.material.icons.filled.EmojiEvents
import androidx.compose.material.icons.filled.Insights
import androidx.compose.material.icons.filled.Shield
import androidx.compose.material.icons.filled.Star
import androidx.compose.material.icons.filled.Vaccines
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.LinearProgressIndicator
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Scaffold
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.dhrs.app.data.remote.dto.BadgeDto
import com.dhrs.app.data.remote.dto.DewormingSummaryDto
import com.dhrs.app.data.remote.dto.GrowthSummaryDto
import com.dhrs.app.data.remote.dto.MilestoneDto
import com.dhrs.app.data.remote.dto.VaccinationSummaryDto
import com.dhrs.app.data.remote.dto.VaccineScheduleEntryDto
import com.dhrs.app.data.remote.dto.VitaminSummaryDto
import com.dhrs.app.R
import com.dhrs.app.ui.theme.ClinicalCard
import com.dhrs.app.ui.theme.DHRSAppBar
import com.dhrs.app.ui.theme.Danger
import com.dhrs.app.ui.theme.ExpandableSection
import com.dhrs.app.ui.theme.MedicalBlue
import com.dhrs.app.ui.theme.PrimaryDark
import com.dhrs.app.ui.theme.PrimaryTint
import com.dhrs.app.ui.theme.Secondary
import com.dhrs.app.ui.theme.SectionCard
import com.dhrs.app.ui.theme.StatusChip
import com.dhrs.app.ui.theme.StatusVariant
import com.dhrs.app.ui.theme.Success
import com.dhrs.app.ui.theme.TierMedallionBadge
import com.dhrs.app.ui.theme.Warning
import com.dhrs.app.ui.theme.WarningOrange
import com.dhrs.app.ui.common.localizedGender
import com.dhrs.app.ui.theme.badgeTierLabelRes
import com.dhrs.app.ui.viewmodel.ChildHealthCardViewModel

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ChildHealthCardScreen(
    childId: Int,
    onBack: () -> Unit,
    onLoggedOut: () -> Unit,
    viewModel: ChildHealthCardViewModel = viewModel(),
    currentLanguage: String = "en",
    onToggleLanguage: () -> Unit = {}
) {
    val state by viewModel.uiState.collectAsState()
    var showCelebration by remember { mutableStateOf(false) }

    LaunchedEffect(childId) {
        viewModel.loadSummary(childId)
    }

    LaunchedEffect(state.newlyAwardedBadges) {
        showCelebration = state.newlyAwardedBadges.isNotEmpty()
    }

    if (state.isLoggedOut) {
        onLoggedOut()
        return
    }

    Scaffold(
        topBar = {
            DHRSAppBar(title = stringResource(R.string.child_health_card), onBack = onBack, currentLanguage = currentLanguage, onToggleLanguage = onToggleLanguage)
        }
    ) { padding ->
        when {
            state.isLoading -> {
                Box(modifier = Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) {
                    CircularProgressIndicator()
                }
            }
            state.errorRes != null -> {
                Box(modifier = Modifier.fillMaxSize().padding(padding), contentAlignment = Alignment.Center) {
                    ClinicalCard {
                        Text(text = stringResource(state.errorRes!!), modifier = Modifier.padding(16.dp), color = Danger)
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
                    summary.attendanceTier?.let { tier ->
                        item {
                            TierMedallionBadge(
                                tier = tier,
                                stars = summary.attendanceStars ?: 0,
                                title = stringResource(badgeTierLabelRes(tier)),
                                subtitle = stringResource(R.string.badge_child_attendance_subtitle, summary.attendanceRate ?: 0)
                            )
                        }
                    }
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
                    item {
                        SectionCard(title = stringResource(R.string.section_overall_progress)) {
                            OverallProgressCard(
                                overallPercent = summary.overallCompletionPercent,
                                vaxPercent = summary.vaccinations.vaccinationCompletionPercent,
                                vitaminPercent = summary.vitaminA.vitaminCompletionPercent,
                                vitaminDueCount = summary.vitaminA.milestonesDue,
                                dewormingPercent = summary.deworming.dewormingCompletionPercent,
                                dewormingDueCount = summary.deworming.milestonesDue,
                                totalVisits = summary.growth.totalVisits
                            )
                        }
                    }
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
                        color = MaterialTheme.colorScheme.onSurface
                    )
                    Text(
                        text = name,
                        style = MaterialTheme.typography.bodyMedium,
                        fontWeight = FontWeight.Medium,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }
            Spacer(modifier = Modifier.height(12.dp))
            Column(modifier = Modifier.fillMaxWidth()) {
                InfoRow(stringResource(R.string.dob), dob.take(10))
                InfoRow(stringResource(R.string.age), stringResource(R.string.age_months_value, ageInMonths))
                InfoRow(stringResource(R.string.gender), localizedGender(gender))
                InfoRow(stringResource(R.string.birth_weight), birthWeight?.let { stringResource(R.string.weight_value, it) } ?: "\u2014")
            }
        }
    }
}

@Composable
private fun InfoRow(label: String, value: String) {
    Row(modifier = Modifier.fillMaxWidth().padding(vertical = 2.dp)) {
        Text(text = label, modifier = Modifier.width(140.dp), style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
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

@Composable
private fun badgePillColor(icon: String?): Color = when (icon) {
    "syringe" -> Success
    "progress" -> MedicalBlue
    "shield" -> Secondary
    "calendar" -> MedicalBlue
    "star" -> Warning
    "cake" -> Secondary
    "celebration" -> Warning
    else -> MaterialTheme.colorScheme.onSurfaceVariant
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
                    val sColor = when (visit.status) { "nzuri" -> Success; "hafifu" -> Warning; "mbaya" -> Danger; else -> MaterialTheme.colorScheme.onSurfaceVariant }
                    val sLabel = when (visit.status) { "nzuri" -> stringResource(R.string.good); "hafifu" -> stringResource(R.string.fair); "mbaya" -> stringResource(R.string.poor); else -> visit.status?.uppercase() ?: "\u2014" }
                    Text(sLabel, modifier = Modifier.width(100.dp), style = MaterialTheme.typography.labelSmall, fontWeight = FontWeight.Bold, color = sColor, textAlign = TextAlign.Center)
                    Text(visit.returnDate?.take(10) ?: "\u2014", modifier = Modifier.width(80.dp), style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant, textAlign = TextAlign.Center)
                }
            }
        }
        Spacer(modifier = Modifier.height(8.dp))
        Text(stringResource(R.string.total_visits, growth.totalVisits), style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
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
                    HorizontalDivider(thickness = 1.dp, color = MaterialTheme.colorScheme.outlineVariant)
                    Spacer(modifier = Modifier.height(8.dp))
                }
            }
        }

        Spacer(modifier = Modifier.height(12.dp))
        HorizontalDivider(thickness = 1.dp, color = MaterialTheme.colorScheme.outlineVariant)
        Spacer(modifier = Modifier.height(12.dp))
        Text(
            text = stringResource(R.string.doses_count, summary.totalDosesGiven, summary.totalDosesExpected, summary.vaccinationCompletionPercent),
            style = MaterialTheme.typography.bodySmall,
            fontWeight = FontWeight.Medium,
            color = MaterialTheme.colorScheme.onSurfaceVariant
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
            color = MaterialTheme.colorScheme.onSurface,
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
                color = MaterialTheme.colorScheme.onSurface
            )
            subtitle?.let {
                Spacer(modifier = Modifier.height(2.dp))
                Text(
                    text = it,
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        }
        StatusChip(label = chipLabel, variant = chipVariant)
    }
    if (!isLast) {
        HorizontalDivider(thickness = 1.dp, color = MaterialTheme.colorScheme.outlineVariant)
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
            color = MaterialTheme.colorScheme.onSurfaceVariant,
            textAlign = TextAlign.Center
        )
    }
}

@Composable
private fun VitaminDewormingCard(vitamin: VitaminSummaryDto, deworming: DewormingSummaryDto, childAgeMonths: Int) {
    Column {
        Text(stringResource(R.string.vitamin_a_label), style = MaterialTheme.typography.labelSmall, fontWeight = FontWeight.Medium, color = MaterialTheme.colorScheme.onSurfaceVariant)
        Spacer(modifier = Modifier.height(4.dp))
        val vaMonths = listOf(6, 12, 18, 24, 30, 36, 42, 48, 54).filter { it <= childAgeMonths }
        if (vaMonths.isEmpty()) {
            EmptyState(stringResource(R.string.child_too_young))
        } else {
            MilestoneRow(vaMonths, vitamin.milestones, vitamin.overdueMilestones)
        }

        Spacer(modifier = Modifier.height(12.dp))
        HorizontalDivider(thickness = 1.dp, color = MaterialTheme.colorScheme.outlineVariant)
        Spacer(modifier = Modifier.height(12.dp))

        Text(stringResource(R.string.deworming_label), style = MaterialTheme.typography.labelSmall, fontWeight = FontWeight.Medium, color = MaterialTheme.colorScheme.onSurfaceVariant)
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
            val chipColor = when { completed -> Success; isOverdue -> Danger; else -> MaterialTheme.colorScheme.onSurfaceVariant }
            val borderClr = when { completed -> Success; isOverdue -> Danger; else -> MaterialTheme.colorScheme.outlineVariant }
            val bgColor = when { completed -> PrimaryTint; else -> MaterialTheme.colorScheme.surface }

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
private fun OverallProgressCard(
    overallPercent: Int,
    vaxPercent: Int,
    vitaminPercent: Int,
    vitaminDueCount: Int,
    dewormingPercent: Int,
    dewormingDueCount: Int,
    totalVisits: Int
) {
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
        Text(text = stringResource(R.string.overall_progress), style = MaterialTheme.typography.labelLarge, fontWeight = FontWeight.Bold, color = MaterialTheme.colorScheme.onSurfaceVariant)

        Spacer(modifier = Modifier.height(16.dp))

        MiniProgressBar(stringResource(R.string.vaccinations), vaxPercent, applicable = true)
        Spacer(modifier = Modifier.height(6.dp))
        MiniProgressBar(
            stringResource(R.string.vitamin_a_short),
            vitaminPercent,
            applicable = vitaminDueCount > 0
        )
        Spacer(modifier = Modifier.height(6.dp))
        MiniProgressBar(
            stringResource(R.string.deworming_short),
            dewormingPercent,
            applicable = dewormingDueCount > 0
        )
        Spacer(modifier = Modifier.height(6.dp))

        Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
            Text(stringResource(R.string.growth_label), modifier = Modifier.width(80.dp), style = MaterialTheme.typography.bodySmall, color = MaterialTheme.colorScheme.onSurfaceVariant)
            Text(stringResource(R.string.visits_recorded, totalVisits), style = MaterialTheme.typography.bodySmall, fontWeight = FontWeight.Medium, color = MaterialTheme.colorScheme.onSurface)
        }
    }
}

@Composable
private fun MiniProgressBar(label: String, percent: Int, applicable: Boolean = true) {
    val muted = MaterialTheme.colorScheme.onSurfaceVariant
    Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically) {
        Text("$label:", modifier = Modifier.width(80.dp), style = MaterialTheme.typography.bodySmall, color = muted)
        if (!applicable) {
            LinearProgressIndicator(
                progress = { 0f },
                modifier = Modifier.weight(1f).height(8.dp).padding(end = 8.dp),
                color = muted.copy(alpha = 0.35f),
                trackColor = muted.copy(alpha = 0.12f),
            )
            Text(
                text = stringResource(R.string.not_yet_due),
                style = MaterialTheme.typography.labelSmall,
                color = muted
            )
        } else {
            val barColor = when { percent >= 80 -> Success; percent >= 50 -> Warning; else -> Danger }
            LinearProgressIndicator(
                progress = { percent / 100f },
                modifier = Modifier.weight(1f).height(8.dp).padding(end = 8.dp),
                color = barColor,
                trackColor = barColor.copy(alpha = 0.15f),
            )
            Text("$percent%", style = MaterialTheme.typography.labelSmall, color = muted)
        }
    }
}