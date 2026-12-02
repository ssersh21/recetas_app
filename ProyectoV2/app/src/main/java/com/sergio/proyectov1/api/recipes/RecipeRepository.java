package com.sergio.proyectov1.api.recipes;

import com.sergio.proyectov1.api.ingredients.IngredientApiClient;
import com.sergio.proyectov1.models.RecipeDto;

import java.util.List;

import retrofit2.Callback;

public class RecipeRepository {

    private final RecipeService service;

    public RecipeRepository() {
        service = IngredientApiClient.create(RecipeService.class);
    }

    public void buscarRecetas(String texto, Callback<List<RecipeDto>> callback) {
        service.getRecipes(texto).enqueue(callback);
    }

    /** Incluye las recetas propias que no están publicadas (yo = id del usuario). */
    public void buscarRecetas(String texto, int yo, Callback<List<RecipeDto>> callback) {
        if (yo > 0) service.getRecipesIncludingMine(texto, yo).enqueue(callback);
        else service.getRecipes(texto).enqueue(callback);
    }

    /** Publicadas de otros usuarios (sin las del usuario idUsuario). */
    public void buscarRecetasDeOtros(String texto, int idUsuario, Callback<List<RecipeDto>> callback) {
        if (idUsuario > 0) service.getRecipesExcludingAuthor(texto, idUsuario).enqueue(callback);
        else service.getRecipes(texto).enqueue(callback);
    }

    public void recetasGuardadas(int idUsuario, Callback<List<RecipeDto>> callback) {
        service.getSavedRecipes(idUsuario).enqueue(callback);
    }

    public void misRecetas(int idUsuario, Callback<List<RecipeDto>> callback) {
        service.getRecipesByAuthor(idUsuario).enqueue(callback);
    }
}
