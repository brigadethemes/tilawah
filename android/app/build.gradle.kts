plugins {
    id("com.android.application")
    id("org.jetbrains.kotlin.android")
}

android {
    namespace = "com.brigadethemes.tilawah"
    compileSdk = 35

    defaultConfig {
        applicationId = "com.brigadethemes.tilawah"
        minSdk = 24
        targetSdk = 35
        // Every GitHub build gets a higher version, so phones install it as an update.
        val run = System.getenv("GITHUB_RUN_NUMBER")?.toIntOrNull() ?: 0
        versionCode = 100 + run
        versionName = "1.1.$run"
    }

    // A fixed test key, so every build (on your PC or on GitHub) has the same SHA-1 for Google sign-in.
    // Make a separate private key for the Play Store release.
    signingConfigs {
        create("test") {
            storeFile = file("tilawah-test.keystore")
            storePassword = "tilawah-test"
            keyAlias = "tilawah"
            keyPassword = "tilawah-test"
        }
        // The private release key is never stored in the code. On GitHub it comes from
        // repository secrets (see .github/workflows/android-apk.yml); locally, set the
        // same environment variables to build a signed release.
        val releaseStore = System.getenv("TILAWAH_KEYSTORE")
        if (!releaseStore.isNullOrBlank() && file(releaseStore).exists()) {
            create("release") {
                storeFile = file(releaseStore)
                storePassword = System.getenv("TILAWAH_KEYSTORE_PASSWORD")
                keyAlias = System.getenv("TILAWAH_KEY_ALIAS")
                keyPassword = System.getenv("TILAWAH_KEY_PASSWORD")
                enableV1Signing = false
                enableV2Signing = true
                enableV3Signing = true
            }
        }
    }

    buildTypes {
        debug { signingConfig = signingConfigs.getByName("test") }
        release {
            // Secure release: no debugging, code shrunk and obfuscated, unused resources removed.
            isDebuggable = false
            isMinifyEnabled = true
            isShrinkResources = true
            proguardFiles(getDefaultProguardFile("proguard-android-optimize.txt"), "proguard-rules.pro")
            signingConfig = signingConfigs.findByName("release")
        }
    }
    buildFeatures { buildConfig = true } // BuildConfig.DEBUG turns WebView debugging off in releases.
    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }
    kotlinOptions { jvmTarget = "17" }

    // The web app in ../../web is copied into the APK, so both apps share one codebase.
    sourceSets["main"].assets.srcDir(layout.buildDirectory.dir("generated/webassets"))
}

val copyWebApp by tasks.registering(Copy::class) {
    from(rootProject.file("../web")) { exclude("sw.js") }
    into(layout.buildDirectory.dir("generated/webassets/www"))
}
tasks.named("preBuild") { dependsOn(copyWebApp) }

dependencies {
    implementation("androidx.core:core-ktx:1.13.1")
    implementation("androidx.appcompat:appcompat:1.7.0")
    implementation("androidx.activity:activity-ktx:1.9.3")
    implementation("androidx.webkit:webkit:1.12.1")
    implementation("androidx.lifecycle:lifecycle-runtime-ktx:2.8.7")
    // Google sign-in (Credential Manager)
    implementation("androidx.credentials:credentials:1.3.0")
    implementation("androidx.credentials:credentials-play-services-auth:1.3.0")
    implementation("com.google.android.libraries.identity.googleid:googleid:1.1.1")
}
