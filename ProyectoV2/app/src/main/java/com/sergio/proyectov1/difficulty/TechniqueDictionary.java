package com.sergio.proyectov1.difficulty;

import java.util.ArrayList;
import java.util.Arrays;
import java.util.Collections;
import java.util.List;

public final class TechniqueDictionary {

    public static final int BASICA = 1;
    public static final int INTERMEDIA = 2;
    public static final int AVANZADA = 3;

    public static final class Technique {
        public final String nombre;
        public final int nivel;
        public final List<String> palabrasClave;

        Technique(String nombre, int nivel, String... palabrasClave) {
            this.nombre = nombre;
            this.nivel = nivel;
            this.palabrasClave =
                    Collections.unmodifiableList(Arrays.asList(palabrasClave));
        }
    }

    private static final List<Technique> TECHNIQUES = build();

    private TechniqueDictionary() {
    }

    public static List<Technique> getAll() {
        return TECHNIQUES;
    }

    /**
     * Catálogo de técnicas de RQF2.7 (y solo ese). Cada palabra clave se busca al inicio de
     * una palabra de los pasos, sin acentos; una "!" al final exige la palabra completa.
     */
    private static List<Technique> build() {
        List<Technique> t = new ArrayList<>();

        // ---------------- Principiante ----------------
        t.add(new Technique("Pelar", BASICA, "pelar", "pela!", "pelen", "pele!", "pelad", "pelando"));
        t.add(new Technique("Cortar", BASICA, "cortar", "corta!", "corte!", "corten", "cortad", "cortando"));
        t.add(new Technique("Picar", BASICA, "picar", "pica!", "pique", "picad", "picando"));
        t.add(new Technique("Rallar", BASICA, "rallar", "ralla!", "ralle", "rallad", "rallando"));
        t.add(new Technique("Mezclar", BASICA, "mezcl"));
        t.add(new Technique("Batir", BASICA, "batir", "bate!", "batan", "batid", "batiendo"));
        t.add(new Technique("Licuar", BASICA, "licu"));
        t.add(new Technique("Hervir", BASICA, "herv", "hierv", "hirv"));
        t.add(new Technique("Freír", BASICA, "freir", "frie!", "frien", "frit", "freid", "friendo"));
        t.add(new Technique("Asar", BASICA, "asar", "asa!", "ase!", "asen!", "asad", "asando"));
        t.add(new Technique("Hornear", BASICA, "horne", "al horno"));

        // ---------------- Intermedio ----------------
        t.add(new Technique("Saltear", INTERMEDIA, "saltea", "saltee"));
        t.add(new Technique("Sofreír", INTERMEDIA, "sofrei", "sofrie", "sofrit", "sofriendo"));
        t.add(new Technique("Marinar", INTERMEDIA, "marin"));
        t.add(new Technique("Blanquear", INTERMEDIA, "blanque"));
        t.add(new Technique("Empanizar", INTERMEDIA, "empaniz", "empanic"));
        t.add(new Technique("Amasar", INTERMEDIA, "amasar", "amasa!", "amase", "amasad", "amasando"));
        t.add(new Technique("Gratinar", INTERMEDIA, "gratin"));
        t.add(new Technique("Emulsionar", INTERMEDIA, "emulsi"));
        t.add(new Technique("Reducir", INTERMEDIA, "reduc", "reduzc"));
        t.add(new Technique("Caramelizar", INTERMEDIA, "carameli"));
        t.add(new Technique("Brasear", INTERMEDIA, "brase"));

        // ---------------- Avanzado ----------------
        t.add(new Technique("Flambear", AVANZADA, "flambe", "flamea", "flamee"));
        t.add(new Technique("Esferificar", AVANZADA, "esferific"));
        t.add(new Technique("Confitar", AVANZADA, "confit"));
        t.add(new Technique("Clarificar", AVANZADA, "clarific"));
        t.add(new Technique("Templar chocolate", AVANZADA, "templar el chocolate", "templar chocolate",
                "templa el chocolate", "templado de chocolate", "chocolate templado", "atemper"));
        t.add(new Technique("Cocinar al vacío", AVANZADA, "al vacio", "sous vide"));

        return Collections.unmodifiableList(t);
    }
}
