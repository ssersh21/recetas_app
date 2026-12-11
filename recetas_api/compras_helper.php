<?php
/**
 * Lista de compras: ingredientes que faltan para cocinar lo programado.
 *
 * Se toman las comidas sin cocinar de plan_comida (las del plan semanal y las que el
 * usuario programó desde la receta), se calcula cuánto pide cada receta para las
 * porciones planeadas y se resta lo que hay en la alacena. Todo se compara en gramos
 * (aGramos de nutricion_helper.php), así 500 gr en la alacena cubren 2 tazas de arroz.
 * Los condimentos y lo que va "Al gusto" no entran (la alacena solo guarda ingredientes).
 */
require_once __DIR__ . '/nutricion_helper.php';
require_once __DIR__ . '/unidades_helper.php';

const COMPRAS_DIAS = 7;

/**
 * @return array [ ['id_ingrediente','nombre','cantidad','unidad','en_alacena','fecha','recetas'=>[...]], ... ]
 *               ordenado por la fecha de la primera comida que lo necesita
 */
function ingredientesFaltantes(PDO $pdo, int $idUsuario, string $desde, int $dias = COMPRAS_DIAS): array
{
    $hasta = (new DateTime($desde))->modify('+' . ($dias - 1) . ' day')->format('Y-m-d');

    $stmt = $pdo->prepare("
        SELECT p.fecha, p.tiempo, p.hora, p.porciones AS porciones_plan, r.id_receta, r.nombre AS receta,
               r.porciones AS porciones_receta, ri.cantidad, ri.unidad,
               i.id_ingrediente, i.nombre, i.gramos_por_pieza, i.gramos_por_taza
        FROM plan_comida p
        JOIN receta r ON r.id_receta = p.id_receta
        JOIN receta_ingrediente ri ON ri.id_receta = r.id_receta
        JOIN ingrediente i ON i.id_ingrediente = ri.id_ingrediente
        WHERE p.id_usuario = ? AND p.fecha BETWEEN ? AND ? AND p.cocinada = 0
          AND (p.fecha > CURDATE() OR p.hora IS NULL OR p.hora >= CURTIME())  -- lo de hoy que ya pasó no cuenta
        ORDER BY p.fecha, p.hora
    ");
    $stmt->execute([$idUsuario, $desde, $hasta]);

    $necesario = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $f) {
        if ($f['unidad'] === 'Al gusto') continue;
        $factor = (float)$f['porciones_plan'] / max(1, (int)$f['porciones_receta']);
        $cantidad = (float)$f['cantidad'] * $factor;
        $g = aGramos($cantidad, $f['unidad'], (float)$f['gramos_por_pieza'] ?: null, (float)$f['gramos_por_taza'] ?: null);
        if ($g <= 0) continue;

        $id = (int)$f['id_ingrediente'];
        if (!isset($necesario[$id])) {
            $necesario[$id] = ['id_ingrediente' => $id, 'nombre' => $f['nombre'], 'gramos' => 0.0,
                'unidades' => [], 'cantidad_unidad' => 0.0, 'fecha' => $f['fecha'], 'recetas' => [],
                'gramos_por_pieza' => (float)$f['gramos_por_pieza'] ?: null,
                'gramos_por_taza' => (float)$f['gramos_por_taza'] ?: null];
        }
        $n = &$necesario[$id];
        $n['gramos'] += $g;
        $n['unidades'][$f['unidad']] = true;
        $n['cantidad_unidad'] += $cantidad;
        $clave = $f['fecha'] . $f['tiempo'];
        $n['recetas'][$clave] = [
            'id_receta' => (int)$f['id_receta'], 'receta' => $f['receta'], 'fecha' => $f['fecha'],
            'tiempo' => $f['tiempo'], 'hora' => $f['hora'] === null ? null : substr($f['hora'], 0, 5),
        ];
        unset($n);
    }
    if (!$necesario) return [];

    // Alacena del usuario, en gramos
    $stmt = $pdo->prepare("
        SELECT a.id_ingrediente, a.cantidad, a.unidad, i.gramos_por_pieza, i.gramos_por_taza
        FROM alacena a JOIN ingrediente i ON i.id_ingrediente = a.id_ingrediente WHERE a.id_usuario = ?
    ");
    $stmt->execute([$idUsuario]);
    $alacena = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $a) {
        $alacena[(int)$a['id_ingrediente']] = [
            'gramos' => aGramos((float)$a['cantidad'], $a['unidad'], (float)$a['gramos_por_pieza'] ?: null,
                (float)$a['gramos_por_taza'] ?: null),
            'texto' => rtrim(rtrim(number_format((float)$a['cantidad'], 2, '.', ''), '0'), '.') . ' ' . $a['unidad'],
        ];
    }

    // Medidas que acepta la alacena para cada ingrediente (para poder pasarlo como "comprado")
    $permitidas = obtenerUnidadesPorAlimento($pdo, 'ingrediente', array_keys($necesario), 'alacena');

    $faltantes = [];
    foreach ($necesario as $id => $n) {
        $tengo = $alacena[$id]['gramos'] ?? 0;
        $faltaG = $n['gramos'] - $tengo;
        if ($faltaG <= 0.5) continue;

        [$cantidad, $unidad] = cantidadParaComprar($faltaG, $n, $permitidas[$id] ?? []);
        $faltantes[] = [
            'id_ingrediente' => $id,
            'nombre' => $n['nombre'],
            'cantidad' => $cantidad,
            'unidad' => $unidad,
            'en_alacena' => isset($alacena[$id]) ? $alacena[$id]['texto'] : null,
            'fecha' => $n['fecha'],
            'recetas' => array_values($n['recetas']),
        ];
    }
    usort($faltantes, static fn($a, $b) => [$a['fecha'], $a['nombre']] <=> [$b['fecha'], $b['nombre']]);
    return $faltantes;
}

/**
 * Expresa lo que falta en una medida de la alacena: la misma que usa la receta si se puede
 * (y no se tiene nada en otra medida); si no, gramos, mililitros o piezas.
 */
function cantidadParaComprar(float $gramos, array $n, array $permitidas): array
{
    $unidadesReceta = array_keys($n['unidades']);
    $candidatas = count($unidadesReceta) === 1 ? [$unidadesReceta[0]] : [];
    array_push($candidatas, 'Gramos (gr)', 'Mililitros (ml)', 'Piezas');
    foreach ($candidatas as $u) {
        if ($permitidas && !in_array($u, $permitidas, true)) continue;
        $porUnidad = aGramos(1, $u, $n['gramos_por_pieza'], $n['gramos_por_taza']);
        if ($porUnidad <= 0) continue;
        $cantidad = $gramos / $porUnidad;
        // Piezas enteras; gramos y mililitros redondeados hacia arriba
        $cantidad = in_array($u, ['Piezas', 'Gramos (gr)', 'Mililitros (ml)'], true)
            ? ceil($cantidad - 0.01) : ceil($cantidad * 10 - 0.01) / 10;
        return [max($cantidad, 0.1), $u];
    }
    return [ceil($gramos), 'Gramos (gr)'];
}

/**
 * Recordatorios: si a una comida de hoy o mañana le faltan ingredientes, crea un aviso
 * (una sola vez por comida). Se llama al consultar los avisos (notificaciones.php).
 */
function recordarCompras(PDO $pdo, int $idUsuario): void
{
    $hoy = date('Y-m-d');
    $porComida = [];
    foreach (ingredientesFaltantes($pdo, $idUsuario, $hoy, 2) as $f) {
        foreach ($f['recetas'] as $r) {
            $clave = $r['fecha'] . '|' . $r['tiempo'];
            $porComida[$clave]['receta'] = $r;
            $porComida[$clave]['faltan'][] = $f['nombre'];
        }
    }

    $existe = $pdo->prepare("SELECT 1 FROM notificacion WHERE id_usuario = ? AND tipo = 'compras' AND titulo = ?");
    $crear = $pdo->prepare("
        INSERT INTO notificacion (id_usuario, tipo, titulo, mensaje, id_receta) VALUES (?, 'compras', ?, ?, ?)
    ");
    foreach ($porComida as $c) {
        $r = $c['receta'];
        $cuando = $r['fecha'] === $hoy ? 'hoy' : 'mañana';
        $titulo = mb_substr("Te faltan ingredientes para $cuando: {$r['receta']} ({$r['tiempo']} " . date('d/m', strtotime($r['fecha'])) . ")", 0, 120);
        $existe->execute([$idUsuario, $titulo]);
        if ($existe->fetchColumn()) continue;
        $mensaje = "Lo programaste para " . ($r['hora'] ? "las {$r['hora']} de " : '') . "$cuando. Te falta: "
            . implode(', ', array_unique($c['faltan'])) . ". Ya está en tu lista de compras.";
        $crear->execute([$idUsuario, $titulo, mb_substr($mensaje, 0, 500), $r['id_receta']]);
    }
}
