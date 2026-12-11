-- ============================================================
-- Etiquetas comunes: por tiempo (RQNF2.15) y de nutrición.
-- Las reglas siguen en la tabla etiqueta; asignar_etiquetas ahora también revisa el tiempo.
-- Se puede ejecutar varias veces.
-- ============================================================
SET NAMES utf8mb4;

ALTER TABLE etiqueta
    ADD COLUMN IF NOT EXISTS tiempo_min INT NULL COMMENT 'Minutos (tiempo estimado), inclusive' AFTER nivel_dificultad,
    ADD COLUMN IF NOT EXISTS tiempo_max INT NULL COMMENT 'Minutos (tiempo estimado), inclusive' AFTER tiempo_min;

INSERT INTO etiqueta (nombre, descripcion, tiempo_min, tiempo_max, kcal_max, proteinas_g_min) VALUES
    ('Rápida', 'Menos de 30 minutos', NULL, 29, NULL, NULL),
    ('Mediana', 'De 30 a 60 minutos', 30, 60, NULL, NULL),
    ('Larga', 'Más de 60 minutos', 61, NULL, NULL, NULL),
    ('Alta en proteína', 'Al menos 20 g de proteína por porción', NULL, NULL, NULL, 20),
    ('Baja en calorías', 'Máximo 400 kcal por porción', NULL, NULL, 400, NULL)
ON DUPLICATE KEY UPDATE descripcion = VALUES(descripcion), tiempo_min = VALUES(tiempo_min),
    tiempo_max = VALUES(tiempo_max), kcal_max = VALUES(kcal_max), proteinas_g_min = VALUES(proteinas_g_min);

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
      AND (e.tiempo_min IS NULL OR r.tiempo_estimado >= e.tiempo_min)
      AND (e.tiempo_max IS NULL OR r.tiempo_estimado <= e.tiempo_max)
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

-- Volver a etiquetar todas las recetas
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
