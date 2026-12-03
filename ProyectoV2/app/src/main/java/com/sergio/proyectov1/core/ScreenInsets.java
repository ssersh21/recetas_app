package com.sergio.proyectov1.core;

import android.graphics.Color;
import android.view.View;

import androidx.activity.ComponentActivity;
import androidx.activity.EdgeToEdge;
import androidx.activity.SystemBarStyle;
import androidx.core.graphics.Insets;
import androidx.core.view.ViewCompat;
import androidx.core.view.WindowInsetsCompat;

/** Evita que el contenido quede debajo de la hora, la batería, los botones o el teclado. */
public final class ScreenInsets {

    private ScreenInsets() {}

    /** Antes de setContentView: barra de estado verde con íconos blancos. */
    public static void enable(ComponentActivity activity) {
        EdgeToEdge.enable(activity,
                SystemBarStyle.dark(Color.TRANSPARENT),
                SystemBarStyle.light(Color.WHITE, Color.WHITE));
    }

    /** Pantalla con barra inferior: la barra se oculta mientras el teclado está abierto. */
    public static void apply(View root, View bottomBar) {
        ViewCompat.setOnApplyWindowInsetsListener(root, (v, insets) -> {
            Insets bars = insets.getInsets(WindowInsetsCompat.Type.systemBars()
                    | WindowInsetsCompat.Type.displayCutout());
            boolean keyboard = insets.isVisible(WindowInsetsCompat.Type.ime());
            int keyboardHeight = insets.getInsets(WindowInsetsCompat.Type.ime()).bottom;
            // Sin teclado, la barra inferior ya deja espacio para los botones del sistema
            v.setPadding(bars.left, bars.top, bars.right, keyboard ? keyboardHeight : 0);
            bottomBar.setVisibility(keyboard ? View.GONE : View.VISIBLE);
            return insets;
        });
    }
}
