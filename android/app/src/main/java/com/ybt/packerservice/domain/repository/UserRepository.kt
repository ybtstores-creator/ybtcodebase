package com.ybt.packerservice.domain.repository

import com.ybt.packerservice.domain.model.UserProfile
import com.ybt.packerservice.util.Result
import kotlinx.coroutines.flow.StateFlow

interface UserRepository {

    /** True if a JWT is present locally (does not guarantee it's still valid server-side). */
    fun hasLocalSession(): Boolean

    val currentUser: StateFlow<UserProfile?>

    suspend fun login(username: String, password: String): Result<UserProfile>

    suspend fun register(
        username: String,
        email: String,
        password: String,
        name: String
    ): Result<UserProfile>

    /** Validates the stored JWT against the server; clears it locally if invalid. */
    suspend fun validateSession(): Result<UserProfile>

    suspend fun fetchCurrentUser(): Result<UserProfile>

    suspend fun updateProfile(name: String, description: String): Result<UserProfile>

    suspend fun requestPasswordReset(userLogin: String): Result<Unit>

    suspend fun logout()
}
