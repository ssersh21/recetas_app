package com.sergio.proyectov1.plan;

import java.io.Serializable;

/** Receta asignada a un tiempo de comida de un día (tabla plan_comida). */
public class PlannedMeal implements Serializable {
    private final int recipeId;
    private final String title;
    private final double calories; // de las porciones planeadas (porción × porciones)
    private String time;           // "HH:MM" o null
    private boolean cooked;
    private double portions = 1;
    private double protein, carbs, fats; // de las porciones planeadas

    public PlannedMeal(int recipeId, String title, double calories) {
        this.recipeId = recipeId;
        this.title = title;
        this.calories = calories;
    }

    public int getRecipeId() { return recipeId; }
    public String getTitle() { return title; }
    public double getCalories() { return calories; }

    public String getTime() { return time; }
    public void setTime(String time) { this.time = time; }

    public boolean isCooked() { return cooked; }
    public void setCooked(boolean cooked) { this.cooked = cooked; }

    public double getPortions() { return portions; }
    public double getProtein() { return protein; }
    public double getCarbs() { return carbs; }
    public double getFats() { return fats; }

    public void setNutrition(double portions, double protein, double carbs, double fats) {
        this.portions = portions <= 0 ? 1 : portions;
        this.protein = protein;
        this.carbs = carbs;
        this.fats = fats;
    }
}
