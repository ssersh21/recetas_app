package com.sergio.proyectov1.recipes;

import android.os.Bundle;
import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.TextView;
import android.widget.Toast;

import androidx.annotation.NonNull;
import androidx.annotation.Nullable;
import androidx.fragment.app.Fragment;
import androidx.lifecycle.ViewModelProvider;
import androidx.recyclerview.widget.GridLayoutManager;
import androidx.recyclerview.widget.RecyclerView;

import com.sergio.proyectov1.R;
import com.sergio.proyectov1.adapters.RecipeAdapter;
import com.sergio.proyectov1.api.ApiHelper;
import com.sergio.proyectov1.models.Recipe;
import com.sergio.proyectov1.viewmodels.RecipeViewModel;

import java.util.ArrayList;

/**
 * Pestaña "Crear": las recetas que subió el usuario (en cualquier estado, con su
 * estado en la tarjeta) y un botón flotante para crear una nueva.
 */
public class MyRecipesFragment extends Fragment implements RecipeAdapter.OnRecipeClickListener {

    private RecipeViewModel viewModel;
    private RecyclerView rv;
    private TextView tvEmpty;

    @Nullable
    @Override
    public View onCreateView(@NonNull LayoutInflater inflater, @Nullable ViewGroup container, @Nullable Bundle savedInstanceState) {
        return inflater.inflate(R.layout.fragment_my_recipes, container, false);
    }

    @Override
    public void onViewCreated(@NonNull View view, @Nullable Bundle savedInstanceState) {
        super.onViewCreated(view, savedInstanceState);
        rv = view.findViewById(R.id.rv_my_recipes);
        tvEmpty = view.findViewById(R.id.tv_my_recipes_empty);
        rv.setLayoutManager(new GridLayoutManager(requireContext(), 2));
        rv.setAdapter(new RecipeAdapter(new ArrayList<>(), this));

        view.findViewById(R.id.fab_new_recipe).setOnClickListener(v -> open(new CreateRecipeFragment()));

        viewModel = new ViewModelProvider(this).get(RecipeViewModel.class);
        viewModel.getRecipes().observe(getViewLifecycleOwner(), list -> {
            rv.setAdapter(new RecipeAdapter(list == null ? new ArrayList<>() : list, this));
            tvEmpty.setVisibility(list == null || list.isEmpty() ? View.VISIBLE : View.GONE);
        });
        viewModel.getError().observe(getViewLifecycleOwner(), error -> {
            if (error != null && !error.isEmpty()) {
                Toast.makeText(requireContext(), error, Toast.LENGTH_LONG).show();
                viewModel.clearError();
            }
        });
    }

    @Override
    public void onResume() {
        super.onResume();
        // Se recarga al volver de crear, editar o eliminar una receta
        viewModel.cargarMisRecetas(ApiHelper.userId(requireContext()));
    }

    @Override
    public void onRecipeClick(Recipe recipe) {
        open(RecipeDetailFragment.newInstance(recipe));
    }

    private void open(Fragment fragment) {
        getParentFragmentManager().beginTransaction()
                .replace(R.id.frame_container, fragment)
                .addToBackStack(null)
                .commit();
    }
}
