package com.ybt.packerservice.presentation.screens.editprofile

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.ybt.packerservice.domain.repository.UserRepository
import com.ybt.packerservice.domain.usecase.UpdateProfileUseCase
import com.ybt.packerservice.util.Constants
import com.ybt.packerservice.util.Result
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import javax.inject.Inject

data class EditProfileUiState(
    val name: String = "",
    val description: String = "",
    val isLoading: Boolean = false,
    val errorMessage: String? = null,
    val saveSuccess: Boolean = false
)

@HiltViewModel
class EditProfileViewModel @Inject constructor(
    private val userRepository: UserRepository,
    private val updateProfileUseCase: UpdateProfileUseCase
) : ViewModel() {

    private val _uiState = MutableStateFlow(EditProfileUiState())
    val uiState: StateFlow<EditProfileUiState> = _uiState.asStateFlow()

    init {
        val current = userRepository.currentUser.value
        if (current != null) {
            _uiState.update { it.copy(name = current.displayName, description = current.description) }
        }
    }

    fun onNameChange(v: String) = _uiState.update { it.copy(name = v, errorMessage = null) }

    fun onDescriptionChange(v: String) {
        if (v.length <= Constants.BIO_MAX_LENGTH) {
            _uiState.update { it.copy(description = v, errorMessage = null) }
        }
    }

    fun save() {
        val state = _uiState.value
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, errorMessage = null) }
            when (val result = updateProfileUseCase(state.name, state.description)) {
                is Result.Success -> _uiState.update { it.copy(isLoading = false, saveSuccess = true) }
                is Result.Error -> _uiState.update { it.copy(isLoading = false, errorMessage = result.message) }
                Result.Loading -> Unit
            }
        }
    }

    fun consumeSaveSuccess() = _uiState.update { it.copy(saveSuccess = false) }
}
