<?php

/**
 * Cálculo nutricional de las recetas en el SERVIDOR con USDA FoodData Central.
 *
 * - Cada ingrediente tiene en la BD su término en inglés (ingrediente.nombre_usda)
 *   y sus equivalencias (gramos_por_pieza, gramos_por_taza).
 * - Los valores por 100 g se guardan en nutricion_ingrediente: USDA se consulta
 *   una sola vez por ingrediente.
 * - Las especias/condimentos no se cuentan (aportan muy poco).
 */

if (is_file(__DIR__ . '/config.local.php')) {
    require_once __DIR__ . '/config.local.php';
}
if (!defined('USDA_API_KEY')) define('USDA_API_KEY', '');

const USDA_BUSQUEDA = 'https://api.nal.usda.gov/fdc/v1/foods/search';
const GRAMOS_PIEZA_DEFECTO = 100;
const GRAMOS_TAZA_DEFECTO = 240; // agua

/** Gramos que representa una cantidad en cierta unidad para ese ingrediente. */
function aGramos(float $cantidad, string $unidad, ?float $gramosPieza, ?float $gramosTaza): float
{
    $taza = $gramosTaza ?: GRAMOS_TAZA_DEFECTO;
    $densidad = $taza / 240; // g por ml
    switch ($unidad) {
        case 'Gramos (gr)':     return $cantidad;
        case 'Kilogramos (kg)': return $cantidad * 1000;
        case 'Mililitros (ml)': return $cantidad * $densidad;
        case 'Litros (L)':      return $cantidad * 1000 * $densidad;
        case 'Tazas':           return $cantidad * $taza;
        case 'Cucharadas':      return $cantidad * $taza / 16;
        case 'Cucharaditas':    return $cantidad * $taza / 48;
        case 'Piezas':          return $cantidad * ($gramosPieza ?: GRAMOS_PIEZA_DEFECTO);
        default:                return 0; // "Al gusto"
    }
}

/**
 * Busca un alimento en USDA (base SR Legacy, alimentos genéricos) y devuelve sus valores por 100 g.
 * Prefiere el resultado cuya descripción coincide exactamente con el término.
 * @return array|null ['fdc_id','descripcion','kcal','proteina','carbohidratos','grasa']
 */
function consultarUsda(string $termino): ?array
{
    if (USDA_API_KEY === '' || !function_exists('curl_init')) {
        return null;
    }
    // La búsqueda de USDA trata "or"/"and" como operadores, "-palabra" como "excluir" y
    // los paréntesis como agrupación: se quitan para buscar solo las palabras.
    $consulta = preg_replace('~[()/%"\'\-]+~', ' ', $termino);
    $consulta = preg_replace('~\b(or|and|not)\b~i', ' ', $consulta);
    $consulta = trim(preg_replace('~\s+~', ' ', $consulta));
    $alimentos = buscarUsda($consulta, true);      // primero exigiendo todas las palabras
    if (!$alimentos) {
        $alimentos = buscarUsda($consulta, false); // si no hay, búsqueda normal
    }
    if (!$alimentos) {
        return null;
    }

    // 1) coincidencia exacta; 2) el que comparte más palabras con el término (con
    //    menos palabras de sobra); así "Tortillas ... corn" no termina en "Puff pastry"
    $palabras = palabrasUsda($termino);
    $elegido = null;
    $mejor = -INF;
    foreach ($alimentos as $posicion => $a) {
        $descripcion = trim($a['description'] ?? '');
        if (strcasecmp($descripcion, trim($termino)) === 0) {
            $elegido = $a;
            break;
        }
        $suyas = palabrasUsda($descripcion);
        $comunes = count(array_intersect($palabras, $suyas));
        $puntaje = $comunes * 10 - count(array_diff($suyas, $palabras)) - $posicion * 0.1;
        if ($puntaje > $mejor) {
            $mejor = $puntaje;
            $elegido = $a;
        }
    }

    $valores = ['kcal' => null, 'proteina' => 0.0, 'carbohidratos' => 0.0, 'grasa' => 0.0];
    foreach ($elegido['foodNutrients'] ?? [] as $n) {
        $nombre = $n['nutrientName'] ?? '';
        $unidad = strtoupper($n['unitName'] ?? '');
        $valor = (float)($n['value'] ?? 0);
        // La energía viene en KCAL y en kJ: solo se toma kcal (antes se sumaban las dos)
        if ($nombre === 'Energy' && $unidad === 'KCAL' && $valores['kcal'] === null) $valores['kcal'] = $valor;
        elseif ($nombre === 'Protein') $valores['proteina'] = $valor;
        elseif ($nombre === 'Carbohydrate, by difference') $valores['carbohidratos'] = $valor;
        elseif ($nombre === 'Total lipid (fat)') $valores['grasa'] = $valor;
    }
    if ($valores['kcal'] === null) {
        return null;
    }

    return [
        'fdc_id' => (int)($elegido['fdcId'] ?? 0),
        'descripcion' => mb_substr((string)($elegido['description'] ?? ''), 0, 255),
    ] + $valores;
}

/** Resultados de la búsqueda en USDA (base SR Legacy). */
function buscarUsda(string $consulta, bool $todasLasPalabras): array
{
    $url = USDA_BUSQUEDA . '?' . http_build_query([
        'api_key' => USDA_API_KEY,
        'query' => $consulta,
        'dataType' => 'SR Legacy',
        'pageSize' => 25,
        'requireAllWords' => $todasLasPalabras ? 'true' : 'false',
    ]);
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 20]);
    $respuesta = curl_exec($ch);
    $codigo = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($respuesta === false || $codigo !== 200) {
        return [];
    }
    return json_decode($respuesta, true)['foods'] ?? [];
}

/** Palabras significativas de una descripción de USDA (en minúsculas, sin signos). */
function palabrasUsda(string $texto): array
{
    $partes = preg_split('~[^a-z0-9]+~', strtolower($texto), -1, PREG_SPLIT_NO_EMPTY);
    return array_values(array_unique(array_filter($partes, static fn($p) => strlen($p) > 1)));
}

/**
 * Valores por 100 g de un ingrediente (de la caché; si no está, consulta USDA y la guarda).
 * @return array|null ['kcal','proteina','carbohidratos','grasa']
 */
function nutricionIngrediente(PDO $pdo, int $idIngrediente, bool $consultarSiFalta = true): ?array
{
    $stmt = $pdo->prepare("SELECT kcal, proteina, carbohidratos, grasa FROM nutricion_ingrediente WHERE id_ingrediente = ?");
    $stmt->execute([$idIngrediente]);
    if ($fila = $stmt->fetch(PDO::FETCH_ASSOC)) {
        return array_map('floatval', $fila);
    }
    if (!$consultarSiFalta) {
        return null;
    }

    $stmt = $pdo->prepare("SELECT nombre_usda FROM ingrediente WHERE id_ingrediente = ?");
    $stmt->execute([$idIngrediente]);
    $termino = $stmt->fetchColumn();
    if (!$termino) {
        return null; // ingrediente nuevo sin término en inglés todavía
    }

    $datos = consultarUsda($termino);
    if ($datos === null) {
        return null;
    }
    $stmt = $pdo->prepare("
        REPLACE INTO nutricion_ingrediente (id_ingrediente, fdc_id, descripcion_usda, kcal, proteina, carbohidratos, grasa)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$idIngrediente, $datos['fdc_id'], $datos['descripcion'],
        $datos['kcal'], $datos['proteina'], $datos['carbohidratos'], $datos['grasa']]);

    return ['kcal' => $datos['kcal'], 'proteina' => $datos['proteina'],
        'carbohidratos' => $datos['carbohidratos'], 'grasa' => $datos['grasa']];
}

/**
 * Nutrición POR PORCIÓN de una receta, a partir de sus ingredientes guardados.
 * @return array|null ['calorias_porcion','proteinas_porcion','carbohidratos_porcion','grasas_porcion','cobertura']
 *         null si no se pudo calcular ningún ingrediente. cobertura = % de ingredientes con datos.
 */
function calcularNutricionReceta(PDO $pdo, int $idReceta): ?array
{
    $stmt = $pdo->prepare("
        SELECT ri.id_ingrediente, ri.cantidad, ri.unidad, i.gramos_por_pieza, i.gramos_por_taza, r.porciones
        FROM receta_ingrediente ri
        JOIN ingrediente i ON i.id_ingrediente = ri.id_ingrediente
        JOIN receta r ON r.id_receta = ri.id_receta
        WHERE ri.id_receta = ?
    ");
    $stmt->execute([$idReceta]);
    $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (!$filas) {
        return null;
    }

    $total = ['kcal' => 0.0, 'proteina' => 0.0, 'carbohidratos' => 0.0, 'grasa' => 0.0];
    $contados = 0;
    $considerados = 0;
    foreach ($filas as $f) {
        $gramos = aGramos((float)$f['cantidad'], $f['unidad'],
            $f['gramos_por_pieza'] !== null ? (float)$f['gramos_por_pieza'] : null,
            $f['gramos_por_taza'] !== null ? (float)$f['gramos_por_taza'] : null);
        if ($gramos <= 0) continue; // "Al gusto"
        $considerados++;
        $por100 = nutricionIngrediente($pdo, (int)$f['id_ingrediente']);
        if ($por100 === null) continue;
        $contados++;
        foreach ($total as $k => $v) {
            $total[$k] += $por100[$k] * $gramos / 100;
        }
    }
    if ($contados === 0) {
        return null;
    }

    $porciones = max(1, (int)$filas[0]['porciones']);
    return [
        'calorias_porcion' => round($total['kcal'] / $porciones, 2),
        'proteinas_porcion' => round($total['proteina'] / $porciones, 2),
        'carbohidratos_porcion' => round($total['carbohidratos'] / $porciones, 2),
        'grasas_porcion' => round($total['grasa'] / $porciones, 2),
        'cobertura' => (int)round($contados * 100 / max(1, $considerados)),
    ];
}

/**
 * Calcula la nutrición, la guarda en la receta y vuelve a poner las etiquetas automáticas.
 * Las etiquetas que escribió el usuario no se tocan.
 */
function actualizarNutricionYEtiquetas(PDO $pdo, int $idReceta): ?array
{
    $n = calcularNutricionReceta($pdo, $idReceta);

    $pdo->prepare("
        UPDATE receta SET calorias_porcion = ?, proteinas_porcion = ?, carbohidratos_porcion = ?, grasas_porcion = ?
        WHERE id_receta = ?
    ")->execute([
        $n['calorias_porcion'] ?? null, $n['proteinas_porcion'] ?? null,
        $n['carbohidratos_porcion'] ?? null, $n['grasas_porcion'] ?? null, $idReceta
    ]);

    $stmt = $pdo->prepare("SELECT tiempo_estimado FROM receta WHERE id_receta = ?");
    $stmt->execute([$idReceta]);
    $tiempo = (int)$stmt->fetchColumn();

    // Quitar las automáticas anteriores y volver a calcularlas
    $pdo->prepare("
        DELETE re FROM receta_etiqueta re JOIN etiqueta e ON e.id_etiqueta = re.id_etiqueta
        WHERE re.id_receta = ? AND e.automatica = 1
    ")->execute([$idReceta]);

    guardarEtiquetas($pdo, $idReceta, [], [
        'calorias_porcion' => $n['calorias_porcion'] ?? null,
        'proteinas_porcion' => $n['proteinas_porcion'] ?? null,
        'carbohidratos_porcion' => $n['carbohidratos_porcion'] ?? null,
        'grasas_porcion' => $n['grasas_porcion'] ?? null,
        'tiempo_estimado' => $tiempo,
    ]);

    return $n;
}
