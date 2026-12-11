package com.sergio.proyectov1.difficulty;

import java.text.Normalizer;
import java.util.ArrayList;
import java.util.List;
import java.util.regex.Pattern;

public final class DifficultyCalculator {

    // Valores que usa el servidor
    public static final String PRINCIPIANTE = "principiante";
    public static final String INTERMEDIO = "intermedio";
    public static final String AVANZADO = "avanzado";

    private DifficultyCalculator() {
    }

    public static final class Result {
        public final String nivel;
        public final int puntaje;      // nivel máximo detectado (0 a 3)
        public final int puntosPasos;  // ya no se usa: la dificultad depende solo de las técnicas
        public final int totalPasos;
        public final List<TechniqueDictionary.Technique> tecnicas;

        Result(String nivel, int puntaje, int puntosPasos, int totalPasos,
               List<TechniqueDictionary.Technique> tecnicas) {
            this.nivel = nivel;
            this.puntaje = puntaje;
            this.puntosPasos = puntosPasos;
            this.totalPasos = totalPasos;
            this.tecnicas = tecnicas;
        }

        @Override
        public String toString() {
            StringBuilder sb = new StringBuilder();
            sb.append(nivel).append(" (puntaje ").append(puntaje)
                    .append(", ").append(totalPasos).append(" pasos = ")
                    .append(puntosPasos).append(" pts)");
            for (TechniqueDictionary.Technique t : tecnicas) {
                sb.append("\n  - ").append(t.nombre)
                        .append(" [nivel ").append(t.nivel).append("]");
            }
            return sb.toString();
        }
    }

    /** @param pasos texto de cada paso de la receta (los vacíos se ignoran). */
    public static Result calcular(List<String> pasos) {
        List<String> validos = new ArrayList<>();
        StringBuilder todo = new StringBuilder();

        if (pasos != null) {
            for (String paso : pasos) {
                if (paso != null && !paso.trim().isEmpty()) {
                    validos.add(paso);
                    todo.append(' ').append(paso);
                }
            }
        }

        String texto = normalizar(todo.toString());

        List<TechniqueDictionary.Technique> detectadas = new ArrayList<>();
        int maxNivel = 0;

        for (TechniqueDictionary.Technique t : TechniqueDictionary.getAll()) {
            if (aparece(texto, t)) {
                detectadas.add(t);
                maxNivel = Math.max(maxNivel, t.nivel);
            }
        }

        // RQNF2.10: el nivel más alto entre las técnicas detectadas; sin técnicas, Principiante
        String nivel;
        if (maxNivel == TechniqueDictionary.AVANZADA) {
            nivel = AVANZADO;
        } else if (maxNivel == TechniqueDictionary.INTERMEDIA) {
            nivel = INTERMEDIO;
        } else {
            nivel = PRINCIPIANTE;
        }

        return new Result(nivel, maxNivel, 0, validos.size(), detectadas);
    }

    private static boolean aparece(String texto, TechniqueDictionary.Technique t) {
        for (String clave : t.palabrasClave) {
            boolean exacta = clave.endsWith("!");
            String k = normalizar(exacta
                    ? clave.substring(0, clave.length() - 1)
                    : clave).trim();
            if (k.isEmpty()) continue;
            // La clave debe empezar al inicio de una palabra
            // (y terminarla si es una palabra exacta)
            Pattern p = Pattern.compile("(?<![a-z0-9])" + Pattern.quote(k)
                    + (exacta ? "(?![a-z0-9])" : ""));
            if (p.matcher(texto).find()) {
                return true;
            }
        }
        return false;
    }

    static String normalizar(String s) {
        String n = Normalizer.normalize(s.toLowerCase(java.util.Locale.ROOT),
                Normalizer.Form.NFD);
        n = n.replaceAll("\\p{M}+", "");
        n = n.replaceAll("[^a-z0-9]+", " ");
        return " " + n.trim() + " ";
    }
}