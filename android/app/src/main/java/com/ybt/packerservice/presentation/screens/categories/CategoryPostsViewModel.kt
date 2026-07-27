package com.ybt.packerservice.presentation.screens.categories

import androidx.lifecycle.SavedStateHandle
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.ybt.packerservice.domain.model.Post
import com.ybt.packerservice.domain.repository.PostRepository
import com.ybt.packerservice.presentation.navigation.Screen
import com.ybt.packerservice.util.Result
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import javax.inject.Inject

data class CategoryPostsUiState(
    val posts: List<Post> = emptyList(),
    val isLoading: Boolean = true,
    val errorMessage: String? = null,
    val categoryId: Long = 0L
)

@HiltViewModel
class CategoryPostsViewModel @Inject constructor(
    private val postRepository: PostRepository,
    savedStateHandle: SavedStateHandle
) : ViewModel() {

    private val categoryId: Long = checkNotNull(savedStateHandle.get<Long>(Screen.ARG_ID))

    private val _uiState = MutableStateFlow(CategoryPostsUiState(categoryId = categoryId))
    val uiState: StateFlow<CategoryPostsUiState> = _uiState.asStateFlow()

    init {
        load()
    }

    fun load() {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, errorMessage = null) }
            when (val result = postRepository.getPosts(page = 1, categoryId = categoryId)) {
                is Result.Success -> _uiState.update { it.copy(posts = result.data, isLoading = false) }
                is Result.Error -> _uiState.update { it.copy(isLoading = false, errorMessage = result.message) }
                Result.Loading -> Unit
            }
        }
    }
}
