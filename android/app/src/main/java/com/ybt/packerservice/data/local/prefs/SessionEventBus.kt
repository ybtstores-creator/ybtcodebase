package com.ybt.packerservice.data.local.prefs

import kotlinx.coroutines.flow.MutableSharedFlow
import kotlinx.coroutines.flow.SharedFlow
import kotlinx.coroutines.flow.asSharedFlow
import javax.inject.Inject
import javax.inject.Singleton

/**
 * Broadcasts session-level events (e.g. forced logout on 401) from the
 * network layer up to the UI/navigation layer, without the interceptor
 * needing a direct reference to NavController or ViewModels.
 */
@Singleton
class SessionEventBus @Inject constructor() {

    private val _events = MutableSharedFlow<SessionEvent>(extraBufferCapacity = 1)
    val events: SharedFlow<SessionEvent> = _events.asSharedFlow()

    fun emitForceLogout() {
        _events.tryEmit(SessionEvent.ForceLogout)
    }
}

sealed interface SessionEvent {
    data object ForceLogout : SessionEvent
}
