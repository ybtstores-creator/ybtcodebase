package com.ybt.packerservice

import android.app.Application
import dagger.hilt.android.HiltAndroidApp
import timber.log.Timber

@HiltAndroidApp
class YbtApplication : Application() {
    override fun onCreate() {
        super.onCreate()
        if (BuildConfig.DEBUG) {
            // SECURITY: Timber is used only for non-sensitive debug logs. Tokens,
            // passwords, and emails are never passed to any log call in this app.
            Timber.plant(Timber.DebugTree())
        }
    }
}
