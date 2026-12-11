-- ============================================================
-- Ajustes pedidos por el equipo. Se puede ejecutar varias veces.
-- ============================================================
SET NAMES utf8mb4;

-- Favoritos: el id no era autoincremental y solo se podía guardar una receta por usuario
ALTER TABLE receta_guardada MODIFY id_guardado INT(11) NOT NULL AUTO_INCREMENT;

-- ============================================================
-- Etiquetas: las reglas viven en la tabla etiqueta y las aplica el
-- procedimiento asignar_etiquetas (el servidor solo lo llama).
-- RQNF11.5: Saludable, Principiante, Intermedio y Avanzado.
-- RQF2.9: Saludable = máx. 600 kcal; proteína 10-35 %, carbohidratos 45-65 %
--         y grasas 20-35 % de las calorías (valores por porción, de la API de USDA).
-- ============================================================

-- Se vacía la tabla y el id vuelve a empezar en 1
DELETE FROM receta_etiqueta;
DELETE FROM etiqueta;
ALTER TABLE etiqueta AUTO_INCREMENT = 1;

ALTER TABLE etiqueta
    DROP COLUMN IF EXISTS automatica,
    ADD COLUMN IF NOT EXISTS descripcion VARCHAR(255) NULL AFTER nombre,
    ADD COLUMN IF NOT EXISTS nivel_dificultad ENUM('principiante','intermedio','avanzado') NULL
        COMMENT 'Se asigna a las recetas de este nivel',
    ADD COLUMN IF NOT EXISTS kcal_min DECIMAL(8,2) NULL COMMENT 'Calorías por porción',
    ADD COLUMN IF NOT EXISTS kcal_max DECIMAL(8,2) NULL,
    ADD COLUMN IF NOT EXISTS proteinas_g_min DECIMAL(8,2) NULL COMMENT 'Gramos de proteína por porción',
    ADD COLUMN IF NOT EXISTS proteinas_pct_min DECIMAL(5,2) NULL COMMENT '% de las calorías que vienen de la proteína',
    ADD COLUMN IF NOT EXISTS proteinas_pct_max DECIMAL(5,2) NULL,
    ADD COLUMN IF NOT EXISTS carbohidratos_pct_min DECIMAL(5,2) NULL,
    ADD COLUMN IF NOT EXISTS carbohidratos_pct_max DECIMAL(5,2) NULL,
    ADD COLUMN IF NOT EXISTS grasas_pct_min DECIMAL(5,2) NULL,
    ADD COLUMN IF NOT EXISTS grasas_pct_max DECIMAL(5,2) NULL;

INSERT INTO etiqueta (nombre, descripcion, nivel_dificultad, kcal_max,
                      proteinas_pct_min, proteinas_pct_max, carbohidratos_pct_min, carbohidratos_pct_max,
                      grasas_pct_min, grasas_pct_max) VALUES
    ('Saludable', 'Máx. 600 kcal; proteína 10-35 %, carbohidratos 45-65 % y grasas 20-35 % de las calorías',
        NULL, 600, 10, 35, 45, 65, 20, 35),
    ('Principiante', 'Solo usa técnicas básicas', 'principiante', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
    ('Intermedio', 'Usa al menos una técnica intermedia', 'intermedio', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
    ('Avanzado', 'Usa al menos una técnica avanzada', 'avanzado', NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- Una etiqueta se asigna si la receta cumple TODAS sus reglas (las vacías no cuentan).
-- Las reglas de nutrición necesitan que la receta ya tenga sus calorías calculadas.
DROP PROCEDURE IF EXISTS asignar_etiquetas;
DELIMITER $$
CREATE PROCEDURE asignar_etiquetas(IN p_id_receta INT)
BEGIN
    DELETE FROM receta_etiqueta WHERE id_receta = p_id_receta;

    INSERT INTO receta_etiqueta (id_receta, id_etiqueta)
    SELECT r.id_receta, e.id_etiqueta
    FROM receta r
    CROSS JOIN etiqueta e
    WHERE r.id_receta = p_id_receta
      AND (e.nivel_dificultad IS NULL OR e.nivel_dificultad = r.nivel_dificultad)
      AND (
          COALESCE(e.kcal_min, e.kcal_max, e.proteinas_g_min, e.proteinas_pct_min, e.proteinas_pct_max,
                   e.carbohidratos_pct_min, e.carbohidratos_pct_max, e.grasas_pct_min, e.grasas_pct_max) IS NULL
          OR (r.calorias_porcion > 0
              AND (e.kcal_min IS NULL OR r.calorias_porcion >= e.kcal_min)
              AND (e.kcal_max IS NULL OR r.calorias_porcion <= e.kcal_max)
              AND (e.proteinas_g_min IS NULL OR COALESCE(r.proteinas_porcion, 0) >= e.proteinas_g_min)
              AND (e.proteinas_pct_min IS NULL OR COALESCE(r.proteinas_porcion, 0) * 4 * 100 / r.calorias_porcion >= e.proteinas_pct_min)
              AND (e.proteinas_pct_max IS NULL OR COALESCE(r.proteinas_porcion, 0) * 4 * 100 / r.calorias_porcion <= e.proteinas_pct_max)
              AND (e.carbohidratos_pct_min IS NULL OR COALESCE(r.carbohidratos_porcion, 0) * 4 * 100 / r.calorias_porcion >= e.carbohidratos_pct_min)
              AND (e.carbohidratos_pct_max IS NULL OR COALESCE(r.carbohidratos_porcion, 0) * 4 * 100 / r.calorias_porcion <= e.carbohidratos_pct_max)
              AND (e.grasas_pct_min IS NULL OR COALESCE(r.grasas_porcion, 0) * 9 * 100 / r.calorias_porcion >= e.grasas_pct_min)
              AND (e.grasas_pct_max IS NULL OR COALESCE(r.grasas_porcion, 0) * 9 * 100 / r.calorias_porcion <= e.grasas_pct_max))
      );
END$$
DELIMITER ;

-- Volver a etiquetar todas las recetas con las reglas nuevas
DROP PROCEDURE IF EXISTS tmp_etiquetar_todas;
DELIMITER $$
CREATE PROCEDURE tmp_etiquetar_todas()
BEGIN
    DECLARE fin INT DEFAULT 0;
    DECLARE v_id INT;
    DECLARE c CURSOR FOR SELECT id_receta FROM receta;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET fin = 1;
    OPEN c;
    ciclo: LOOP
        FETCH c INTO v_id;
        IF fin THEN LEAVE ciclo; END IF;
        CALL asignar_etiquetas(v_id);
    END LOOP;
    CLOSE c;
END$$
DELIMITER ;
CALL tmp_etiquetar_todas();
DROP PROCEDURE tmp_etiquetar_todas;
