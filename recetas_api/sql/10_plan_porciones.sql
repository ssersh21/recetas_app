-- Porciones sugeridas por el generador de dietas (0.5, 1, 1.5, 2) para acercarse
-- a la meta de calorías de cada tiempo de comida.
ALTER TABLE plan_comida
    ADD COLUMN IF NOT EXISTS porciones DECIMAL(3,1) NOT NULL DEFAULT 1.0;
