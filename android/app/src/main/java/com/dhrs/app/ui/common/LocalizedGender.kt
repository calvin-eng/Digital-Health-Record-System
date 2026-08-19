package com.dhrs.app.ui.common

import androidx.compose.runtime.Composable
import androidx.compose.ui.res.stringResource
import com.dhrs.app.R

@Composable
fun localizedGender(gender: String): String = when (gender.lowercase()) {
    "male", "m" -> stringResource(R.string.gender_male)
    "female", "f" -> stringResource(R.string.gender_female)
    else -> gender
}