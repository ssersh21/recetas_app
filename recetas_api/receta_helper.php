<?php

/**
 * Lógica compartida por guardar_receta.php y editar_receta.php.
 * Todas las funciones lanzan Exception con un mensaje para el usuario si algo no es válido.
 */

require_once __DIR__ . '/unidades_helper.php';
require_once __DIR__ . '/moderacion_helper.php';
require_once __DIR__ . '/nutricion_helper.php';

// RQNF2.6.1
const NOMBRE_MIN = 3, NOMBRE_MAX = 100;
const PORCIONES_MAX = 20;
const TIEMPO_MAX = 600;
const PASO_MAX = 500;
const DESCRIPCION_MAX = 1000;

const DIFICULTADES = ['principiante', 'intermedio', 'avanzado'];

/** Lee y valida los datos generales. Devuelve un arreglo listo para la tabla receta. */
function leerDatosGenerales(array $data): array
{
    $nombre = trim($data['nombre'] ?? '');
    $porciones = (int)($data['porciones'] ?? 0);
    $tiempo = (int)($data['tiempo_estimado'] ?? 0);
    $dificultad = strtolower(trim($data['nivel_dificultad'] ?? 'principiante'));

    if (mb_strlen($nombre) < NOMBRE_MIN || mb_strlen($nombre) > NOMBRE_MAX) {
        throw new Exception("El nombre debe tener de " . NOMBRE_MIN . " a " . NOMBRE_MAX . " caracteres");
    }
    if ($porciones < 1 || $porciones > PORCIONES_MAX) {
        throw new Exception("Las porciones deben ser un número entero de 1 a " . PORCIONES_MAX);
    }
    if ($tiempo < 1 || $tiempo > TIEMPO_MAX) {
        throw new Exception("El tiempo estimado debe ser de 1 a " . TIEMPO_MAX . " minutos");
    }
    $descripcion = trim($data['descripcion'] ?? '');
    if (mb_strlen($descripcion) > DESCRIPCION_MAX) {
        throw new Exception("La descripción puede tener máximo " . DESCRIPCION_MAX . " caracteres");
    }
    $imagen = validarRutaImagen($data['imagen'] ?? null);
    if ($imagen === null) {
        throw new Exception("Agrega la imagen principal de la receta");
    }
    if (!in_array($dificultad, DIFICULTADES, true)) {
        throw new Exception("Nivel de dificultad no válido");
    }

    return [
        'nombre' => $nombre,
        'porciones' => $porciones,
        'tiempo_estimado' => $tiempo,
        'nivel_dificultad' => $dificultad,
        'descripcion' => $descripcion,
        'imagen' => $imagen,
        'calorias_porcion' => numeroONull($data['calorias_porcion'] ?? null),
        'proteinas_porcion' => numeroONull($data['proteinas_porcion'] ?? null),
        'carbohidratos_porcion' => numeroONull($data['carbohidratos_porcion'] ?? null),
        'grasas_porcion' => numeroONull($data['grasas_porcion'] ?? null),
    ];
}

function numeroONull($valor): ?float
{
    if ($valor === null || $valor === '' || !is_numeric($valor)) {
        return null;
    }
    $n = round((float)$valor, 2);
    return ($n < 0 || $n > 99999) ? null : $n;
}

/** Solo se aceptan imágenes que subió subir_imagen.php (uploads/receta_*.ext). */
function validarRutaImagen($ruta): ?string
{
    $ruta = trim((string)$ruta);
    if ($ruta === '') {
        return null;
    }
    if (!preg_match('#^uploads/receta_[a-f0-9]{32}\.(jpg|png|webp)$#', $ruta)) {
        throw new Exception("La imagen de la receta no es válida");
    }
    if (!is_file(__DIR__ . '/' . $ruta)) {
        throw new Exception("La imagen de la receta no se encontró en el servidor; súbela de nuevo");
    }
    return $ruta;
}

function borrarImagen(?string $ruta): void
{
    if ($ruta && preg_match('#^uploads/receta_[a-f0-9]{32}\.(jpg|png|webp)$#', $ruta)) {
        @unlink(__DIR__ . '/' . $ruta);
    }
}

/** Ingredientes, condimentos, pasos, utensilios y etiquetas de la receta. */
function guardarDetalleReceta(PDO $pdo, int $idReceta, array $data, array $generales): void
{
    $ingredientes = is_array($data['ingredientes'] ?? null) ? $data['ingredientes'] : [];
    $condimentos = is_array($data['condimentos'] ?? null) ? $data['condimentos'] : [];
    $pasos = is_array($data['pasos'] ?? null) ? $data['pasos'] : [];
    $utensilios = is_array($data['utensilios'] ?? null) ? $data['utensilios'] : [];

    $hayPrincipal = false;
    foreach ($ingredientes as $ing) {
        if (($ing['tipo'] ?? 'principal') !== 'complementario') $hayPrincipal = true;
    }
    if (!$hayPrincipal) {
        throw new Exception("Agrega al menos un ingrediente principal");
    }

    // ---------- Ingredientes ----------
    $stmt = $pdo->prepare("
        INSERT INTO receta_ingrediente (id_receta, id_ingrediente, cantidad, unidad, tipo)
        VALUES (?, ?, ?, ?, ?)
    ");
    $vistos = [];
    foreach ($ingredientes as $ing) {
        $id = (int)($ing['id_ingrediente'] ?? 0);
        $unidad = trim($ing['unidad'] ?? '');
        $cantidad = (float)($ing['cantidad'] ?? 0);
        $tipo = ($ing['tipo'] ?? '') === 'complementario' ? 'complementario' : 'principal';

        if ($id <= 0) throw new Exception("Se recibió un ingrediente inválido");
        if (isset($vistos[$id])) throw new Exception("Un ingrediente está repetido en la receta");
        $vistos[$id] = true;
        if ($unidad === '') throw new Exception("La unidad de un ingrediente es obligatoria");
        validarCantidad($cantidad, $unidad);

        $error = validarUnidad($pdo, 'ingrediente', $id, $unidad, 'receta');
        if ($error !== null) throw new Exception($error);

        $stmt->execute([$idReceta, $id, $cantidad, $unidad, $tipo]);
    }

    // ---------- Condimentos ----------
    $stmt = $pdo->prepare("
        INSERT INTO receta_especia (id_receta, id_especia, cantidad, unidad) VALUES (?, ?, ?, ?)
    ");
    $vistos = [];
    foreach ($condimentos as $c) {
        $id = (int)($c['id_especia'] ?? ($c['id_condimento'] ?? 0));
        $unidad = trim($c['unidad'] ?? '');
        $cantidad = (float)($c['cantidad'] ?? 0);

        if ($id <= 0) throw new Exception("Se recibió un condimento inválido");
        if (isset($vistos[$id])) throw new Exception("Un condimento está repetido en la receta");
        $vistos[$id] = true;
        if ($unidad === '') throw new Exception("La unidad de un condimento es obligatoria");
        validarCantidad($cantidad, $unidad);

        $error = validarUnidad($pdo, 'especia', $id, $unidad, 'receta');
        if ($error !== null) throw new Exception($error);

        $stmt->execute([$idReceta, $id, $cantidad, $unidad]);
    }

    // ---------- Pasos ----------
    $stmt = $pdo->prepare("INSERT INTO paso (id_receta, numero_paso, descripcion) VALUES (?, ?, ?)");
    $numero = 1;
    foreach ($pasos as $paso) {
        $texto = trim(is_string($paso) ? $paso : ($paso['descripcion'] ?? ''));
        if ($texto === '') continue;
        if (mb_strlen($texto) > PASO_MAX) {
            throw new Exception("Cada paso puede tener máximo " . PASO_MAX . " caracteres (paso $numero)");
        }
        $stmt->execute([$idReceta, $numero++, $texto]);
    }
    if ($numero === 1) {
        throw new Exception("Agrega al menos un paso");
    }

    // ---------- Utensilios (del catálogo) ----------
    $stmt = $pdo->prepare("
        INSERT IGNORE INTO receta_utensilio (id_receta, id_utensilio)
        SELECT ?, id_utensilio FROM utensilio WHERE id_utensilio = ? AND activo = 1
    ");
    foreach ($utensilios as $u) {
        $id = (int)(is_array($u) ? ($u['id_utensilio'] ?? 0) : $u);
        if ($id > 0) $stmt->execute([$idReceta, $id]);
    }

    // ---------- Nutrición (USDA, en el servidor) y etiquetas automáticas ----------
    actualizarNutricionYEtiquetas($pdo, $idReceta);
}

/** "Al gusto" permite cantidad 0; cualquier otra unidad necesita cantidad > 0. */
function validarCantidad(float $cantidad, string $unidad): void
{
    if ($unidad === 'Al gusto') {
        if ($cantidad < 0) throw new Exception("La cantidad no puede ser negativa");
        return;
    }
    if ($cantidad <= 0 || $cantidad > 99999) {
        throw new Exception("La cantidad de cada ingrediente debe ser mayor a 0");
    }
}

/**
 * Etiquetas de la receta: las reglas están en la tabla etiqueta (nivel de dificultad y
 * valores por porción de la API de USDA) y las aplica el procedimiento asignar_etiquetas.
 * El usuario no las elige. La receta ya debe tener guardada su nutrición.
 */
function guardarEtiquetas(PDO $pdo, int $idReceta): void
{
    $stmt = $pdo->prepare("CALL asignar_etiquetas(?)");
    $stmt->execute([$idReceta]);
    $stmt->closeCursor();
}

/** Borra todo lo que cuelga de la receta (se usa antes de volver a guardarlo al editar). */
function borrarDetalleReceta(PDO $pdo, int $idReceta): void
{
    foreach (['receta_ingrediente', 'receta_especia', 'paso', 'receta_utensilio', 'receta_etiqueta'] as $tabla) {
        $pdo->prepare("DELETE FROM $tabla WHERE id_receta = ?")->execute([$idReceta]);
    }
}

/** Lee el JSON del cuerpo de la petición. */
function leerJsonEntrada(): array
{
    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        responderJson(400, ["success" => false, "mensaje" => "El JSON recibido no es válido"]);
    }
    return $data;
}
