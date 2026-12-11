<?php
/**
 * Favoritos (receta_guardada) que sobreviven al borrado de la receta.
 *
 * Si el autor borra su receta (o su cuenta), cada usuario que la tenía en favoritos
 * conserva una copia literal: la receta completa en el formato de recetas.php,
 * guardada como JSON en receta_guardada.copia, con su propia copia de la imagen.
 * La copia ya no está ligada a la receta (id_receta queda NULL), así que no se puede
 * calificar, comentar ni reportar; solo verla o quitarla de favoritos.
 */
require_once __DIR__ . '/recetas_consulta.php';

const PATRON_IMAGEN_COPIA = '#^uploads/copia_[a-f0-9]{32}\.(jpg|png|webp)$#';

/** Llamar ANTES de borrar la receta. Devuelve cuántos favoritos se conservaron. */
function conservarCopiasFavoritos(PDO $pdo, int $idReceta): int
{
    $stmt = $pdo->prepare("SELECT id_guardado FROM receta_guardada WHERE id_receta = ?");
    $stmt->execute([$idReceta]);
    $guardados = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    if (!$guardados) return 0;

    $lista = consultarRecetas($pdo, ['id' => $idReceta, 'admin' => true, 'limite' => 1]);
    if (!$lista) return 0;
    $copia = $lista[0];

    $copia['id_receta_original'] = $copia['id_receta'];
    $copia['id_receta'] = 0;          // ya no existe en la tabla receta
    $copia['copia'] = true;
    $copia['estado'] = 'publicada';
    $copia['total_reportes'] = 0;
    $copia['fecha_copia'] = date('Y-m-d H:i:s');

    // La imagen original se borra junto con la receta: cada copia lleva su propio archivo
    $imagenOriginal = $copia['imagen'] ?? '';
    $guardar = $pdo->prepare("UPDATE receta_guardada SET copia = ?, id_receta = NULL WHERE id_guardado = ?");
    foreach ($guardados as $idGuardado) {
        $copia['imagen'] = copiarImagen($imagenOriginal);
        $guardar->execute([json_encode($copia, JSON_UNESCAPED_UNICODE), $idGuardado]);
    }
    return count($guardados);
}

/** Copias que conserva el usuario, en el formato de recetas.php (+ id_guardado). */
function copiasGuardadas(PDO $pdo, int $idUsuario): array
{
    $stmt = $pdo->prepare("
        SELECT id_guardado, copia FROM receta_guardada
        WHERE id_usuario = ? AND id_receta IS NULL AND copia IS NOT NULL
        ORDER BY fecha_guardado DESC
    ");
    $stmt->execute([$idUsuario]);
    $copias = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $f) {
        $receta = json_decode($f['copia'], true);
        if (!is_array($receta)) continue;
        $receta['id_guardado'] = (int)$f['id_guardado'];
        $copias[] = $receta;
    }
    return $copias;
}

/** Quita una copia de los favoritos del usuario (y su imagen). */
function quitarCopia(PDO $pdo, int $idUsuario, int $idGuardado): bool
{
    $stmt = $pdo->prepare("
        SELECT copia FROM receta_guardada
        WHERE id_guardado = ? AND id_usuario = ? AND id_receta IS NULL
    ");
    $stmt->execute([$idGuardado, $idUsuario]);
    $json = $stmt->fetchColumn();
    if ($json === false) return false;

    $pdo->prepare("DELETE FROM receta_guardada WHERE id_guardado = ?")->execute([$idGuardado]);

    borrarImagenCopia((string)(json_decode((string)$json, true)['imagen'] ?? ''));
    return true;
}

function copiarImagen(string $ruta): string
{
    if (!preg_match('#^uploads/[a-z]+_[a-f0-9]{32}\.(jpg|png|webp)$#', $ruta, $m)) return '';
    $origen = __DIR__ . '/' . $ruta;
    if (!is_file($origen)) return '';
    $nueva = 'uploads/copia_' . bin2hex(random_bytes(16)) . '.' . $m[1];
    return @copy($origen, __DIR__ . '/' . $nueva) ? $nueva : '';
}

function borrarImagenCopia(string $ruta): void
{
    if (preg_match(PATRON_IMAGEN_COPIA, $ruta)) {
        @unlink(__DIR__ . '/' . $ruta);
    }
}
