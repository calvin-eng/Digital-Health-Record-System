package com.dhrs.app.ui.theme

import androidx.compose.runtime.staticCompositionLocalOf

/**
 * Chrome-level state handed down to shared chrome components (CurvedHeader, DHRSAppBar)
 * that render the manual dark/light toggle. Provided once at the NavGraph root so
 * screen signatures stay free of theme plumbing.
 */
data class ThemeActions(
    val isDark: Boolean = false,
    val onToggleDarkTheme: () -> Unit = {}
)

val LocalThemeActions = staticCompositionLocalOf { ThemeActions() }