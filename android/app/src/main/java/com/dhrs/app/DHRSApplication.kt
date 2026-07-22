package com.dhrs.app

import android.app.Application
import com.dhrs.app.data.local.LanguageManager
import com.dhrs.app.data.local.TokenManager
import com.dhrs.app.data.remote.NetworkModule

class DHRSApplication : Application() {

    lateinit var tokenManager: TokenManager
        private set

    lateinit var networkModule: NetworkModule
        private set

    val languageManager: LanguageManager by lazy { LanguageManager(this) }

    override fun onCreate() {
        super.onCreate()
        tokenManager = TokenManager(this)
        networkModule = NetworkModule(tokenManager)
    }
}
