package com.sergio.proyectov1.viewmodels;

import androidx.lifecycle.LiveData;
import androidx.lifecycle.MutableLiveData;
import androidx.lifecycle.ViewModel;

import com.sergio.proyectov1.api.recipes.RecipeRepository;
import com.sergio.proyectov1.models.Recipe;
import com.sergio.proyectov1.models.RecipeDto;
import com.sergio.proyectov1.models.RecipeMapper;

import java.util.List;

import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

public class RecipeViewModel extends ViewModel {

    private final RecipeRepository repository = new RecipeRepository();

    private final MutableLiveData<List<Recipe>> recipes = new MutableLiveData<>();
    private final MutableLiveData<String> error = new MutableLiveData<>();

    public LiveData<List<Recipe>> getRecipes() {
        return recipes;
    }

    public LiveData<String> getError() {
        return error;
    }

    public void clearError() {
        error.setValue(null);
    }

    private final MutableLiveData<List<Recipe>> savedRecipes = new MutableLiveData<>();

    /** Recetas que el usuario guardó en favoritos. */
    public LiveData<List<Recipe>> getSavedRecipes() {
        return savedRecipes;
    }

    /** Inicio: recetas publicadas de OTROS usuarios (para que explore). */
    public void cargarRecetasDeOtros(String texto, int idUsuario) {
        repository.buscarRecetasDeOtros(texto, idUsuario, deliverTo(recipes));
    }

    public void cargarGuardadas(int idUsuario) {
        if (idUsuario <= 0) return;
        repository.recetasGuardadas(idUsuario, deliverTo(savedRecipes));
    }

    /** Pestaña Crear: todas las recetas del usuario, en cualquier estado. */
    public void cargarMisRecetas(int idUsuario) {
        if (idUsuario <= 0) return;
        repository.misRecetas(idUsuario, deliverTo(recipes));
    }

    private Callback<List<RecipeDto>> deliverTo(MutableLiveData<List<Recipe>> target) {
        return new Callback<List<RecipeDto>>() {
            @Override
            public void onResponse(Call<List<RecipeDto>> call, Response<List<RecipeDto>> response) {
                if (response.isSuccessful() && response.body() != null) {
                    target.setValue(RecipeMapper.toRecipes(response.body()));
                } else {
                    error.setValue("No se pudieron obtener las recetas");
                }
            }

            @Override
            public void onFailure(Call<List<RecipeDto>> call, Throwable t) {
                error.setValue("Error de conexión: " + t.getMessage());
            }
        };
    }

    /** @param texto texto a buscar en el nombre; "" trae todas (solo publicadas). */
    public void cargarRecetas(String texto) {
        cargarRecetas(texto, 0);
    }

    /**
     * @param yo id del usuario: además de las publicadas trae sus recetas en revisión
     *           o rechazadas (para "Mis recetas"). 0 = solo publicadas.
     */
    public void cargarRecetas(String texto, int yo) {

        repository.buscarRecetas(texto, yo, new Callback<List<RecipeDto>>() {

            @Override
            public void onResponse(Call<List<RecipeDto>> call,
                                   Response<List<RecipeDto>> response) {

                if (response.isSuccessful() && response.body() != null) {
                    recipes.setValue(RecipeMapper.toRecipes(response.body()));
                } else {
                    error.setValue("No se pudieron obtener las recetas");
                }
            }

            @Override
            public void onFailure(Call<List<RecipeDto>> call, Throwable t) {
                error.setValue("Error de conexión: " + t.getMessage());
            }
        });
    }
}
