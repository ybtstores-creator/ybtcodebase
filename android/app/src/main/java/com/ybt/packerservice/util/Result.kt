package com.ybt.packerservice.util

/** Generic wrapper for network/repository results surfaced to the UI layer. */
sealed class Result<out T> {
    data class Success<T>(val data: T) : Result<T>()
    data class Error(val message: String, val isAuthError: Boolean = false) : Result<Nothing>()
    data object Loading : Result<Nothing>()
}

/** Friendly error message mapper — never leaks raw exception internals to the UI. */
fun Throwable.toFriendlyMessage(): String = when (this) {
    is java.net.UnknownHostException, is java.net.ConnectException ->
        "No internet connection. Please check your network and try again."
    is java.net.SocketTimeoutException ->
        "The request timed out. Please try again."
    else -> message?.takeIf { it.isNotBlank() } ?: "Something went wrong. Please try again."
}
