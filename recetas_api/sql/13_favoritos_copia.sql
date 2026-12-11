-- ============================================================
-- Favoritos que sobreviven al borrado: si el autor borra su receta (o su cuenta),
-- quien la tenía guardada conserva una copia literal (JSON en el formato de recetas.php).
-- Se puede ejecutar varias veces.
-- ============================================================
SET NAMES utf8mb4;

ALTER TABLE receta_guardada
    MODIFY id_receta INT(11) NULL COMMENT 'NULL cuando el autor borró la receta y queda la copia',
    ADD COLUMN IF NOT EXISTS copia LONGTEXT NULL
        COMMENT 'Copia literal de la receta (JSON) guardada al borrarse la original';
