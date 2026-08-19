package com.dhrs.app.util

import androidx.annotation.StringRes

sealed class Resource<out T> {
    data object Loading : Resource<Nothing>()
    data class Success<T>(val data: T) : Resource<T>()
    data class Error(@StringRes val messageRes: Int) : Resource<Nothing>()
}