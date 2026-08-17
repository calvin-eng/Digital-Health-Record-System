package com.dhrs.app.ui.theme

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Arrangement
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp

/**
 * Small status chip used across the app.
 * Renders a small colored dot + label inside a subtle bg chip.
 */
@Composable
fun StatusChip(
    label: String,
    variant: StatusVariant = StatusVariant.Pending,
    modifier: Modifier = Modifier
) {
    val (dotColor, bgColor, textColor) = when (variant) {
        StatusVariant.Success -> Triple(Success, SuccessBg, Success)
        StatusVariant.Warning -> Triple(Warning, WarningBg, Warning)
        StatusVariant.Danger -> Triple(Danger, DangerBg, Danger)
        StatusVariant.Info -> Triple(Info, InfoBg, Info)
        StatusVariant.Pending -> Triple(Warning, WarningBg, TextMuted)
    }

    Row(
        modifier = modifier
            .background(bgColor, shape = RoundedCornerShape(8.dp))
            .padding(horizontal = 8.dp, vertical = 4.dp),
        verticalAlignment = Alignment.CenterVertically,
        horizontalArrangement = Arrangement.spacedBy(6.dp)
    ) {
        Box(
            modifier = Modifier
                .size(8.dp)
                .clip(RoundedCornerShape(8.dp))
                .background(dotColor)
        )
        Text(
            text = label,
            color = textColor,
            fontSize = 12.sp
        )
    }
}

enum class StatusVariant {
    Success,
    Warning,
    Danger,
    Info,
    Pending
}
