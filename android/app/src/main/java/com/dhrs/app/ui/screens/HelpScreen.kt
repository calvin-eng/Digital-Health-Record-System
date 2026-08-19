package com.dhrs.app.ui.screens

import androidx.compose.foundation.background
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
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.Call
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.dhrs.app.R
import com.dhrs.app.ui.navigation.AppDrawerHost
import com.dhrs.app.ui.theme.CurvedHeader
import com.dhrs.app.ui.theme.Danger
import com.dhrs.app.ui.theme.DangerBg
import com.dhrs.app.ui.theme.ExpandableSection
import com.dhrs.app.ui.theme.TextPrimary
import com.dhrs.app.ui.theme.TextSecondary
import com.dhrs.app.ui.theme.White

@Composable
fun HelpScreen(
    onBack: () -> Unit,
    currentLanguage: String = "en",
    onToggleLanguage: () -> Unit = {}
) {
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
                        text = stringResource(R.string.help_support),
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

            Column(
                modifier = Modifier
                    .fillMaxSize()
                    .verticalScroll(rememberScrollState())
                    .padding(16.dp)
            ) {
                EmergencyCallout()
                Spacer(modifier = Modifier.height(16.dp))

                Text(
                    text = stringResource(R.string.faq_header),
                    style = MaterialTheme.typography.titleMedium,
                    color = TextPrimary,
                    fontWeight = FontWeight.Bold
                )
                Spacer(modifier = Modifier.height(8.dp))

                ExpandableSection(title = stringResource(R.string.faq_updating_info_q)) {
                    FaqAnswer(stringResource(R.string.faq_updating_info_a))
                }
                Spacer(modifier = Modifier.height(8.dp))
                ExpandableSection(title = stringResource(R.string.faq_change_password_q)) {
                    FaqAnswer(stringResource(R.string.faq_change_password_a))
                }
                Spacer(modifier = Modifier.height(8.dp))
                ExpandableSection(title = stringResource(R.string.faq_appointment_change_q)) {
                    FaqAnswer(stringResource(R.string.faq_appointment_change_a))
                }
                Spacer(modifier = Modifier.height(8.dp))
                ExpandableSection(title = stringResource(R.string.faq_child_health_card_q)) {
                    FaqAnswer(stringResource(R.string.faq_child_health_card_a))
                }
                Spacer(modifier = Modifier.height(8.dp))
                ExpandableSection(title = stringResource(R.string.faq_data_issue_q)) {
                    FaqAnswer(stringResource(R.string.faq_data_issue_a))
                }
            }
        }
    }
}

@Composable
private fun EmergencyCallout() {
    Box(
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(12.dp))
            .background(DangerBg)
            .padding(16.dp)
    ) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            Box(
                modifier = Modifier
                    .size(44.dp)
                    .clip(CircleShape)
                    .background(Danger.copy(alpha = 0.12f)),
                contentAlignment = Alignment.Center
            ) {
                Icon(
                    imageVector = Icons.Outlined.Call,
                    contentDescription = null,
                    tint = Danger,
                    modifier = Modifier.size(22.dp)
                )
            }
            Spacer(modifier = Modifier.width(12.dp))
            Column {
                Text(
                    text = stringResource(R.string.emergency_title),
                    style = MaterialTheme.typography.titleSmall,
                    fontWeight = FontWeight.Bold,
                    color = Danger
                )
                Spacer(modifier = Modifier.height(2.dp))
                Text(
                    text = stringResource(R.string.emergency_call),
                    style = MaterialTheme.typography.bodyMedium,
                    color = TextPrimary
                )
            }
        }
    }
}

@Composable
private fun FaqAnswer(text: String) {
    Text(
        text = text,
        style = MaterialTheme.typography.bodyMedium,
        color = TextSecondary
    )
}