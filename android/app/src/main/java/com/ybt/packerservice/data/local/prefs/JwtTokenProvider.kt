package com.ybt.packerservice.data.local.prefs

import android.content.Context
import android.content.SharedPreferences
import androidx.security.crypto.EncryptedSharedPreferences
import androidx.security.crypto.MasterKey
import dagger.hilt.android.qualifiers.ApplicationContext
import javax.inject.Inject
import javax.inject.Singleton

/**
 * Secure token / session storage backed by AndroidKeyStore AES-256 encryption.
 *
 * SECURITY:
 *  - JWT, refresh info, and lightweight user identity are stored ONLY here,
 *    never in plain SharedPreferences, never logged.
 *  - Uses [EncryptedSharedPreferences] with AES256_SIV key encryption and
 *    AES256_GCM value encryption (the strongest preset available).
 */
@Singleton
class JwtTokenProvider @Inject constructor(
    @ApplicationContext private val context: Context
) {

    private val masterKey: MasterKey by lazy {
        MasterKey.Builder(context)
            .setKeyScheme(MasterKey.KeyScheme.AES256_GCM)
            .build()
    }

    private val securePrefs: SharedPreferences by lazy {
        EncryptedSharedPreferences.create(
            context,
            PREFS_FILE_NAME,
            masterKey,
            EncryptedSharedPreferences.PrefKeyEncryptionScheme.AES256_SIV,
            EncryptedSharedPreferences.PrefValueEncryptionScheme.AES256_GCM
        )
    }

    fun saveToken(token: String) {
        securePrefs.edit().putString(KEY_TOKEN, token).apply()
    }

    fun getToken(): String? = securePrefs.getString(KEY_TOKEN, null)

    fun hasToken(): Boolean = !getToken().isNullOrBlank()

    fun saveUserIdentity(userId: Long, username: String) {
        securePrefs.edit()
            .putLong(KEY_USER_ID, userId)
            .putString(KEY_USERNAME, username)
            .apply()
    }

    fun getUserId(): Long = securePrefs.getLong(KEY_USER_ID, -1L)

    fun getUsername(): String? = securePrefs.getString(KEY_USERNAME, null)

    /** Clears the token and locally cached identity — used on logout / 401. */
    fun clear() {
        securePrefs.edit().clear().apply()
    }

    companion object {
        private const val PREFS_FILE_NAME = "ybt_secure_prefs"
        private const val KEY_TOKEN = "jwt_token"
        private const val KEY_USER_ID = "user_id"
        private const val KEY_USERNAME = "username"
    }
}
