package com.ybt.packerservice.data.repository

import com.squareup.moshi.Moshi
import com.ybt.packerservice.data.local.cache.PostDao
import com.ybt.packerservice.data.local.prefs.JwtTokenProvider
import com.ybt.packerservice.data.local.prefs.SessionEventBus
import com.ybt.packerservice.data.remote.api.WordPressApi
import com.ybt.packerservice.data.remote.dto.JwtTokenRequestDto
import com.ybt.packerservice.data.remote.dto.LostPasswordRequestDto
import com.ybt.packerservice.data.remote.dto.RegisterRequestDto
import com.ybt.packerservice.data.remote.dto.UpdateProfileRequestDto
import com.ybt.packerservice.data.remote.dto.WpErrorDto
import com.ybt.packerservice.data.remote.dto.WpUserMeDto
import com.ybt.packerservice.domain.model.UserProfile
import com.ybt.packerservice.domain.repository.UserRepository
import com.ybt.packerservice.util.Result
import com.ybt.packerservice.util.toFriendlyMessage
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.SupervisorJob
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.launch
import okhttp3.ResponseBody
import retrofit2.Response
import javax.inject.Inject
import javax.inject.Singleton

@Singleton
class UserRepositoryImpl @Inject constructor(
    private val api: WordPressApi,
    private val tokenProvider: JwtTokenProvider,
    private val postDao: PostDao,
    private val sessionEventBus: SessionEventBus,
    private val moshi: Moshi
) : UserRepository {

    private val repoScope = CoroutineScope(SupervisorJob() + Dispatchers.IO)

    private val _currentUser = MutableStateFlow<UserProfile?>(null)
    override val currentUser: StateFlow<UserProfile?> = _currentUser

    init {
        // React to forced logout (401) from anywhere in the app.
        repoScope.launch {
            sessionEventBus.events.collect {
                clearLocalSession()
            }
        }
    }

    override fun hasLocalSession(): Boolean = tokenProvider.hasToken()

    override suspend fun login(username: String, password: String): Result<UserProfile> {
        return try {
            val response = api.login(JwtTokenRequestDto(username, password))
            if (response.isSuccessful) {
                val body = response.body()
                val token = body?.token
                if (token.isNullOrBlank()) {
                    Result.Error(body?.message?.stripWpTags() ?: "Login failed. Please check your credentials.")
                } else {
                    tokenProvider.saveToken(token)
                    // Fetch full profile (roles/capabilities are never requested/exposed).
                    when (val profileResult = fetchCurrentUser()) {
                        is Result.Success -> {
                            tokenProvider.saveUserIdentity(profileResult.data.id, profileResult.data.username)
                            profileResult
                        }
                        is Result.Error -> {
                            tokenProvider.clear()
                            profileResult
                        }
                        Result.Loading -> Result.Loading
                    }
                }
            } else {
                Result.Error(parseError(response.errorBody())?.stripWpTags() ?: "Invalid username or password.")
            }
        } catch (e: Exception) {
            Result.Error(e.toFriendlyMessage())
        }
    }

    override suspend fun register(
        username: String,
        email: String,
        password: String,
        name: String
    ): Result<UserProfile> {
        return try {
            val response = api.register(RegisterRequestDto(username, email, password, name))
            if (response.isSuccessful) {
                // Auto-login after successful registration.
                login(username, password)
            } else {
                Result.Error(parseError(response.errorBody())?.stripWpTags() ?: "Registration failed. Please try again.")
            }
        } catch (e: Exception) {
            Result.Error(e.toFriendlyMessage())
        }
    }

    override suspend fun validateSession(): Result<UserProfile> {
        if (!tokenProvider.hasToken()) return Result.Error("Not signed in.", isAuthError = true)
        return try {
            val response = api.validateToken()
            if (response.isSuccessful) {
                fetchCurrentUser()
            } else {
                clearLocalSession()
                Result.Error("Session expired. Please sign in again.", isAuthError = true)
            }
        } catch (e: Exception) {
            Result.Error(e.toFriendlyMessage())
        }
    }

    override suspend fun fetchCurrentUser(): Result<UserProfile> {
        return try {
            val response = api.getCurrentUser()
            if (response.isSuccessful) {
                val body = response.body()
                if (body != null) {
                    val profile = body.toDomain()
                    _currentUser.value = profile
                    Result.Success(profile)
                } else {
                    Result.Error("Could not load your profile.")
                }
            } else if (response.code() == 401) {
                clearLocalSession()
                Result.Error("Session expired. Please sign in again.", isAuthError = true)
            } else {
                Result.Error("Could not load your profile.")
            }
        } catch (e: Exception) {
            Result.Error(e.toFriendlyMessage())
        }
    }

    override suspend fun updateProfile(name: String, description: String): Result<UserProfile> {
        return try {
            val response = api.updateCurrentUser(UpdateProfileRequestDto(name, description))
            if (response.isSuccessful) {
                val body = response.body()
                if (body != null) {
                    val profile = body.toDomain()
                    _currentUser.value = profile
                    Result.Success(profile)
                } else {
                    Result.Error("Could not update your profile.")
                }
            } else if (response.code() == 401) {
                clearLocalSession()
                Result.Error("Session expired. Please sign in again.", isAuthError = true)
            } else {
                Result.Error("Could not update your profile. Please try again.")
            }
        } catch (e: Exception) {
            Result.Error(e.toFriendlyMessage())
        }
    }

    override suspend fun requestPasswordReset(userLogin: String): Result<Unit> {
        return try {
            val response = api.lostPassword(LostPasswordRequestDto(userLogin))
            if (response.isSuccessful) {
                Result.Success(Unit)
            } else {
                Result.Error(parseError(response.errorBody())?.stripWpTags() ?: "Could not send reset link. Please check the username/email.")
            }
        } catch (e: Exception) {
            Result.Error(e.toFriendlyMessage())
        }
    }

    override suspend fun logout() {
        clearLocalSession()
    }

    /** Clears token, in-memory user, and the public post cache — per security requirements. */
    private suspend fun clearLocalSession() {
        tokenProvider.clear()
        _currentUser.value = null
        postDao.clearAll()
    }

    private fun parseError(errorBody: ResponseBody?): String? {
        return try {
            val json = errorBody?.string() ?: return null
            val adapter = moshi.adapter(WpErrorDto::class.java)
            adapter.fromJson(json)?.message
        } catch (e: Exception) {
            null
        }
    }

    private fun String.stripWpTags(): String = this.replace(Regex("<[^>]*>"), "")
}

private fun WpUserMeDto.toDomain(): UserProfile = UserProfile(
    id = id,
    displayName = name.orEmpty(),
    username = username.orEmpty(),
    email = email.orEmpty(),
    description = description.orEmpty(),
    avatarUrl = avatarUrls?.values?.lastOrNull()
)
