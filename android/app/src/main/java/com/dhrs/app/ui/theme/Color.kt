package com.dhrs.app.ui.theme

import androidx.compose.ui.graphics.Color

/**
 * DHRS design tokens — source of truth (§1.1 of UI/UX spec).
 * Do not inline hex values in composables; use these tokens.
 * Legacy names (MedicalBlue, Teal, ...) are kept as aliases mapped to
 * the new tokens so existing screens inherit the palette.
 */

/* Brand / accents — actions, active nav, links, focus rings only */
val Primary = Color(0xFF1D6FA5)
val PrimaryDark = Color(0xFF155380)
val PrimaryTint = Color(0xFFEAF3FA)
val Secondary = Color(0xFF0F9B8E)
val SecondaryDark = Color(0xFF0B756B)

/* Neutrals — dominate the UI */
val AppBg = Color(0xFFF5F7FA)
val Surface = Color(0xFFFFFFFF)
val Border = Color(0xFFE2E8F0)
val TextPrimary = Color(0xFF1A2433)
val TextSecondary = Color(0xFF5B6B7E)
val TextMuted = Color(0xFF94A3B8)
val SurfaceVariant = Color(0xFFEFF3F7)

/* Dark theme neutrals (§1.3 of UI/UX spec) */
val DarkBg = Color(0xFF0F1923)
val DarkSurface = Color(0xFF162232)
val DarkCard = Color(0xFF1C2D42)
val DarkBorder = Color(0xFF1E3450)
val DarkTextHi = Color(0xFFE8F1F8)
val DarkTextMed = Color(0xFF8AAEC8)
val DarkTextLo = Color(0xFF5A80A0)

/* Status colors: solid = dot/text, *Bg = chip background */
val Success = Color(0xFF16A34A)
val SuccessBg = Color(0xFFF0FDF4)
val Warning = Color(0xFFD97706)
val WarningBg = Color(0xFFFFFBEB)
val Danger = Color(0xFFDC2626)
val DangerBg = Color(0xFFFEF2F2)
val Info = Color(0xFF0284C7)
val InfoBg = Color(0xFFF0F9FF)

/* Legacy aliases — mapped to new tokens, kept for migration only */
val MedicalBlue = Primary
val MedicalBlueDark = PrimaryDark
val Teal = Secondary
val TealDark = SecondaryDark
val ClinicalBg = AppBg
val White = Surface
val ErrorRed = Danger
val SuccessGreen = Success
val WarningOrange = Warning
val Grey400 = Border
val Grey600 = TextSecondary

/* Status token aliases (§1.4: Completed=success, Due Soon=warning, Scheduled=info, Pending=muted) */
val StatusPending = Warning
val StatusConfirmed = Success
val StatusCompleted = Success
val StatusCancelled = Danger
val StatusScheduled = Info
val StatusOverdue = Danger

/* Attendance badge tiers (account screen) */
val TierGold = Color(0xFFD97706)
val TierSilver = Color(0xFF94A3B8)
val TierBronze = Color(0xFFCD7F32)
val TierStarGold = TierGold
val TierStarEmpty = Color(0xFFE2E8F0)