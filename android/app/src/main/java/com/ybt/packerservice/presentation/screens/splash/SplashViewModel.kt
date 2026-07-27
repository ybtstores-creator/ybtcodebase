package com.ybt.packerservice.presentation.screens.splash

import androidx.compose.runtime.getValue
import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.ybt.packerservice.domain.repository.UserRepository
import com.ybt.packerservice.util.Result
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import kotlinx.coroutines.launch
import javax.inject.Inject

sealed interface SplashDestination {
    data object Loading : SplashDestination
    data object Welcome : SplashDestination
    data object Home : SplashDestination
}

@HiltViewModel
class SplashViewModel @Inject constructor(
    private val userRepository: UserRepository
) : ViewModel() {

    private val _destination = MutableStateFlow<SplashDestination>(SplashDestination.Loading)
    val destination: StateFlow<SplashDestination> = _destination.asStateFlow()

    init {
        decideRoute()
    }

    private fun decideRoute() {
        viewModelScope.launch {
            if (!userRepository.hasLocalSession()) {
                _destination.value = SplashDestination.Welcome
                return@launch
            }
            when (userRepository.validateSession()) {
                is Result.Success -> _destination.value = SplashDestination.Home
                is Result.Error -> _destination.value = SplashDestination.Welcome
                Result.Loading -> Unit
            }
        }
    }
}
