package com.dhrs.app.ui.theme

import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.size
import androidx.compose.foundation.layout.width
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.unit.dp

/**
 * NavIcon: consistent active/inactive nav icon + label used in bottom nav or drawer.
 * Active: Primary tint + small top indicator; Inactive: TextSecondary
 */
@Composable
fun NavIcon(
    icon: ImageVector,
    label: String,
    active: Boolean = false,
    modifier: Modifier = Modifier
) {
    val tint = if (active) Primary else TextSecondary

    Column(modifier = modifier, horizontalAlignment = androidx.compose.ui.Alignment.CenterHorizontally) {
        // small active indicator (thin bar) - shown only when active
        if (active) {
            Spacer(modifier = Modifier
                .width(24.dp)
                .height(3.dp)
                .background(Primary, shape = androidx.compose.foundation.shape.RoundedCornerShape(2.dp)))
        } else {
            Spacer(modifier = Modifier.height(3.dp))
        }

        Icon(
            imageVector = icon,
            contentDescription = label,
            tint = tint,
            modifier = Modifier.size(20.dp)
        )

        Spacer(modifier = Modifier.height(4.dp))

        Text(
            text = label,
            style = MaterialTheme.typography.labelSmall,
            color = tint
        )
    }
}
