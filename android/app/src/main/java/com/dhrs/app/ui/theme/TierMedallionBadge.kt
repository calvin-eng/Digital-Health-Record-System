package com.dhrs.app.ui.theme

import androidx.annotation.StringRes
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Row
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Star
import androidx.compose.material.icons.outlined.Star
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.dhrs.app.R

fun tierColor(tier: String): Color = when (tier) {
    "gold" -> TierGold
    "silver" -> TierSilver
    else -> TierBronze
}

@StringRes
fun badgeTierLabelRes(tier: String): Int = when (tier) {
    "gold" -> R.string.badge_tier_gold
    "silver" -> R.string.badge_tier_silver
    else -> R.string.badge_tier_bronze
}

fun tierEmoji(tier: String): String = when (tier) {
    "gold" -> "\uD83E\uDD47"
    "silver" -> "\uD83E\uDD48"
    else -> "\uD83E\uDD49"
}

/**
 * TierMedallionBadge: circle medallion + visit-count star row + label (§3.11).
 * Used on the Account screen and (Phase C) the child health card.
 */
@Composable
fun TierMedallionBadge(
    tier: String,
    stars: Int,
    title: String,
    subtitle: String? = null,
    modifier: Modifier = Modifier
) {
    SectionCard(modifier = modifier) {
        Row(verticalAlignment = Alignment.CenterVertically) {
            Box(
                modifier = Modifier
                    .size(64.dp)
                    .clip(CircleShape)
                    .background(tierColor(tier).copy(alpha = 0.12f)),
                contentAlignment = Alignment.Center
            ) {
                Text(
                    text = tierEmoji(tier),
                    style = MaterialTheme.typography.titleLarge,
                    fontSize = 28.sp
                )
            }

            Spacer(modifier = Modifier.width(16.dp))

            Column(modifier = Modifier.weight(1f)) {
                Text(
                    text = title,
                    style = MaterialTheme.typography.titleMedium,
                    fontWeight = FontWeight.Bold,
                    color = MaterialTheme.colorScheme.onSurface
                )
                Spacer(modifier = Modifier.height(6.dp))
                Row {
                    repeat(5) { index ->
                        Icon(
                            imageVector = if (index < stars) Icons.Filled.Star else Icons.Outlined.Star,
                            contentDescription = null,
                            tint = if (index < stars) TierStarGold else MaterialTheme.colorScheme.outlineVariant,
                            modifier = Modifier.size(18.dp)
                        )
                        if (index < 4) {
                            Spacer(modifier = Modifier.width(2.dp))
                        }
                    }
                }
                if (subtitle != null) {
                    Spacer(modifier = Modifier.height(6.dp))
                    Text(
                        text = subtitle,
                        style = MaterialTheme.typography.bodySmall,
                        color = MaterialTheme.colorScheme.onSurfaceVariant
                    )
                }
            }
        }
    }
}