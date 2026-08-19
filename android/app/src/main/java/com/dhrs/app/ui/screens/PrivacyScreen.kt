package com.dhrs.app.ui.screens

import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.AdminPanelSettings
import androidx.compose.material.icons.outlined.FactCheck
import androidx.compose.material.icons.outlined.FolderShared
import androidx.compose.material.icons.outlined.Lock
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.dhrs.app.R
import com.dhrs.app.ui.navigation.AppDrawerHost
import com.dhrs.app.ui.theme.CurvedHeader
import com.dhrs.app.ui.theme.Info
import com.dhrs.app.ui.theme.Primary
import com.dhrs.app.ui.theme.SectionCard
import com.dhrs.app.ui.theme.Secondary
import com.dhrs.app.ui.theme.Success
import com.dhrs.app.ui.theme.TextPrimary
import com.dhrs.app.ui.theme.TextSecondary
import com.dhrs.app.ui.theme.White

@Composable
fun PrivacyScreen(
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
                        text = stringResource(R.string.privacy_policy),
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
                PrivacySection(
                    icon = Icons.Outlined.FolderShared,
                    tint = Primary,
                    title = stringResource(R.string.privacy_collect_title),
                    body = stringResource(R.string.privacy_collect_body)
                )
                Spacer(modifier = Modifier.height(12.dp))
                PrivacySection(
                    icon = Icons.Outlined.FactCheck,
                    tint = Secondary,
                    title = stringResource(R.string.privacy_use_title),
                    body = stringResource(R.string.privacy_use_body)
                )
                Spacer(modifier = Modifier.height(12.dp))
                PrivacySection(
                    icon = Icons.Outlined.Lock,
                    tint = Success,
                    title = stringResource(R.string.privacy_security_title),
                    body = stringResource(R.string.privacy_security_body)
                )
                Spacer(modifier = Modifier.height(12.dp))
                PrivacySection(
                    icon = Icons.Outlined.AdminPanelSettings,
                    tint = Info,
                    title = stringResource(R.string.privacy_rights_title),
                    body = stringResource(R.string.privacy_rights_body)
                )
            }
        }
    }
}

@Composable
private fun PrivacySection(
    icon: ImageVector,
    tint: Color,
    title: String,
    body: String
) {
    SectionCard(modifier = Modifier.fillMaxWidth()) {
        Column {
            Text(
                text = title,
                style = MaterialTheme.typography.titleSmall,
                fontWeight = FontWeight.Bold,
                color = TextPrimary
            )
            Spacer(modifier = Modifier.height(8.dp))
            Text(
                text = body,
                style = MaterialTheme.typography.bodyMedium,
                color = TextSecondary
            )
        }
    }
}