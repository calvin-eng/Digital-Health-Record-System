package com.dhrs.app.ui.screens

import android.net.Uri
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.background
import androidx.compose.foundation.border
import androidx.compose.foundation.clickable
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
import androidx.compose.material.icons.automirrored.outlined.Logout
import androidx.compose.material.icons.filled.ChevronRight
import androidx.compose.material.icons.outlined.Badge
import androidx.compose.material.icons.outlined.Call
import androidx.compose.material.icons.outlined.Close
import androidx.compose.material.icons.outlined.Delete
import androidx.compose.material.icons.outlined.Edit
import androidx.compose.material.icons.outlined.Email
import androidx.compose.material.icons.outlined.Lock
import androidx.compose.material.icons.outlined.PhotoCamera
import androidx.compose.material.icons.outlined.Visibility
import androidx.compose.material3.AlertDialog
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.ModalBottomSheet
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Text
import androidx.compose.material3.TextButton
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import coil.compose.AsyncImage
import com.dhrs.app.R
import com.dhrs.app.ui.navigation.AppDrawerHost
import com.dhrs.app.ui.theme.CurvedHeader
import com.dhrs.app.ui.theme.Danger
import com.dhrs.app.ui.theme.PrimaryDark
import com.dhrs.app.ui.theme.SectionCard
import com.dhrs.app.ui.theme.TierMedallionBadge
import com.dhrs.app.ui.theme.White
import com.dhrs.app.ui.theme.badgeTierLabelRes
import com.dhrs.app.ui.theme.tierColor
import com.dhrs.app.ui.viewmodel.AccountViewModel

@Composable
fun AccountScreen(
    onLoggedOut: () -> Unit,
    onBack: (() -> Unit)? = null,
    viewModel: AccountViewModel,
    onEditProfile: () -> Unit = {},
    onChangePassword: () -> Unit = {},
    currentLanguage: String = "en",
    onToggleLanguage: () -> Unit = {}
) {
    val state by viewModel.uiState.collectAsState()
    val context = LocalContext.current
    val snackbarHostState = remember { SnackbarHostState() }
    var showPhotoSheet by remember { mutableStateOf(false) }
    var showPhotoViewer by remember { mutableStateOf(false) }

    val imagePickerLauncher = rememberLauncherForActivityResult(
        contract = ActivityResultContracts.GetContent()
    ) { uri: Uri? ->
        uri?.let { viewModel.uploadProfilePicture(it, context) }
    }

    if (state.isLoggedOut) {
        onLoggedOut()
        return
    }

    val errorText = state.errorRes?.let { stringResource(it) }
    val photoMessageText = state.photoMessage?.let { stringResource(it) }

    LaunchedEffect(state.errorRes) {
        errorText?.let { snackbarHostState.showSnackbar(it) }
    }

    LaunchedEffect(state.photoMessage) {
        photoMessageText?.let {
            snackbarHostState.showSnackbar(it)
            viewModel.clearPhotoMessage()
        }
    }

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
                    text = stringResource(R.string.my_account),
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

        Box(modifier = Modifier.fillMaxSize()) {
            Column(
                modifier = Modifier
                    .fillMaxSize()
                    .verticalScroll(rememberScrollState())
                    .padding(16.dp)
            ) {
                ProfileCard(
                name = state.name,
                regNo = state.regNo,
                phone = state.phone,
                email = state.email,
                avatarUrl = state.avatarUrl,
                isUploading = state.isUploading,
                tier = state.badge?.tier,
                onAvatarClick = { showPhotoSheet = true }
            )

            Spacer(modifier = Modifier.height(16.dp))

            state.badge?.let { badge ->
                TierMedallionBadge(
                    tier = badge.tier,
                    stars = badge.stars,
                    title = stringResource(badgeTierLabelRes(badge.tier)),
                    subtitle = stringResource(R.string.badge_attendance_subtitle, badge.attendanceRate)
                )
                Spacer(modifier = Modifier.height(16.dp))
            }

            SettingsRow(
                icon = Icons.Outlined.Edit,
                label = stringResource(R.string.edit_profile),
                onClick = onEditProfile
            )
            Spacer(modifier = Modifier.height(8.dp))
            SettingsRow(
                icon = Icons.Outlined.Lock,
                label = stringResource(R.string.change_password),
                onClick = onChangePassword
            )
            Spacer(modifier = Modifier.height(16.dp))

            SettingsRow(
                icon = Icons.AutoMirrored.Outlined.Logout,
                label = stringResource(R.string.logout),
                tint = Danger,
                onClick = { viewModel.logout() }
            )
            }

            SnackbarHost(
                hostState = snackbarHostState,
                modifier = Modifier.align(Alignment.BottomCenter)
            )
        }
        }
    }

    if (showPhotoSheet) {
        PhotoActionSheet(
            hasPhoto = state.avatarUrl != null,
            isRemoving = state.isRemoving,
            onViewPhoto = {
                showPhotoSheet = false
                showPhotoViewer = true
            },
            onChangePhoto = {
                showPhotoSheet = false
                imagePickerLauncher.launch("image/*")
            },
            onRemovePhoto = {
                showPhotoSheet = false
                viewModel.deleteProfilePicture()
            },
            onDismiss = { showPhotoSheet = false }
        )
    }

    if (showPhotoViewer && state.avatarUrl != null) {
        AlertDialog(
            onDismissRequest = { showPhotoViewer = false },
            confirmButton = {
                TextButton(onClick = { showPhotoViewer = false }) {
                    Text(stringResource(R.string.close))
                }
            },
            title = { Text(stringResource(R.string.view_photo)) },
            text = {
                AsyncImage(
                    model = state.avatarUrl,
                    contentDescription = stringResource(R.string.profile_picture),
                    modifier = Modifier
                        .fillMaxWidth()
                        .clip(RoundedCornerShape(12.dp)),
                    contentScale = ContentScale.Fit
                )
            },
            containerColor = MaterialTheme.colorScheme.surface
        )
    }
}

@Composable
private fun ProfileCard(
    name: String,
    regNo: String?,
    phone: String?,
    email: String,
    avatarUrl: String?,
    isUploading: Boolean,
    tier: String? = null,
    onAvatarClick: () -> Unit
) {
    SectionCard {
        Row(verticalAlignment = Alignment.CenterVertically) {
            val ringColor = tier?.let { tierColor(it) }
            Box(
                modifier = Modifier
                    .size(84.dp)
                    .clip(CircleShape)
                    .background(ringColor?.copy(alpha = 0.15f) ?: Color.Transparent)
                    .then(
                        if (ringColor != null) Modifier.border(3.dp, ringColor, CircleShape) else Modifier
                    ),
                contentAlignment = Alignment.Center
            ) {
                Box(
                    modifier = Modifier
                        .size(72.dp)
                        .clip(CircleShape)
                        .background(PrimaryDark.copy(alpha = 0.08f))
                        .clickable(enabled = !isUploading, onClick = onAvatarClick),
                    contentAlignment = Alignment.Center
                ) {
                    if (isUploading) {
                        CircularProgressIndicator(modifier = Modifier.size(28.dp))
                    } else if (avatarUrl != null) {
                        AsyncImage(
                            model = avatarUrl,
                            contentDescription = stringResource(R.string.profile_picture),
                            modifier = Modifier.size(72.dp).clip(CircleShape),
                            contentScale = ContentScale.Crop
                        )
                    } else {
                        val initials = name.split(" ").filter { it.isNotEmpty() }
                            .take(2).joinToString("") { it.first().uppercase() }
                        Text(
                            text = initials.ifEmpty { "?" },
                            color = PrimaryDark,
                            fontWeight = FontWeight.SemiBold,
                            style = MaterialTheme.typography.titleLarge
                        )
                    }
                }
                Box(
                    modifier = Modifier
                        .align(Alignment.BottomEnd)
                        .size(26.dp)
                        .clip(CircleShape)
                        .background(MaterialTheme.colorScheme.surface)
                        .border(2.dp, MaterialTheme.colorScheme.outlineVariant, CircleShape)
                        .clickable(enabled = !isUploading, onClick = onAvatarClick),
                    contentAlignment = Alignment.Center
                ) {
                    Icon(
                        imageVector = Icons.Outlined.PhotoCamera,
                        contentDescription = stringResource(R.string.change_photo),
                        tint = MaterialTheme.colorScheme.primary,
                        modifier = Modifier.size(14.dp)
                    )
                }
            }

            Spacer(modifier = Modifier.width(16.dp))

            Column(modifier = Modifier.weight(1f)) {
                Text(
                    text = name,
                    style = MaterialTheme.typography.titleMedium,
                    fontWeight = FontWeight.Bold,
                    color = MaterialTheme.colorScheme.onSurface
                )
                Spacer(modifier = Modifier.height(8.dp))
                regNo?.let {
                    ProfileDetailRow(icon = Icons.Outlined.Badge, text = it)
                    Spacer(modifier = Modifier.height(6.dp))
                }
                phone?.let {
                    ProfileDetailRow(icon = Icons.Outlined.Call, text = it)
                    Spacer(modifier = Modifier.height(6.dp))
                }
                ProfileDetailRow(icon = Icons.Outlined.Email, text = email)
            }
        }
    }
}

@Composable
private fun ProfileDetailRow(icon: ImageVector, text: String) {
    Row(verticalAlignment = Alignment.CenterVertically) {
        Icon(
            imageVector = icon,
            contentDescription = null,
            tint = MaterialTheme.colorScheme.onSurfaceVariant,
            modifier = Modifier.size(16.dp)
        )
        Spacer(modifier = Modifier.width(8.dp))
        Text(
            text = text,
            style = MaterialTheme.typography.bodyMedium,
            color = MaterialTheme.colorScheme.onSurfaceVariant
        )
    }
}

@OptIn(ExperimentalMaterial3Api::class)
@Composable
private fun PhotoActionSheet(
    hasPhoto: Boolean,
    isRemoving: Boolean,
    onViewPhoto: () -> Unit,
    onChangePhoto: () -> Unit,
    onRemovePhoto: () -> Unit,
    onDismiss: () -> Unit
) {
    ModalBottomSheet(onDismissRequest = onDismiss) {
        Column(modifier = Modifier.padding(bottom = 24.dp)) {
            Text(
                text = stringResource(R.string.profile_photo),
                style = MaterialTheme.typography.titleMedium,
                fontWeight = FontWeight.SemiBold,
                color = MaterialTheme.colorScheme.onSurface,
                modifier = Modifier.padding(horizontal = 20.dp, vertical = 8.dp)
            )
            if (hasPhoto) {
                PhotoActionRow(
                    icon = Icons.Outlined.Visibility,
                    label = stringResource(R.string.view_photo),
                    onClick = onViewPhoto
                )
            }
            PhotoActionRow(
                icon = Icons.Outlined.PhotoCamera,
                label = stringResource(R.string.change_photo),
                onClick = onChangePhoto
            )
            if (hasPhoto) {
                PhotoActionRow(
                    icon = Icons.Outlined.Delete,
                    label = stringResource(R.string.remove_photo),
                    tint = Danger,
                    enabled = !isRemoving,
                    isLoading = isRemoving,
                    onClick = onRemovePhoto
                )
            }
            PhotoActionRow(
                icon = Icons.Outlined.Close,
                label = stringResource(R.string.cancel),
                onClick = onDismiss
            )
        }
    }
}

@Composable
private fun PhotoActionRow(
    icon: ImageVector,
    label: String,
    tint: Color = PrimaryDark,
    enabled: Boolean = true,
    isLoading: Boolean = false,
    onClick: () -> Unit
) {
    Row(
        modifier = Modifier
            .fillMaxWidth()
            .clickable(enabled = enabled, onClick = onClick)
            .padding(horizontal = 20.dp, vertical = 14.dp),
        verticalAlignment = Alignment.CenterVertically
    ) {
        Box(
            modifier = Modifier
                .size(36.dp)
                .background(tint.copy(alpha = 0.1f), CircleShape),
            contentAlignment = Alignment.Center
        ) {
            if (isLoading) {
                CircularProgressIndicator(modifier = Modifier.size(18.dp))
            } else {
                Icon(
                    imageVector = icon,
                    contentDescription = null,
                    tint = tint,
                    modifier = Modifier.size(18.dp)
                )
            }
        }
        Spacer(modifier = Modifier.width(12.dp))
        Text(
            text = label,
            style = MaterialTheme.typography.bodyLarge,
            fontWeight = FontWeight.Medium,
            color = if (enabled) MaterialTheme.colorScheme.onSurface else MaterialTheme.colorScheme.onSurfaceVariant
        )
    }
}

@Composable
private fun SettingsRow(
    icon: ImageVector,
    label: String,
    value: String? = null,
    tint: Color = PrimaryDark,
    onClick: () -> Unit
) {
    SectionCard(
        modifier = Modifier
            .fillMaxWidth()
            .clickable(onClick = onClick)
    ) {
        Row(
            modifier = Modifier.fillMaxWidth(),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Box(
                modifier = Modifier
                    .size(36.dp)
                    .background(tint.copy(alpha = 0.1f), CircleShape),
                contentAlignment = Alignment.Center
            ) {
                Icon(
                    imageVector = icon,
                    contentDescription = null,
                    tint = tint,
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
}