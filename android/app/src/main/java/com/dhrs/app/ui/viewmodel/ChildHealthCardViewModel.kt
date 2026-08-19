package com.dhrs.app.ui.viewmodel

import androidx.annotation.StringRes
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.dhrs.app.R
import com.dhrs.app.data.remote.dto.BadgeDto
import com.dhrs.app.data.remote.dto.ChildSummaryInfo
import com.dhrs.app.data.remote.dto.HealthSummaryDto
import com.dhrs.app.repository.ChildHealthRepository
import com.dhrs.app.util.Resource
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class ChildHealthCardUiState(
    val isLoading: Boolean = true,
    val childInfo: ChildSummaryInfo? = null,
    val summary: HealthSummaryDto? = null,
    val badges: List<BadgeDto> = emptyList(),
    val newlyAwardedBadges: List<BadgeDto> = emptyList(),
    @StringRes val errorRes: Int? = null,
    val isLoggedOut: Boolean = false
)

class ChildHealthCardViewModel(
    private val repository: ChildHealthRepository
) : ViewModel() {

    private val _uiState = MutableStateFlow(ChildHealthCardUiState())
    val uiState: StateFlow<ChildHealthCardUiState> = _uiState.asStateFlow()

    fun loadSummary(childId: Int) {
        viewModelScope.launch {
            _uiState.value = ChildHealthCardUiState(isLoading = true)
            when (val result = repository.getHealthSummary(childId)) {
                is Resource.Success -> {
                    _uiState.value = ChildHealthCardUiState(
                        isLoading = false,
                        childInfo = result.data.child,
                        summary = result.data.summary,
                        badges = result.data.badges,
                        newlyAwardedBadges = result.data.newlyAwardedBadges
                    )
                }
                is Resource.Error -> {
                    _uiState.value = ChildHealthCardUiState(
                        isLoading = false,
                        errorRes = result.messageRes,
                        isLoggedOut = result.messageRes == R.string.session_expired
                    )
                }
                is Resource.Loading -> { }
            }
        }
    }

    fun clearNewlyAwardedBadges() {
        _uiState.value = _uiState.value.copy(newlyAwardedBadges = emptyList())
    }

    class Factory(
        private val repository: ChildHealthRepository
    ) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return ChildHealthCardViewModel(repository) as T
        }
    }
}