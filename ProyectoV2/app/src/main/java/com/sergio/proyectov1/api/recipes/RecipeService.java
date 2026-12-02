package com.sergio.proyectov1.api.recipes;

import com.sergio.proyectov1.models.RecipeDto;

import java.util.List;

import retrofit2.Call;
import retrofit2.http.GET;
import retrofit2.http.Query;

public interface RecipeService {

    @GET("recetas.php")
    Call<List<RecipeDto>> getRecipes(
            @Query("buscar") String buscar
    );

    /** Publicadas sin las del usuario X (el Inicio es para explorar recetas de otros). */
    @GET("recetas.php")
    Call<List<RecipeDto>> getRecipesExcludingAuthor(
            @Query("buscar") String buscar,
            @Query("excluir_autor") int excluirAutor
    );

    /** Recetas que el usuario guardó en favoritos. */
    @GET("recetas.php")
    Call<List<RecipeDto>> getSavedRecipes(
            @Query("guardadas") int idUsuario
    );

    /** Todas las recetas del usuario (en cualquier estado): pestaña Crear. */
    @GET("recetas.php")
    Call<List<RecipeDto>> getRecipesByAuthor(
            @Query("autor") int autor
    );

    /** Públicas + las del usuario "yo" que no están publicadas (en revisión, rechazadas). */
    @GET("recetas.php")
    Call<List<RecipeDto>> getRecipesIncludingMine(
            @Query("buscar") String buscar,
            @Query("yo") int yo
    );

    @GET("recetas.php")
    Call<List<RecipeDto>> getAdminRecipes(
            @Query("admin") int admin,
            @Query("buscar") String buscar
    );

    @GET("recetas.php")
    Call<List<RecipeDto>> getReportedRecipes(
            @Query("admin") int admin,
            @Query("min_reportes") int minReportes
    );
}
