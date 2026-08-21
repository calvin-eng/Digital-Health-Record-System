package com.dhrs.app.ui.viewmodel

import androidx.annotation.StringRes
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.dhrs.app.R
import com.dhrs.app.repository.TreatmentRequestsRepository
import com.dhrs.app.util.Resource
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch

data class TreatmentRequestUiState(
    val isSubmitting: Boolean = false,
    @StringRes val messageRes: Int? = null,
    @StringRes val errorRes: Int? = null,
    val isLoggedOut: Boolean = false
)

class TreatmentRequestViewModel(
    private val repository: TreatmentRequestsRepository
) : ViewModel() {
    private val _uiState = MutableStateFlow(TreatmentRequestUiState())
    val uiState: StateFlow<TreatmentRequestUiState> = _uiState.asStateFlow()

    fun submit(reason: String, notes: String?, preferredDate: String) {
        viewModelScope.launch {
            _uiState.update { it.copy(isSubmitting = true, messageRes = null, errorRes = null) }
            when (val result = repository.submit(reason, notes, preferredDate)) {
                is Resource.Success -> _uiState.update {
                    it.copy(isSubmitting = false, messageRes = result.data)
                }
                is Resource.Error -> _uiState.update {
                    it.copy(
                        isSubmitting = false,
                        errorRes = result.messageRes,
                        isLoggedOut = result.messageRes == R.string.session_expired
                    )
                }
                is Resource.Loading -> Unit
            }
        }
    }

    fun clearMessage() {
        _uiState.update { it.copy(messageRes = null, errorRes = null) }
    }

    class Factory(private val repository: TreatmentRequestsRepository) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return TreatmentRequestViewModel(repository) as T
        }
    }
}
