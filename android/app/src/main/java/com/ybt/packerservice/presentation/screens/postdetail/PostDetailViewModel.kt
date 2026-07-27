package com.ybt.packerservice.presentation.screens.postdetail

import androidx.lifecycle.SavedStateHandle
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.ybt.packerservice.domain.model.Comment
import com.ybt.packerservice.domain.model.Post
import com.ybt.packerservice.domain.repository.PostRepository
import com.ybt.packerservice.domain.repository.UserRepository
import com.ybt.packerservice.presentation.navigation.Screen
import com.ybt.packerservice.util.Result
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import javax.inject.Inject

data class PostDetailUiState(
    val post: Post? = null,
    val comments: List<Comment> = emptyList(),
    val isLoading: Boolean = true,
    val isCommentsLoading: Boolean = false,
    val errorMessage: String? = null,
    val isLoggedIn: Boolean = false,
    val commentDraft: String = ""
)

@HiltViewModel
class PostDetailViewModel @Inject constructor(
    private val postRepository: PostRepository,
    private val userRepository: UserRepository,
    savedStateHandle: SavedStateHandle
) : ViewModel() {

    private val postId: Long = checkNotNull(savedStateHandle.get<Long>(Screen.ARG_ID))

    private val _uiState = MutableStateFlow(PostDetailUiState(isLoggedIn = userRepository.hasLocalSession()))
    val uiState: StateFlow<PostDetailUiState> = _uiState.asStateFlow()

    init {
        loadPost()
    }

    fun loadPost() {
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, errorMessage = null) }
            when (val result = postRepository.getPostById(postId)) {
                is Result.Success -> {
                    _uiState.update { it.copy(post = result.data, isLoading = false) }
                    loadComments()
                }
                is Result.Error -> _uiState.update { it.copy(isLoading = false, errorMessage = result.message) }
                Result.Loading -> Unit
            }
        }
    }

    private fun loadComments() {
        viewModelScope.launch {
            _uiState.update { it.copy(isCommentsLoading = true) }
            when (val result = postRepository.getComments(postId)) {
                is Result.Success -> _uiState.update { it.copy(comments = result.data, isCommentsLoading = false) }
                is Result.Error -> _uiState.update { it.copy(isCommentsLoading = false) }
                Result.Loading -> Unit
            }
        }
    }

    fun onCommentDraftChange(v: String) {
        _uiState.update { it.copy(commentDraft = v) }
    }
}
