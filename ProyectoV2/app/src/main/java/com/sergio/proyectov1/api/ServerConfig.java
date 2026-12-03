package com.sergio.proyectov1.api;

import android.os.Build;

import com.sergio.proyectov1.BuildConfig;

/** Dirección de recetas_api según dónde corre la app. */
public final class ServerConfig {

    /** La computadora, vista desde el emulador de Android. */
    private static final String EMULATOR_URL = "http://10.0.2.2/recetas_api/";

    private ServerConfig() {}

    public static String baseUrl() {
        return isEmulator() ? EMULATOR_URL : BuildConfig.API_BASE_URL;
    }

    private static boolean isEmulator() {
        return "ranchu".equals(Build.HARDWARE)
                || "goldfish".equals(Build.HARDWARE)
                || Build.PRODUCT.startsWith("sdk_gphone");
    }
}
