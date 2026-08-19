package com.dhrs.app

import android.app.Application
import com.dhrs.app.data.local.LanguageManager
import com.dhrs.app.data.local.ServerUrlManager
import com.dhrs.app.data.local.ThemeManager
import com.dhrs.app.data.local.TokenManager
import com.dhrs.app.data.remote.NetworkModule

class DHRSApplication : Application() {

    lateinit var tokenManager: TokenManager
        private set

    lateinit var serverUrlManager: ServerUrlManager
        private set

    lateinit var networkModule: NetworkModule
        private set

    val languageManager: LanguageManager by lazy { LanguageManager(this) }

    val themeManager: ThemeManager by lazy { ThemeManager(this) }

    override fun onCreate() {
        super.onCreate()
        tokenManager = TokenManager(this)
        serverUrlManager = ServerUrlManager(this, BuildConfig.API_BASE_URL)
        networkModule = NetworkModule(tokenManager, serverUrlManager)
    }
}