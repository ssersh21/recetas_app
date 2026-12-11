package com.sergio.proyectov1;

import static org.junit.Assert.assertEquals;

import com.sergio.proyectov1.difficulty.DifficultyCalculator;

import org.junit.Test;

import java.util.Arrays;

public class DifficultyCalculatorTest {

    private static String nivel(String... pasos) {
        return DifficultyCalculator.calcular(Arrays.asList(pasos)).nivel;
    }

    @Test public void sinTecnicasEsPrincipiante() {
        assertEquals("principiante", nivel("Sirve en un plato.", "Disfruta."));
    }

    @Test public void tecnicasBasicas() {
        assertEquals("principiante", nivel("Pela las papas y córtalas en cubos.", "Hierve el agua y hornea 20 min."));
    }

    @Test public void basta_una_intermedia() {
        assertEquals("intermedio", nivel("Pica la cebolla.", "Saltea las verduras.", "Gratina con queso."));
    }

    @Test public void avanzadaGanaAunqueHayaOtras() {
        assertEquals("avanzado", nivel("Pica el ajo.", "Marina la carne.", "Flambea con tequila."));
        assertEquals("avanzado", nivel("Cocina la carne al vacío a 60 °C."));
        assertEquals("avanzado", nivel("Templa el chocolate.", "Atempera la cobertura."));
    }

    @Test public void muchosPasosYaNoSubenElNivel() {
        String[] pasos = new String[15];
        Arrays.fill(pasos, "Mezcla los ingredientes.");
        assertEquals("principiante", nivel(pasos));
    }

    @Test public void palabrasParecidasNoCuentan() {
        // "pelota", "asador", "cortina" no son técnicas
        assertEquals("principiante", nivel("Usa la pelota de masa.", "Pon la cortina."));
    }
}
