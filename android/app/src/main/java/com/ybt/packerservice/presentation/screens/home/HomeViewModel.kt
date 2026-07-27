package com.ybt.packerservice.presentation.screens.home

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.ybt.packerservice.data.local.connectivity.ConnectivityObserver
import com.ybt.packerservice.domain.model.Post
import com.ybt.packerservice.domain.repository.PostRepository
import com.ybt.packerservice.util.Constants
import com.ybt.packerservice.util.Result
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.SharingStarted
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.stateIn
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import javax.inject.Inject

data class HomeUiState(
    val posts: List<Post> = emptyList(),
    val isInitialLoading: Boolean = true,
    val isRefreshing: Boolean = false,
    val isLoadingMore: Boolean = false,
    val errorMessage: String? = null,
    val endReached: Boolean = false,
    val currentPage: Int = 1
)

@HiltViewModel
class HomeViewModel @Inject constructor(
    private val postRepository: PostRepository,
    connectivityObserver: ConnectivityObserver
) : ViewModel() {

    private val _uiState = MutableStateFlow(HomeUiState())
    val uiState: StateFlow<HomeUiState> = _uiState.asStateFlow()

    val isOnline: StateFlow<Boolean> = connectivityObserver.observe()
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5000), true)

    init {
        loadInitial()
    }

    fun loadInitial() {
        viewModelScope.launch {
            _uiState.update { it.copy(isInitialLoading = true, errorMessage = null) }
            when (val result = postRepository.getPosts(page = 1, pageSize = Constants.DEFAULT_PAGE_SIZE)) {
                is Result.Success -> _uiState.update {
                    it.copy(
                        posts = result.data,
                        isInitialLoading = false,
                        currentPage = 1,
                        endReached = result.data.isEmpty()
                    )
                }
                is Result.Error -> {
                    // Fall back to cached posts (offline / server error) if any exist.
                    val cached = _uiState.value.posts
                    _uiState.update {
                        it.copy(
                            isInitialLoading = false,
                            errorMessage = if (cached.isEmpty()) result.message else null
                        )
                    }
                }
                Result.Loading -> Unit
            }
        }
    }

    fun refresh() {
        viewModelScope.launch {
            _uiState.update { it.copy(isRefreshing = true, errorMessage = null) }
            when (val result = postRepository.getPosts(page = 1, pageSize = Constants.DEFAULT_PAGE_SIZE)) {
                is Result.Success -> _uiState.update {
                    it.copy(posts = result.data, isRefreshing = false, currentPage = 1, endReached = result.data.isEmpty())
                }
                is Result.Error -> _uiState.update { it.copy(isRefreshing = false, errorMessage = result.message) }
                Result.Loading -> Unit
            }
        }
    }

    fun loadNextPage() {
        val state = _uiState.value
        if (state.isLoadingMore || state.endReached || state.isInitialLoading) return
        viewModelScope.launch {
            _uiState.update { it.copy(isLoadingMore = true) }
            val nextPage = state.currentPage + 1
            when (val result = postRepository.getPosts(page = nextPage, pageSize = Constants.DEFAULT_PAGE_SIZE)) {
                is Result.Success -> _uiState.update {
                    it.copy(
                        posts = it.posts + result.data,
                        isLoadingMore = false,
                        currentPage = nextPage,
                        endReached = result.data.isEmpty()
                    )
                }
                is Result.Error -> _uiState.update { it.copy(isLoadingMore = false, endReached = true) }
                Result.Loading -> Unit
            }
        }
    }
}
