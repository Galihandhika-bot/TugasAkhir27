import java.util.Properties

plugins {
    alias(libs.plugins.android.application)
    alias(libs.plugins.kotlin.compose)
    alias(libs.plugins.ksp)
}

// Reads a build config value from local.properties first (so Android Studio runs keep it),
// then from a -P gradle property, then the fallback.
fun configValue(key: String, fallback: String): String {
    // Flag eksplisit `-P` MENANG atas local.properties. Sebelumnya terbalik: nilai
    // lama di local.properties (mis. http://127.0.0.1:8000) diam-diam menimpa URL
    // yang diberikan saat build, sehingga build dengan tunnel ngrok tetap memakai
    // localhost dan aplikasi terus "sinkronisasi gagal".
    providers.gradleProperty(key).orNull?.takeIf { it.isNotBlank() }?.let { return it }

    val localProps = Properties()
    val localFile = rootProject.file("local.properties")
    if (localFile.exists()) {
        localFile.inputStream().use { localProps.load(it) }
    }
    return localProps.getProperty(key)?.takeIf { it.isNotBlank() } ?: fallback
}

android {
    namespace = "com.example.ukomp"
    compileSdk {
        version = release(37)
    }

    defaultConfig {
        applicationId = "com.example.ukomp"
        minSdk = 24
        targetSdk = 37
        versionCode = 1
        versionName = "1.0"
        // Base URL precedence: local.properties > -P gradle property > fallback LAN IP.
        // Keeping it in local.properties means Android Studio "Run"/reinstall also uses it.
        buildConfigField("String", "BOOKPLAY_API_BASE_URL", "\"${configValue("BOOKPLAY_API_BASE_URL", "http://10.68.17.50:8000/api/v1/")}\"")
        buildConfigField("Boolean", "BOOKPLAY_ALLOW_CLEARTEXT", "${configValue("BOOKPLAY_ALLOW_CLEARTEXT", "true")}")
        buildConfigField("String", "GOOGLE_WEB_CLIENT_ID", "\"878361029051-oaoc0tm4l0orlie0lng6k29vrul9gsp5.apps.googleusercontent.com\"")
        buildConfigField("String", "MIDTRANS_CLIENT_KEY", "\"${configValue("MIDTRANS_CLIENT_KEY", "Mid-client-FzFjUF077TTPeGDp")}\"")
        javaCompileOptions { annotationProcessorOptions { argument("room.schemaLocation", "$projectDir/schemas") } }
        testInstrumentationRunner = "androidx.test.runner.AndroidJUnitRunner"
    }

    buildFeatures {
        compose = true
        buildConfig = true
    }
    buildTypes {
        debug {
            manifestPlaceholders["allowCleartextTraffic"] = providers.gradleProperty("BOOKPLAY_ALLOW_CLEARTEXT").orElse("true").get()
        }
        release {
            manifestPlaceholders["allowCleartextTraffic"] = "false"
            optimization {
                enable = true
                packageScope = setOf("androidx.**", "kotlin.**", "kotlinx.**")
            }
        }
    }
    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_11
        targetCompatibility = JavaVersion.VERSION_11
    }
}

// Midtrans UIkit 2.0.0-SANDBOX still uses com.google.gson.internal.bind.DateTypeAdapter,
// which was removed in Gson 2.11.0. Pin Gson so the Snap UI can resolve it at runtime.
configurations.configureEach {
    resolutionStrategy {
        force("com.google.code.gson:gson:2.10.1")
    }
}

dependencies {
    implementation("androidx.activity:activity-compose:1.13.0")
    implementation("androidx.compose.material3:material3:1.4.0")
    implementation("androidx.compose.ui:ui:1.11.0")
    implementation("androidx.compose.ui:ui-graphics:1.11.0")
    implementation("androidx.compose.ui:ui-tooling:1.11.0")
    implementation("androidx.compose.ui:ui-tooling-preview:1.11.0")
    implementation("androidx.compose.ui:ui-unit:1.11.0")
    implementation("androidx.compose.ui:ui-geometry:1.11.0")
    implementation("androidx.compose.ui:ui-viewbinding:1.11.0")
    implementation("androidx.activity:activity:1.13.0")
    implementation(libs.androidx.core.ktx)
    implementation(libs.androidx.lifecycle.runtime.ktx)
    implementation(libs.androidx.lifecycle.viewmodel.compose)
    implementation(libs.androidx.navigation.compose)
    implementation(libs.androidx.datastore.preferences)
    implementation("androidx.compose.material:material-icons-extended:1.7.8")
    implementation(libs.androidx.credentials)
    implementation(libs.androidx.credentials.play.services.auth)
    implementation(libs.googleid)
    implementation(libs.retrofit)
    implementation(libs.retrofit.converter.gson)
    implementation(libs.okhttp)
    implementation(libs.okhttp.logging.interceptor)
    implementation(libs.gson)
    implementation(libs.kotlinx.coroutines.android)
    implementation(libs.androidx.room.runtime)
    implementation(libs.androidx.room.ktx)
    ksp(libs.androidx.room.compiler)
    implementation("com.midtrans:uikit:2.0.0-SANDBOX")
    implementation("androidx.appcompat:appcompat:1.7.0")
    implementation("com.google.zxing:core:3.4.1")

    // Scan tiket QR di aplikasi admin. Disetujui di docs/rencana-admin-mobile.md:
    // kamera wajib untuk scan, dengan input kode manual sebagai cadangan.
    implementation("androidx.camera:camera-core:1.7.0")
    implementation("androidx.camera:camera-camera2:1.7.0")
    implementation("androidx.camera:camera-lifecycle:1.7.0")
    implementation("androidx.camera:camera-view:1.7.0")
    implementation("com.google.mlkit:barcode-scanning:17.3.0")
    testImplementation(libs.junit)

    // Instrumen (jalan di HP) — dipakai ApiFeatureTest untuk memverifikasi alur fitur.
    androidTestImplementation(libs.junit)
    androidTestImplementation(libs.androidx.junit)
    androidTestImplementation("androidx.test:runner:1.5.2")
}