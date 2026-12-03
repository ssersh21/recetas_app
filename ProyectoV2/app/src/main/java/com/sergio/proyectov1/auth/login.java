package com.sergio.proyectov1.auth;

import com.sergio.proyectov1.R;
import com.sergio.proyectov1.admin.AdminMainActivity;
import com.sergio.proyectov1.core.MainActivity;

import android.content.Intent;
import android.content.SharedPreferences;
import android.os.Bundle;
import android.view.View;

import androidx.activity.EdgeToEdge;
import androidx.appcompat.app.AppCompatActivity;
import androidx.core.graphics.Insets;
import androidx.core.view.ViewCompat;
import androidx.core.view.WindowInsetsCompat;
import androidx.fragment.app.Fragment;
import androidx.fragment.app.FragmentTransaction;

public class login extends AppCompatActivity {

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        if (openSavedSession()) return;
        EdgeToEdge.enable(this);
        setContentView(R.layout.activity_login);
        
        View mainView = findViewById(R.id.main_login_container);
        if (mainView != null) {
            ViewCompat.setOnApplyWindowInsetsListener(mainView, (v, insets) -> {
                Insets systemBars = insets.getInsets(WindowInsetsCompat.Type.systemBars()
                        | WindowInsetsCompat.Type.displayCutout() | WindowInsetsCompat.Type.ime());
                v.setPadding(systemBars.left, systemBars.top, systemBars.right, systemBars.bottom);
                return insets;
            });
        }

        // Cargar LoginFragment por defecto
        if (savedInstanceState == null) {
            loadFragment(new LoginFragment());
        }
    }

    /** Si ya había iniciado sesión, abre la app sin pedir la contraseña otra vez. */
    private boolean openSavedSession() {
        SharedPreferences prefs = getSharedPreferences("AppPrefs", MODE_PRIVATE);
        String role = prefs.getString("session_role", null);
        // Las sesiones de versiones anteriores no tienen este dato: piden entrar una vez más
        if (prefs.getInt("user_id", 0) <= 0 || role == null) return false;

        startActivity(new Intent(this,
                "admin".equals(role) ? AdminMainActivity.class : MainActivity.class));
        finish();
        return true;
    }

    public void loadFragment(Fragment fragment) {
        FragmentTransaction transaction = getSupportFragmentManager().beginTransaction();
        transaction.setCustomAnimations(android.R.anim.fade_in, android.R.anim.fade_out);
        transaction.replace(R.id.login_fragment_container, fragment);
        transaction.commit();
    }
}