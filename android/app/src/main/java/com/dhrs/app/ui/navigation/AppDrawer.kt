package com.dhrs.app.ui.navigation

import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.PaddingValues
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.outlined.HelpOutline
import androidx.compose.material.icons.filled.ChevronRight
import androidx.compose.material.icons.outlined.Info
import androidx.compose.material.icons.outlined.Language
import androidx.compose.material.icons.outlined.Shield
import androidx.compose.material3.DrawerValue
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalDrawerSheet
import androidx.compose.material3.ModalNavigationDrawer
import androidx.compose.material3.Text
import androidx.compose.material3.rememberDrawerState
import androidx.compose.runtime.Composable
import androidx.compose.runtime.remember
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.dhrs.app.R
import com.dhrs.app.ui.theme.Primary
import com.dhrs.app.ui.theme.PrimaryDark
import com.dhrs.app.ui.theme.SectionCard
import com.dhrs.app.ui.theme.Surface
import com.dhrs.app.ui.theme.TextMuted
import com.dhrs.app.ui.theme.TextPrimary
import com.dhrs.app.ui.theme.TextSecondary
import kotlinx.coroutines.launch

/**
 * AppDrawerHost: wraps a screen in a Material modal navigation drawer. The wrapped
 * content receives an `openDrawer` callback (usually passed to CurvedHeader.onMenuClick).
 * Drawer actions close the drawer after invoking their callback.
 */
@Composable
fun AppDrawerHost(
    currentLanguage: String,
    onToggleLanguage: () -> Unit,
    onHelp: () -> Unit = {},
    onPrivacy: () -> Unit = {},
    onAbout: () -> Unit = {},
    content: @Composable (openDrawer: () -> Unit) -> Unit
) {
    val drawerState = rememberDrawerState(DrawerValue.Closed)
    val scope = rememberCoroutineScope()

    ModalNavigationDrawer(
        drawerState = drawerState,
        drawerContent = {
            AppDrawerContent(
                currentLanguage = currentLanguage,
                onToggleLanguage = {
                    onToggleLanguage()
                    scope.launch { drawerState.close() }
                },
                onHelp = {
                    onHelp()
                    scope.launch { drawerState.close() }
                },
                onPrivacy = {
                    onPrivacy()
                    scope.launch { drawerState.close() }
                },
                onAbout = {
                    onAbout()
                    scope.launch { drawerState.close() }
                }
            )
        }
    ) {
        content { scope.launch { drawerState.open() } }
    }
}

@Composable
private fun AppDrawerContent(
    currentLanguage: String,
    onToggleLanguage: () -> Unit,
    onHelp: () -> Unit,
    onPrivacy: () -> Unit,
    onAbout: () -> Unit
) {
    ModalDrawerSheet(
        drawerContainerColor = Surface,
        modifier = Modifier.width(300.dp)
    ) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(start = 20.dp, end = 20.dp, top = 24.dp, bottom = 8.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Box(
                modifier = Modifier
                    .size(44.dp)
                    .clip(RoundedCornerShape(12.dp))
                    .background(Primary),
                contentAlignment = Alignment.Center
            ) {
                Image(
                    painter = painterResource(id = R.drawable.dhrs_logo),
                    contentDescription = stringResource(R.string.app_name),
                    modifier = Modifier.size(30.dp)
                )
            }
            Spacer(modifier = Modifier.width(12.dp))
            Column {
                Text(
                    text = stringResource(R.string.app_name),
                    style = MaterialTheme.typography.titleMedium,
                    fontWeight = FontWeight.Bold,
                    color = TextPrimary
                )
                Text(
                    text = stringResource(R.string.app_tagline),
                    style = MaterialTheme.typography.labelSmall,
                    color = TextSecondary
                )
            }
        }

        Spacer(modifier = Modifier.height(8.dp))

        SectionCard(contentPadding = PaddingValues(horizontal = 16.dp, vertical = 4.dp)) {
            DrawerItemRow(
                icon = Icons.Outlined.Language,
                label = stringResource(R.string.language),
                value = stringResource(
                    if (currentLanguage == "en") R.string.language_en else R.string.language_sw
                ),
                onClick = onToggleLanguage
            )
            Spacer(modifier = Modifier.height(4.dp))
            DrawerItemRow(
                icon = Icons.AutoMirrored.Outlined.HelpOutline,
                label = stringResource(R.string.help_support),
                onClick = onHelp
            )
            Spacer(modifier = Modifier.height(4.dp))
            DrawerItemRow(
                icon = Icons.Outlined.Shield,
                label = stringResource(R.string.privacy_policy),
                onClick = onPrivacy
            )
            Spacer(modifier = Modifier.height(4.dp))
            DrawerItemRow(
                icon = Icons.Outlined.Info,
                label = stringResource(R.string.about),
                onClick = onAbout
            )
        }
    }
}

@Composable
private fun DrawerItemRow(
    icon: ImageVector,
    label: String,
    value: String? = null,
    onClick: () -> Unit
) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clickable(onClick = onClick)
            .padding(vertical = 12.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Box(
            modifier = Modifier
                .size(36.dp)
                .background(PrimaryDark.copy(alpha = 0.1f), CircleShape),
            contentAlignment = Alignment.Center
        ) {
            Icon(
                imageVector = icon,
                contentDescription = null,
                tint = PrimaryDark,
                modifier = Modifier.size(18.dp)
            )
        }

        Spacer(modifier = Modifier.width(12.dp))

        Column(modifier = Modifier.weight(1f)) {
            Text(
                text = label,
                style = MaterialTheme.typography.bodyLarge,
                fontWeight = FontWeight.Medium,
                color = TextPrimary
            )
            if (value != null) {
                Spacer(modifier = Modifier.height(2.dp))
                Text(
                    text = value,
                    style = MaterialTheme.typography.bodySmall,
                    color = TextSecondary
                )
            }
        }

        Icon(
            imageVector = Icons.Filled.ChevronRight,
            contentDescription = null,
            tint = TextMuted
        )
    }
}