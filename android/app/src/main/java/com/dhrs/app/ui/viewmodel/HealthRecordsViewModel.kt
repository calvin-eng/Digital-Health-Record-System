package com.dhrs.app.ui.viewmodel

import androidx.annotation.StringRes
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.dhrs.app.R
import com.dhrs.app.data.remote.dto.MaternalProgressResponse
import com.dhrs.app.data.remote.dto.MaternalRecordResponse
import com.dhrs.app.repository.MaternalRecordsRepository
import com.dhrs.app.util.Resource
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class HealthRecordsUiState(
    val isLoading: Boolean = true,
    val records: List<MaternalRecordResponse> = emptyList(),
    val progress: MaternalProgressResponse? = null,
    @StringRes val errorRes: Int? = null,
    val isLoggedOut: Boolean = false
)

class HealthRecordsViewModel(
    private val repository: MaternalRecordsRepository
) : ViewModel() {

    private val _uiState = MutableStateFlow(HealthRecordsUiState())
    val uiState: StateFlow<HealthRecordsUiState> = _uiState.asStateFlow()

    init {
        loadData()
    }

    fun loadData() {
        viewModelScope.launch {
            _uiState.value = HealthRecordsUiState(isLoading = true)
            when (val result = repository.getRecords()) {
                is Resource.Success -> {
                    val progressResult = repository.getProgress()
                    val loggedOut = (progressResult as? Resource.Error)
                        ?.messageRes == R.string.session_expired
                    _uiState.value = HealthRecordsUiState(
                        isLoading = false,
                        records = result.data,
                        progress = (progressResult as? Resource.Success)?.data,
                        isLoggedOut = loggedOut
                    )
                }
                is Resource.Error -> {
                    _uiState.value = HealthRecordsUiState(
                        isLoading = false,
                        errorRes = result.messageRes,
                        isLoggedOut = result.messageRes == R.string.session_expired
                    )
                }
                is Resource.Loading -> { }
            }
        }
    }

    class Factory(private val repository: MaternalRecordsRepository) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return HealthRecordsViewModel(repository) as T
        }
    }
}
