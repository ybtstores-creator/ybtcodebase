package com.ybt.packerservice

import androidx.lifecycle.ViewModel
import androidx.lifecycle.viewModelScope
import com.ybt.packerservice.data.local.prefs.SessionEvent
import com.ybt.packerservice.data.local.prefs.SessionEventBus
import com.ybt.packerservice.data.local.prefs.ThemePreferenceStore
import com.ybt.packerservice.presentation.theme.ThemeMode
import dagger.hilt.android.lifecycle.HiltViewModel
import kotlinx.coroutines.flow.SharedFlow
import kotlinx.coroutines.flow.SharingStarted
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.stateIn
import javax.inject.Inject

@HiltViewModel
class MainViewModel @Inject constructor(
    themePreferenceStore: ThemePreferenceStore,
    sessionEventBus: SessionEventBus
) : ViewModel() {

    val themeMode: StateFlow<ThemeMode> = themePreferenceStore.themeMode
        .stateIn(viewModelScope, SharingStarted.WhileSubscribed(5000), ThemeMode.SYSTEM)

    val sessionEvents: SharedFlow<SessionEvent> = sessionEventBus.events
}
