package com.dhrs.app.ui.navigation

import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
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
import androidx.compose.material.icons.automirrored.outlined.HelpOutline
import androidx.compose.material.icons.automirrored.outlined.Logout
import androidx.compose.material.icons.filled.CalendarMonth
import androidx.compose.material.icons.filled.ChevronRight
import androidx.compose.material.icons.filled.ChildCare
import androidx.compose.material.icons.filled.Description
import androidx.compose.material.icons.filled.Home
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.outlined.CalendarMonth
import androidx.compose.material.icons.outlined.ChildCare
import androidx.compose.material.icons.outlined.Description
import androidx.compose.material.icons.outlined.Home
import androidx.compose.material.icons.outlined.Info
import androidx.compose.material.icons.outlined.Language
import androidx.compose.material.icons.outlined.Person
import androidx.compose.material.icons.outlined.Shield
import androidx.compose.material3.DrawerValue
import androidx.compose.material3.HorizontalDivider
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalDrawerSheet
import androidx.compose.material3.ModalNavigationDrawer
import androidx.compose.material3.Text
import androidx.compose.material3.rememberDrawerState
import androidx.compose.runtime.Composable
import androidx.compose.runtime.Immutable
import androidx.compose.runtime.rememberCoroutineScope
import androidx.compose.runtime.staticCompositionLocalOf
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.dhrs.app.R
import com.dhrs.app.ui.theme.Danger
import com.dhrs.app.ui.theme.Primary
import com.dhrs.app.ui.theme.PrimaryDark
import com.dhrs.app.ui.theme.PrimaryTint
import com.dhrs.app.ui.theme.White
import kotlinx.coroutines.launch

/** Current navigation route, provided at the NavGraph root so drawer/bottom nav can highlight the active item. */
val LocalCurrentRoute = staticCompositionLocalOf<String?> { null }

/** Global drawer actions (navigate to a route, sign out, open sub-pages) provided once at the NavGraph root. */
data class DrawerActions(
    val onNavigate: (String) -> Unit = {},
    val onSignOut: () -> Unit = {},
    val onHelp: () -> Unit = {},
    val onPrivacy: () -> Unit = {},
    val onAbout: () -> Unit = {}
)

val LocalDrawerActions = staticCompositionLocalOf { DrawerActions() }

@Immutable
data class DrawerNavItem(
    val route: String,
    val labelRes: Int,
    val filledIcon: ImageVector,
    val outlineIcon: ImageVector
)

private val drawerNavItems = listOf(
    DrawerNavItem(Routes.HOME, R.string.home, Icons.Filled.Home, Icons.Outlined.Home),
    DrawerNavItem(Routes.HEALTH_RECORDS, R.string.records, Icons.Filled.Description, Icons.Outlined.Description),
    DrawerNavItem(Routes.MY_CHILDREN, R.string.children, Icons.Filled.ChildCare, Icons.Outlined.ChildCare),
    DrawerNavItem(Routes.APPOINTMENTS, R.string.appointments, Icons.Filled.CalendarMonth, Icons.Outlined.CalendarMonth),
    DrawerNavItem(Routes.ACCOUNT, R.string.account, Icons.Filled.Person, Icons.Outlined.Person)
)

/**
 * AppDrawerHost: wraps a screen in a Material modal navigation drawer. The wrapped
 * content receives an `openDrawer` callback (usually passed to CurvedHeader.onMenuClick).
 * Drawer actions close the drawer after invoking their callback. Navigation / sign-out
 * come from [LocalDrawerActions]; the active route comes from [LocalCurrentRoute].
 */
@Composable
fun AppDrawerHost(
    currentLanguage: String,
    onToggleLanguage: () -> Unit,
    content: @Composable (openDrawer: () -> Unit) -> Unit
) {
    val drawerState = rememberDrawerState(DrawerValue.Closed)
    val scope = rememberCoroutineScope()
    val drawerActions = LocalDrawerActions.current
    val currentRoute = LocalCurrentRoute.current

    ModalNavigationDrawer(
        drawerState = drawerState,
        drawerContent = {
            AppDrawerContent(
                currentLanguage = currentLanguage,
                currentRoute = currentRoute,
                onToggleLanguage = {
                    onToggleLanguage()
                    scope.launch { drawerState.close() }
                },
                onNavigate = { route ->
                    drawerActions.onNavigate(route)
                    scope.launch { drawerState.close() }
                },
                onSignOut = {
                    drawerActions.onSignOut()
                    scope.launch { drawerState.close() }
                },
                onHelp = {
                    drawerActions.onHelp()
                    scope.launch { drawerState.close() }
                },
                onPrivacy = {
                    drawerActions.onPrivacy()
                    scope.launch { drawerState.close() }
                },
                onAbout = {
                    drawerActions.onAbout()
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
    currentRoute: String?,
    onToggleLanguage: () -> Unit,
    onNavigate: (String) -> Unit,
    onSignOut: () -> Unit,
    onHelp: () -> Unit,
    onPrivacy: () -> Unit,
    onAbout: () -> Unit
) {
    ModalDrawerSheet(
        drawerContainerColor = MaterialTheme.colorScheme.surface,
        modifier = Modifier.width(300.dp)
    ) {
        Column(
            modifier = Modifier
                .fillMaxWidth()
                .verticalScroll(rememberScrollState())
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
                        color = MaterialTheme.colorScheme.onSurface
                    )
                    Text(
                        text = stringResource(R.string.app_tagline),
                        style = MaterialTheme.typography.labelSmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }

            Spacer(modifier = Modifier.height(8.dp))

            DrawerSectionLabel(stringResource(R.string.drawer_navigation))
            drawerNavItems.forEach { item ->
                val selected = item.route == currentRoute
                DrawerItemRow(
                    icon = if (selected) item.filledIcon else item.outlineIcon,
                    label = stringResource(item.labelRes),
                    selected = selected,
                    onClick = { onNavigate(item.route) }
                )
            }

            Spacer(modifier = Modifier.height(8.dp))

            DrawerSectionLabel(stringResource(R.string.drawer_more))
            DrawerItemRow(
                icon = Icons.Outlined.Language,
                label = stringResource(R.string.language),
                value = stringResource(
                    if (currentLanguage == "en") R.string.language_en else R.string.language_sw
                ),
                onClick = onToggleLanguage
            )
            DrawerItemRow(
                icon = Icons.AutoMirrored.Outlined.HelpOutline,
                label = stringResource(R.string.help_support),
                onClick = onHelp
            )
            DrawerItemRow(
                icon = Icons.Outlined.Shield,
                label = stringResource(R.string.privacy_policy),
                onClick = onPrivacy
            )
            DrawerItemRow(
                icon = Icons.Outlined.Info,
                label = stringResource(R.string.about),
                onClick = onAbout
            )
        }

        Spacer(modifier = Modifier.weight(1f))

        HorizontalDivider(thickness = 1.dp, color = MaterialTheme.colorScheme.outlineVariant)

        DrawerItemRow(
            icon = Icons.AutoMirrored.Outlined.Logout,
            label = stringResource(R.string.sign_out),
            iconTint = Danger,
            iconBackground = Danger.copy(alpha = 0.1f),
            onClick = onSignOut
        )
    }
}

@Composable
private fun DrawerSectionLabel(text: String) {
    Text(
        text = text.uppercase(),
        style = MaterialTheme.typography.labelSmall,
        color = MaterialTheme.colorScheme.onSurfaceVariant,
        modifier = Modifier.padding(start = 20.dp, top = 12.dp, bottom = 4.dp)
    )
}

@Composable
private fun DrawerItemRow(
    icon: ImageVector,
    label: String,
    value: String? = null,
    selected: Boolean = false,
    iconTint: Color = PrimaryDark,
    iconBackground: Color = PrimaryDark.copy(alpha = 0.08f),
    onClick: () -> Unit
) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clip(RoundedCornerShape(12.dp))
            .background(if (selected) PrimaryTint else Color.Transparent)
            .clickable(onClick = onClick)
            .padding(horizontal = 12.dp, vertical = 10.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Box(
            modifier = Modifier
                .size(36.dp)
                .background(if (selected) Primary else iconBackground, CircleShape),
            contentAlignment = Alignment.Center
        ) {
            Icon(
                imageVector = icon,
                contentDescription = null,
                tint = if (selected) White else iconTint,
                modifier = Modifier.size(18.dp)
            )
        }

        Spacer(modifier = Modifier.width(12.dp))

        Column(modifier = Modifier.weight(1f)) {
            Text(
                text = label,
                style = MaterialTheme.typography.bodyLarge,
                fontWeight = FontWeight.Medium,
                color = MaterialTheme.colorScheme.onSurface
            )
            if (value != null) {
                Spacer(modifier = Modifier.height(2.dp))
                Text(
                    text = value,
                    style = MaterialTheme.typography.bodySmall,
                    color = MaterialTheme.colorScheme.onSurfaceVariant
                )
            }
        }

        Icon(
            imageVector = Icons.Filled.ChevronRight,
            contentDescription = null,
            tint = MaterialTheme.colorScheme.onSurfaceVariant
        )
    }
}