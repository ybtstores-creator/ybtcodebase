package com.ybt.packerservice.data.remote.interceptor

import com.ybt.packerservice.data.local.prefs.JwtTokenProvider
import com.ybt.packerservice.data.local.prefs.SessionEventBus
import okhttp3.Interceptor
import okhttp3.Response
import javax.inject.Inject
import javax.inject.Singleton

/**
 * Endpoints that must NEVER receive an Authorization header, even if a
 * token happens to be present (login/register/lost-password/public reads).
 */
private val NO_AUTH_PATH_SEGMENTS = listOf(
    "jwt-auth/v1/token",
    "wp/v2/users/register",
    "wp/v2/users/lost-password"
)

/**
 * Attaches `Authorization: Bearer <token>` to authenticated requests and
 * reacts to 401 Unauthorized by forcing a logout (clearing token/user data)
 * and notifying the UI layer via [SessionEventBus] to redirect to Welcome.
 *
 * SECURITY: never logs the token, header value, or request/response bodies.
 */
@Singleton
class AuthInterceptor @Inject constructor(
    private val tokenProvider: JwtTokenProvider,
    private val sessionEventBus: SessionEventBus
) : Interceptor {

    override fun intercept(chain: Interceptor.Chain): Response {
        val originalRequest = chain.request()
        val path = originalRequest.url.encodedPath

        val shouldSkipAuth = NO_AUTH_PATH_SEGMENTS.any { path.contains(it) }
        val token = tokenProvider.getToken()

        val request = if (!shouldSkipAuth && !token.isNullOrBlank()) {
            originalRequest.newBuilder()
                .header("Authorization", "Bearer $token")
                .build()
        } else {
            originalRequest
        }

        val response = chain.proceed(request)

        if (response.code == 401 && !shouldSkipAuth) {
            // Auto-logout: clear token + user identity. Room cache clearing is
            // handled by the repository layer when it observes the ForceLogout event.
            tokenProvider.clear()
            sessionEventBus.emitForceLogout()
        }

        return response
    }
}
