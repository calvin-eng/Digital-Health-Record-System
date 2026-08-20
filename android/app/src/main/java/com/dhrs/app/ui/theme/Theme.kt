package com.dhrs.app.ui.theme

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.filled.DarkMode
import androidx.compose.material.icons.filled.WbSunny
import androidx.compose.material3.ButtonDefaults
import androidx.compose.material3.Card
import androidx.compose.material3.CardDefaults
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Shapes
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.material3.TopAppBar
import androidx.compose.material3.TopAppBarDefaults
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.AsyncImage
import com.dhrs.app.R

private val LightColorScheme = lightColorScheme(
    primary = Primary,
    onPrimary = White,
    primaryContainer = PrimaryTint,
    onPrimaryContainer = PrimaryDark,
    secondary = Secondary,
    onSecondary = White,
    secondaryContainer = SuccessBg,
    onSecondaryContainer = SecondaryDark,
    background = AppBg,
    onBackground = TextPrimary,
    surface = Surface,
    onSurface = TextPrimary,
    surfaceVariant = SurfaceVariant,
    onSurfaceVariant = TextSecondary,
    error = Danger,
    onError = White,
    errorContainer = DangerBg,
    onErrorContainer = Danger,
    outline = Border,
    outlineVariant = Border
)

private val DarkColorScheme = darkColorScheme(
    primary = Primary,
    onPrimary = White,
    primaryContainer = DarkCard,
    onPrimaryContainer = DarkTextHi,
    secondary = Secondary,
    onSecondary = White,
    secondaryContainer = DarkCard,
    onSecondaryContainer = DarkTextHi,
    background = DarkBg,
    onBackground = DarkTextHi,
    surface = DarkSurface,
    onSurface = DarkTextHi,
    surfaceVariant = DarkCard,
    onSurfaceVariant = DarkTextMed,
    error = Danger,
    onError = White,
    errorContainer = DangerBg,
    onErrorContainer = Danger,
    outline = DarkBorder,
    outlineVariant = DarkBorder
)

private val AppShapes = Shapes(
    small = RoundedCornerShape(8.dp),
    medium = RoundedCornerShape(12.dp),
    large = RoundedCornerShape(16.dp)
)

@Composable
fun DHRSTheme(
    darkTheme: Boolean = false,
    content: @Composable () -> Unit
) {
    MaterialTheme(
        colorScheme = if (darkTheme) DarkColorScheme else LightColorScheme,
        typography = Typography,
        shapes = AppShapes,
        content = content
    )
}

@Composable
fun ClinicalCard(
    modifier: Modifier = Modifier,
    containerColor: Color? = null,
    content: @Composable () -> Unit
) {
    Card(
        modifier = modifier,
        shape = RoundedCornerShape(12.dp),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp),
        colors = CardDefaults.cardColors(
            containerColor = containerColor ?: MaterialTheme.colorScheme.surface
        ),
        border = BorderStroke(
            width = 1.dp,
            color = MaterialTheme.colorScheme.outlineVariant
        )
    ) {
        content()
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun DHRSAppBar(
    title: String,
    onBack: (() -> Unit)?,
    avatarUrl: String? = null,
    userName: String? = null,
    currentLanguage: String = "en",
    onToggleLanguage: () -> Unit = {}
) {
    TopAppBar(
        title = {
            Row(
                verticalAlignment = Alignment.CenterVertically
            ) {
                if (!avatarUrl.isNullOrBlank() || !userName.isNullOrBlank()) {
                    Box(
                        modifier = Modifier
                            .size(36.dp)
                            .clip(CircleShape),
                        contentAlignment = Alignment.Center
                    ) {
                        if (!avatarUrl.isNullOrBlank()) {
                            AsyncImage(
                                model = avatarUrl,
                                contentDescription = stringResource(R.string.profile_picture),
                                modifier = Modifier.fillMaxSize(),
                                contentScale = ContentScale.Crop
                            )
                        } else {
                            val initial = userName?.trim()?.firstOrNull()?.uppercase()
                            if (initial != null) {
                                Box(
                                    modifier = Modifier
                                        .fillMaxSize()
                                        .background(Color(0xFF0C447C)),
                                    contentAlignment = Alignment.Center
                                ) {
                                    Text(
                                        text = initial,
                                        color = White,
                                        fontWeight = FontWeight.Medium,
                                        style = MaterialTheme.typography.titleMedium
                                    )
                                }
                            } else {
                                Image(
                                    painter = painterResource(id = R.drawable.dhrs_logo),
                                    contentDescription = stringResource(R.string.app_name),
                                    modifier = Modifier.size(24.dp)
                                )
                            }
                        }
                    }
                    Spacer(modifier = Modifier.width(8.dp))
                    Image(
                        painter = painterResource(id = R.drawable.dhrs_logo),
                        contentDescription = stringResource(R.string.app_name),
                        modifier = Modifier.size(24.dp)
                    )
                } else {
                    Image(
                        painter = painterResource(id = R.drawable.logo_header_transparent),
                        contentDescription = stringResource(R.string.app_name),
                        modifier = Modifier.size(40.dp)
                    )
                }
                Column(modifier = Modifier.padding(start = 8.dp)) {
                    Text(
                        text = title,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis,
                        fontWeight = FontWeight.Medium
                    )
                    Text(
                        text = stringResource(R.string.dhrs_ministry),
                        style = MaterialTheme.typography.labelSmall,
                        color = White.copy(alpha = 0.7f),
                        fontWeight = FontWeight.Normal
                    )
                }
            }
        },
        navigationIcon = {
            if (onBack != null) {
                IconButton(onClick = onBack) {
                    Icon(
                        Icons.AutoMirrored.Filled.ArrowBack,
                        contentDescription = stringResource(R.string.back),
                        tint = White
                    )
                }
            }
        },
        actions = {
            val themeActions = LocalThemeActions.current
            Row(verticalAlignment = Alignment.CenterVertically) {
                IconButton(onClick = themeActions.onToggleDarkTheme) {
                    Icon(
                        imageVector = if (themeActions.isDark) Icons.Filled.WbSunny else Icons.Filled.DarkMode,
                        contentDescription = stringResource(
                            if (themeActions.isDark) R.string.toggle_light_mode else R.string.toggle_dark_mode
                        ),
                        tint = White
                    )
                }
                TextButton(
                    onClick = onToggleLanguage,
                    modifier = Modifier.height(32.dp),
                    border = BorderStroke(1.dp, Color.White),
                    shape = RoundedCornerShape(16.dp),
                    colors = ButtonDefaults.textButtonColors(
                        contentColor = Color.White
                    )
                ) {
                    Text(
                        text = if (currentLanguage == "en") "SW" else "EN",
                        fontSize = 11.sp,
                        fontWeight = FontWeight.Medium
                    )
                }
            }
        },
        colors = TopAppBarDefaults.topAppBarColors(
            containerColor = MedicalBlue,
            titleContentColor = White
        )
    )
}
