-- ============================================================
-- Ajustes para cumplir el documento de requerimientos.
-- Se puede ejecutar varias veces.
-- ============================================================
SET NAMES utf8mb4;

-- ---------- RQNF6.1.1: todo lo agendado lleva hora ----------
UPDATE plan_comida SET hora = CASE tiempo
    WHEN 'Desayuno' THEN '08:00' WHEN 'Colación matutina' THEN '11:00' WHEN 'Comida' THEN '14:00'
    WHEN 'Colación vespertina' THEN '17:00' ELSE '20:00' END
WHERE hora IS NULL;

-- ---------- RQNF13.5 y RQNF13.7: resubida de imagen ----------
ALTER TABLE receta MODIFY estado
    ENUM('borrador','pendiente_revision','pendiente_resubida','publicada','rechazada') NOT NULL DEFAULT 'publicada';
UPDATE receta SET estado = 'pendiente_resubida' WHERE estado = 'borrador' AND imagen IS NULL;
ALTER TABLE moderacion_imagen MODIFY resultado
    ENUM('aprobada','revision','rechazada','resubida') NOT NULL;

-- ---------- RQNF5.2: catálogo de 12 herramientas especializadas ----------
-- Las demás quedan inactivas (no se borran: las recetas viejas las conservan)
ALTER TABLE utensilio ADD COLUMN IF NOT EXISTS activo TINYINT(1) NOT NULL DEFAULT 1;

INSERT IGNORE INTO utensilio (nombre) VALUES
    ('Freidora de aire'), ('Vaporera'), ('Soplete de cocina'), ('Termómetro de cocina'),
    ('Báscula de cocina'), ('Olla de presión'), ('Olla de cocción lenta'), ('Procesador de alimentos'),
    ('Batidora de pedestal'), ('Sifón de cocina'), ('Mandolina'), ('Circulador de inmersión (sous vide)');

-- Herramientas equivalentes: sus recetas y usuarios pasan a la del catálogo
DROP TEMPORARY TABLE IF EXISTS tmp_equivalencia;
CREATE TEMPORARY TABLE tmp_equivalencia (anterior VARCHAR(100), nueva VARCHAR(100))
    DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
INSERT INTO tmp_equivalencia VALUES
    ('Olla de vapor', 'Vaporera'), ('Cesta para cocinar al vapor', 'Vaporera'),
    ('Soplete para cocina', 'Soplete de cocina'),
    ('Termómetro para carne', 'Termómetro de cocina'), ('Termómetro para repostería', 'Termómetro de cocina'),
    ('Termómetro infrarrojo', 'Termómetro de cocina'),
    ('Balanza de precisión para repostería', 'Báscula de cocina'),
    ('Mandolina de cocina', 'Mandolina');

INSERT IGNORE INTO receta_utensilio (id_receta, id_utensilio)
    SELECT ru.id_receta, n.id_utensilio FROM receta_utensilio ru
    JOIN utensilio a ON a.id_utensilio = ru.id_utensilio
    JOIN tmp_equivalencia e ON e.anterior = a.nombre
    JOIN utensilio n ON n.nombre = e.nueva;
DELETE ru FROM receta_utensilio ru JOIN utensilio a ON a.id_utensilio = ru.id_utensilio
    JOIN tmp_equivalencia e ON e.anterior = a.nombre;

INSERT IGNORE INTO usuario_utensilio (id_usuario, id_utensilio)
    SELECT uu.id_usuario, n.id_utensilio FROM usuario_utensilio uu
    JOIN utensilio a ON a.id_utensilio = uu.id_utensilio
    JOIN tmp_equivalencia e ON e.anterior = a.nombre
    JOIN utensilio n ON n.nombre = e.nueva;
DELETE uu FROM usuario_utensilio uu JOIN utensilio a ON a.id_utensilio = uu.id_utensilio
    JOIN tmp_equivalencia e ON e.anterior = a.nombre;

DROP TEMPORARY TABLE tmp_equivalencia;

UPDATE utensilio SET activo = nombre IN (
    'Freidora de aire', 'Vaporera', 'Soplete de cocina', 'Termómetro de cocina',
    'Báscula de cocina', 'Olla de presión', 'Olla de cocción lenta', 'Procesador de alimentos',
    'Batidora de pedestal', 'Sifón de cocina', 'Mandolina', 'Circulador de inmersión (sous vide)');
