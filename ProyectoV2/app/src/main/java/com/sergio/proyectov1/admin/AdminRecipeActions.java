package com.sergio.proyectov1.admin;

import android.widget.Toast;

import androidx.fragment.app.Fragment;

import com.sergio.proyectov1.api.ApiHelper;
import com.sergio.proyectov1.models.Recipe;

import java.util.HashMap;
import java.util.Map;

/** Acciones del administrador sobre una receta. */
final class AdminRecipeActions {

    private AdminRecipeActions() {}

    /** onDeleted solo se ejecuta si el servidor confirmó la baja. */
    static void darDeBaja(Fragment fragment, Recipe recipe, Runnable onDeleted) {
        Map<String, String> p = new HashMap<>();
        p.put("id_admin", String.valueOf(ApiHelper.userId(fragment.requireContext())));
        p.put("id_receta", String.valueOf(recipe.getId()));
        ApiHelper.post(fragment.requireContext(), "baja_receta.php", p, (ok, message, body) -> {
            if (!fragment.isAdded()) return;
            Toast.makeText(fragment.requireContext(), message, Toast.LENGTH_SHORT).show();
            if (ok) onDeleted.run();
        });
    }
}
