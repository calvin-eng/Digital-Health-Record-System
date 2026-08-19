package com.dhrs.app.ui.viewmodel

import androidx.annotation.StringRes
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import androidx.lifecycle.viewModelScope
import com.dhrs.app.R
import com.dhrs.app.data.remote.dto.ChildResponse
import com.dhrs.app.repository.ChildrenRepository
import com.dhrs.app.util.Resource
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch

data class MyChildrenUiState(
    val isLoading: Boolean = true,
    val children: List<ChildResponse> = emptyList(),
    @StringRes val errorRes: Int? = null,
    val isLoggedOut: Boolean = false
)

class MyChildrenViewModel(
    private val repository: ChildrenRepository
) : ViewModel() {

    private val _uiState = MutableStateFlow(MyChildrenUiState())
    val uiState: StateFlow<MyChildrenUiState> = _uiState.asStateFlow()

    init {
        loadChildren()
    }

    fun loadChildren() {
        viewModelScope.launch {
            _uiState.value = MyChildrenUiState(isLoading = true)
            when (val result = repository.getChildren()) {
                is Resource.Success -> {
                    _uiState.value = MyChildrenUiState(
                        isLoading = false,
                        children = result.data
                    )
                }
                is Resource.Error -> {
                    _uiState.value = MyChildrenUiState(
                        isLoading = false,
                        errorRes = result.messageRes,
                        isLoggedOut = result.messageRes == R.string.session_expired
                    )
                }
                is Resource.Loading -> { }
            }
        }
    }

    class Factory(private val repository: ChildrenRepository) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return MyChildrenViewModel(repository) as T
        }
    }
}
