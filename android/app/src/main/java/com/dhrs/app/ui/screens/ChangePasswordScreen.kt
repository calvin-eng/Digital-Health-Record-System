package com.dhrs.app.ui.screens

import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.Column
import androidx.compose.foundation.layout.Spacer
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.foundation.layout.fillMaxWidth
import androidx.compose.foundation.layout.height
import androidx.compose.foundation.layout.padding
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.outlined.Visibility
import androidx.compose.material.icons.outlined.VisibilityOff
import androidx.compose.material3.ExperimentalMaterial3Api
import androidx.compose.material3.Icon
import androidx.compose.material3.IconButton
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.OutlinedTextField
import androidx.compose.material3.SnackbarHost
import androidx.compose.material3.SnackbarHostState
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.collectAsState
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.remember
import androidx.compose.runtime.setValue
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.res.stringResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.ImeAction
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.unit.dp
import androidx.lifecycle.viewmodel.compose.viewModel
import com.dhrs.app.R
import com.dhrs.app.ui.navigation.AppDrawerHost
import com.dhrs.app.ui.theme.CurvedHeader
import com.dhrs.app.ui.theme.PrimaryButton
import com.dhrs.app.ui.theme.SectionCard
import com.dhrs.app.ui.theme.Danger
import com.dhrs.app.ui.theme.White
import com.dhrs.app.ui.viewmodel.ChangePasswordViewModel

@OptIn(ExperimentalMaterial3Api::class)
@Composable
fun ChangePasswordScreen(
    onBack: () -> Unit,
    onLoggedOut: () -> Unit,
    onSaved: () -> Unit,
    viewModel: ChangePasswordViewModel = viewModel(),
    currentLanguage: String = "en",
    onToggleLanguage: () -> Unit = {}
) {
    val state by viewModel.uiState.collectAsState()
    val context = LocalContext.current
    val snackbarHostState = remember { SnackbarHostState() }
    var showCurrent by remember { mutableStateOf(false) }
    var showNew by remember { mutableStateOf(false) }
    var showConfirm by remember { mutableStateOf(false) }

    if (state.isLoggedOut) {
        onLoggedOut()
        return
    }

    val errorText = state.errorRes?.let { stringResource(it) }

    LaunchedEffect(state.errorRes) {
        errorText?.let { snackbarHostState.showSnackbar(it) }
    }

    LaunchedEffect(state.saved) {
        if (state.saved) {
            snackbarHostState.showSnackbar(context.getString(R.string.password_changed_success))
            kotlinx.coroutines.delay(800)
            onSaved()
        }
    }

    AppDrawerHost(
        currentLanguage = currentLanguage,
        onToggleLanguage = onToggleLanguage
    ) { openDrawer ->
        Column(modifier = Modifier.fillMaxSize()) {
            CurvedHeader(
                onBack = onBack,
                onMenuClick = null,
                currentLanguage = currentLanguage,
                onToggleLanguage = onToggleLanguage
            ) {
            Column {
                Text(
                    text = stringResource(R.string.change_password),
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
                SectionCard {
                    OutlinedTextField(
                        value = state.currentPassword,
                        onValueChange = viewModel::onCurrentPasswordChanged,
                        label = { Text(stringResource(R.string.current_password)) },
isError = state.currentPasswordErrorRes != null,
                                supportingText = state.currentPasswordErrorRes?.let { res -> { Text(stringResource(res), color = Danger) } },
                        singleLine = true,
                        visualTransformation = if (showCurrent) VisualTransformation.None else PasswordVisualTransformation(),
                        trailingIcon = {
                            PasswordToggle(
                                show = showCurrent,
                                onToggle = { showCurrent = !showCurrent }
                            )
                        },
                        keyboardOptions = KeyboardOptions(
                            keyboardType = KeyboardType.Password,
                            imeAction = ImeAction.Next
                        ),
                        modifier = Modifier.fillMaxWidth(),
                        enabled = !state.isSaving
                    )

                    Spacer(modifier = Modifier.height(12.dp))

                    OutlinedTextField(
                        value = state.newPassword,
                        onValueChange = viewModel::onNewPasswordChanged,
                        label = { Text(stringResource(R.string.new_password)) },
isError = state.newPasswordErrorRes != null,
                                supportingText = state.newPasswordErrorRes?.let { res -> { Text(stringResource(res), color = Danger) } },
                        singleLine = true,
                        visualTransformation = if (showNew) VisualTransformation.None else PasswordVisualTransformation(),
                        trailingIcon = {
                            PasswordToggle(
                                show = showNew,
                                onToggle = { showNew = !showNew }
                            )
                        },
                        keyboardOptions = KeyboardOptions(
                            keyboardType = KeyboardType.Password,
                            imeAction = ImeAction.Next
                        ),
                        modifier = Modifier.fillMaxWidth(),
                        enabled = !state.isSaving
                    )

                    Spacer(modifier = Modifier.height(12.dp))

                    OutlinedTextField(
                        value = state.confirmPassword,
                        onValueChange = viewModel::onConfirmPasswordChanged,
                        label = { Text(stringResource(R.string.confirm_password)) },
isError = state.confirmPasswordErrorRes != null,
                                supportingText = state.confirmPasswordErrorRes?.let { res -> { Text(stringResource(res), color = Danger) } },
                        singleLine = true,
                        visualTransformation = if (showConfirm) VisualTransformation.None else PasswordVisualTransformation(),
                        trailingIcon = {
                            PasswordToggle(
                                show = showConfirm,
                                onToggle = { showConfirm = !showConfirm }
                            )
                        },
                        keyboardOptions = KeyboardOptions(
                            keyboardType = KeyboardType.Password,
                            imeAction = ImeAction.Done
                        ),
                        modifier = Modifier.fillMaxWidth(),
                        enabled = !state.isSaving
                    )
                }

                Spacer(modifier = Modifier.height(16.dp))

                PrimaryButton(
                    onClick = viewModel::save,
                    text = stringResource(
                        if (state.isSaving) R.string.saving else R.string.save
                    ),
                    enabled = !state.isSaving
                )
            }

            SnackbarHost(
                hostState = snackbarHostState,
                modifier = Modifier.align(Alignment.BottomCenter)
            )
        }
        }
    }
}

@Composable
private fun PasswordToggle(show: Boolean, onToggle: () -> Unit) {
    IconButton(onClick = onToggle) {
        Icon(
            imageVector = if (show) {
                Icons.Outlined.VisibilityOff
            } else {
                Icons.Outlined.Visibility
            },
            contentDescription = stringResource(
                if (show) R.string.hide_password else R.string.show_password
            ),
            tint = MaterialTheme.colorScheme.onSurfaceVariant
        )
    }
}