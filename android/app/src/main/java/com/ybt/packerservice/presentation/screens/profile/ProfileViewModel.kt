package com.ybt.packerservice.presentation.screens.profile

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.ybt.packerservice.domain.model.UserProfile
import com.ybt.packerservice.domain.repository.UserRepository
import com.ybt.packerservice.util.Result
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.flow.update
import kotlinx.coroutines.launch
import javax.inject.Inject

data class ProfileUiState(
    val isLoggedIn: Boolean = false,
    val profile: UserProfile? = null,
    val isLoading: Boolean = false,
    val errorMessage: String? = null,
    val showLogoutConfirm: Boolean = false,
    val loggedOut: Boolean = false
)

@HiltViewModel
class ProfileViewModel @Inject constructor(
    private val userRepository: UserRepository
) : ViewModel() {

    private val _uiState = MutableStateFlow(ProfileUiState(isLoggedIn = userRepository.hasLocalSession()))
    val uiState: StateFlow<ProfileUiState> = _uiState.asStateFlow()

    init {
        if (userRepository.hasLocalSession()) refresh()
    }

    fun refresh() {
        if (!userRepository.hasLocalSession()) {
            _uiState.update { it.copy(isLoggedIn = false, profile = null) }
            return
        }
        viewModelScope.launch {
            _uiState.update { it.copy(isLoading = true, errorMessage = null) }
            when (val result = userRepository.fetchCurrentUser()) {
                is Result.Success -> _uiState.update {
                    it.copy(isLoggedIn = true, profile = result.data, isLoading = false)
                }
                is Result.Error -> _uiState.update {
                    it.copy(
                        isLoading = false,
                        isLoggedIn = !result.isAuthError,
                        errorMessage = if (result.isAuthError) null else result.message
                    )
                }
                Result.Loading -> Unit
            }
        }
    }

    fun requestLogoutConfirm() = _uiState.update { it.copy(showLogoutConfirm = true) }
    fun dismissLogoutConfirm() = _uiState.update { it.copy(showLogoutConfirm = false) }

    fun confirmLogout() {
        viewModelScope.launch {
            userRepository.logout()
            _uiState.update {
                it.copy(isLoggedIn = false, profile = null, showLogoutConfirm = false, loggedOut = true)
            }
        }
    }

    fun consumeLoggedOut() = _uiState.update { it.copy(loggedOut = false) }
}
