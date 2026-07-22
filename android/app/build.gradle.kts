plugins {
    alias(libs.plugins.android.application)
    alias(libs.plugins.kotlin.android)
}

android {
    namespace = "com.dhrs.app"
    compileSdk = 34

    defaultConfig {
        applicationId = "com.dhrs.app"
        minSdk = 26
        targetSdk = 34
        versionCode = 1
        versionName = "1.0"

        testInstrumentationRunner = "androidx.test.runner.AndroidJUnitRunner"
        vectorDrawables {
            useSupportLibrary = true
        }
    }

    buildTypes {
        release {
            isMinifyEnabled = false
            proguardFiles(
                getDefaultProguardFile("proguard-android-optimize.txt"),
                "proguard-rules.pro"
            )
        }
    }

    /**
     * API base URL for Retrofit.
     *
     * Default (physical device on LAN): http://192.168.1.24:8005/api/
     * Emulator:                         ./gradlew assembleDebug -PapiBaseUrl=http://10.0.2.2:8005/api/
     *
     * 10.0.2.2 = Android emulator's alias for the host machine loopback.
     * 192.168.1.24 = developer PC LAN IP for physical device testing (Samsung SM-A217F).
     */
    val apiBaseUrl: String = project.findProperty("apiBaseUrl")?.toString()
        ?: "http://192.168.1.24:8005/api/"

    androidComponents {
        onVariants { variant ->
            variant.buildConfigFields.put(
                "API_BASE_URL",
                com.android.build.api.variant.BuildConfigField(
                    "String",
                    "\"$apiBaseUrl\"",
                    "API base URL"
                )
            )
        }
    }

    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }

    kotlinOptions {
        jvmTarget = "17"
    }

    buildFeatures {
        compose = true
        buildConfig = true
    }

    composeOptions {
        kotlinCompilerExtensionVersion = libs.versions.compose.compiler.get()
    }

    packaging {
        resources {
            excludes += "/META-INF/{AL2.0,LGPL2.1}"
        }
    }
}

dependencies {
    implementation(libs.androidx.core.ktx)
    implementation(libs.androidx.lifecycle.runtime.ktx)
    implementation(libs.androidx.lifecycle.viewmodel.compose)
    implementation(libs.androidx.lifecycle.runtime.compose)
    implementation(libs.androidx.activity.compose)

    // Compose
    implementation(platform(libs.androidx.compose.bom))
    implementation(libs.androidx.ui)
    implementation(libs.androidx.ui.graphics)
    implementation(libs.androidx.ui.tooling.preview)
    implementation(libs.androidx.material3)
    implementation(libs.androidx.material.icons.extended)
    debugImplementation(libs.androidx.ui.tooling)

    // Navigation
    implementation(libs.androidx.navigation.compose)

    // Retrofit + Moshi
    implementation(libs.retrofit)
    implementation(libs.retrofit.converter.moshi)
    implementation(libs.moshi)
    implementation(libs.moshi.kotlin)
    implementation(libs.okhttp)
    implementation(libs.okhttp.logging)

    // Coroutines
    implementation(libs.kotlinx.coroutines.core)
    implementation(libs.kotlinx.coroutines.android)

    // DataStore
    implementation(libs.datastore.preferences)

    // Coil (image loading)
    implementation(libs.coil.compose)

    // AppCompat (locale support)
    implementation("androidx.appcompat:appcompat:1.7.0")

    // Google Fonts
    implementation("androidx.compose.ui:ui-text-google-fonts")
}
