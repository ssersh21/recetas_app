import java.net.DatagramSocket
import java.net.Inet4Address
import java.net.InetAddress
import java.util.Properties

plugins {
    alias(libs.plugins.android.application)
}

// Valores locales de cada integrante (local.properties NO se sube a Git):
//   API_BASE_URL=http://192.168.x.x/recetas_api/   (opcional: si falta, se detecta la IP)
//   USDA_API_KEY=tu_clave
val localProps = Properties().apply {
    val f = rootProject.file("local.properties")
    if (f.exists()) f.inputStream().use { load(it) }
}
fun localProp(name: String, default: String): String =
    (localProps.getProperty(name) ?: default).trim().replace("\"", "\\\"")

/**
 * IP de esta computadora en la red local (la de la conexión que sale a internet,
 * para no elegir adaptadores virtuales como VirtualBox). Se vuelve a leer en cada
 * compilación: al cambiar de red basta con compilar e instalar otra vez.
 */
abstract class LocalIpSource : ValueSource<String, ValueSourceParameters.None> {
    override fun obtain(): String? {
        // connect() en UDP no envía nada: solo pregunta qué conexión se usaría
        val ip = runCatching {
            DatagramSocket().use {
                it.connect(InetAddress.getByName("8.8.8.8"), 53)
                it.localAddress
            }
        }.getOrNull()
        return ip?.takeIf { it is Inet4Address && it.isSiteLocalAddress }?.hostAddress
    }
}

/**
 * URL del API para un celular: API_BASE_URL de local.properties si existe; si no,
 * la IP de esta computadora. El emulador siempre usa 10.0.2.2 (ver ServerConfig.java).
 * Si la URL no es válida, la compilación se detiene con un mensaje claro.
 */
fun apiBaseUrl(): String {
    val detected = providers.of(LocalIpSource::class.java) {}.orNull
    if (detected == null) logger.warn("No se detectó la IP de red: en un celular la app no encontrará el servidor")
    var url = localProp("API_BASE_URL", "").replace(Regex("\\s+"), "")
    if (url.isEmpty()) url = "http://${detected ?: "10.0.2.2"}/recetas_api/"
    if (!url.endsWith("/")) url += "/"
    require(Regex("^https?://[A-Za-z0-9.\\-]+(:\\d+)?/.*").matches(url)) {
        "API_BASE_URL en local.properties no es válida: \"$url\". Ejemplo: http://192.168.1.10/recetas_api/"
    }
    return url
}

android {
    namespace = "com.sergio.proyectov1"
    compileSdk {
        version = release(36) {
            minorApiLevel = 1
        }
    }

    defaultConfig {
        applicationId = "com.sergio.proyectov1"
        minSdk = 28
        targetSdk = 36
        versionCode = 1
        versionName = "1.0"

        testInstrumentationRunner = "androidx.test.runner.AndroidJUnitRunner"

        buildConfigField("String", "API_BASE_URL", "\"${apiBaseUrl()}\"")
        buildConfigField("String", "USDA_API_KEY",
            "\"${localProp("USDA_API_KEY", "DEMO_KEY")}\"")
    }

    buildFeatures {
        buildConfig = true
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
    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_11
        targetCompatibility = JavaVersion.VERSION_11
    }
}

dependencies {
    implementation(libs.activity.ktx)
    implementation(libs.appcompat)
    implementation(libs.constraintlayout)
    implementation(libs.material)
    testImplementation(libs.junit)
    androidTestImplementation(libs.espresso.core)
    androidTestImplementation(libs.ext.junit)
    implementation("com.squareup.retrofit2:retrofit:2.11.0")
    implementation("com.squareup.retrofit2:converter-gson:2.11.0")
    implementation("com.squareup.okhttp3:logging-interceptor:4.12.0")
    implementation("com.android.volley:volley:1.2.1")
    implementation("org.jetbrains.kotlinx:kotlinx-coroutines-android:1.8.1")
    implementation("androidx.lifecycle:lifecycle-viewmodel-ktx:2.8.4")
}