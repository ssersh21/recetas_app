<?php
/**
 * Generador de dietas personalizadas (plan del día).
 *
 * POST id_usuario, fecha (YYYY-MM-DD), calorias (meta diaria), tiempos (3|5),
 *      peso (kg), objetivo, nivel_cocina, alergias (JSON ["Cacahuate",...]),
 *      aversiones (JSON), tiempo (opcional: regenera SOLO ese tiempo de comida)
 *
 * Reglas (propuesta del proyecto):
 *  - Distribución: 5 tiempos 25/10/30/10/25 %, 3 tiempos 30/40/30 %.
 *  - Proteína mínima diaria: 0.8 g/kg (1.6 g/kg si el objetivo es ganar músculo).
 *  - Se excluyen recetas con ingredientes a los que es alérgico o que le disgustan.
 *  - Se priorizan recetas cuyos ingredientes están en su alacena y de su nivel de cocina.
 *  - Siempre 1 porción, dentro de ±10 % de la meta del tiempo (si ninguna cumple, la más cercana).
 *  - No repite receta en el mismo día.
 *
 * Respuesta: {"success":true,"message":"...","resumen":{...}}  (el plan se lee con plan.php)
 */
ob_start();
error_reporting(0);
ini_set('display_errors', 0);

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/auth_helper.php';

header('Content-Type: application/json; charset=utf-8');

const DISTRIBUCION = [
    5 => ['Desayuno' => 0.25, 'Colación matutina' => 0.10, 'Comida' => 0.30, 'Colación vespertina' => 0.10, 'Cena' => 0.25],
    3 => ['Desayuno' => 0.30, 'Comida' => 0.40, 'Cena' => 0.30],
];
// RQNF6.1.1: todo lo agendado lleva hora; el generador pone una por omisión (se puede cambiar)
const HORA_POR_TIEMPO = ['Desayuno' => '08:00', 'Colación matutina' => '11:00', 'Comida' => '14:00',
    'Colación vespertina' => '17:00', 'Cena' => '20:00'];
const NIVELES = ['principiante' => 1, 'intermedio' => 2, 'avanzado' => 3];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(405, ["success" => false, "message" => "Método no permitido"]);
}

$idUsuario = (int)($_POST['id_usuario'] ?? 0);
$fecha = $_POST['fecha'] ?? '';
$calorias = (float)($_POST['calorias'] ?? 0);
$tiempos = (int)($_POST['tiempos'] ?? 3) === 5 ? 5 : 3;
$peso = (float)($_POST['peso'] ?? 0);
$objetivo = mb_strtolower(trim($_POST['objetivo'] ?? ''));
$nivelCocina = mb_strtolower(trim($_POST['nivel_cocina'] ?? ''));
$soloTiempo = trim($_POST['tiempo'] ?? '');
$evitar = array_merge(listaJson($_POST['alergias'] ?? '[]'), listaJson($_POST['aversiones'] ?? '[]'));

function listaJson($valor): array
{
    $lista = json_decode((string)$valor, true);
    if (!is_array($lista)) return [];
    return array_values(array_filter(array_map(static fn($s) => trim((string)$s), $lista), static fn($s) => $s !== ''));
}

function sinAcentos(string $s): string
{
    return strtr(mb_strtolower($s), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n']);
}

$d = DateTime::createFromFormat('Y-m-d', $fecha);
if (!$d || $d->format('Y-m-d') !== $fecha) {
    responderJson(400, ["success" => false, "message" => "Fecha no válida"]);
}
if ($calorias < 800 || $calorias > 6000) {
    responderJson(400, ["success" => false, "message" => "Completa tu perfil para calcular tu meta de calorías"]);
}
$slots = DISTRIBUCION[$tiempos];
if ($soloTiempo !== '' && !isset($slots[$soloTiempo])) {
    responderJson(400, ["success" => false, "message" => "Tiempo de comida no válido"]);
}

try {
    $pdo = obtenerConexion();

    $stmt = $pdo->prepare("SELECT 1 FROM usuario WHERE id_usuario = ?");
    $stmt->execute([$idUsuario]);
    if ($idUsuario <= 0 || !$stmt->fetchColumn()) {
        responderJson(401, ["success" => false, "message" => "Inicia sesión para generar tu plan"]);
    }

    // ---------------------------------------------------------------- Candidatas
    $recetas = $pdo->query("
        SELECT id_receta, nombre, nivel_dificultad, calorias_porcion, proteinas_porcion,
               carbohidratos_porcion, grasas_porcion
        FROM receta
        WHERE estado = 'publicada' AND calorias_porcion IS NOT NULL AND calorias_porcion > 0
    ")->fetchAll(PDO::FETCH_ASSOC);

    $ingredientes = [];
    foreach ($pdo->query("
        SELECT ri.id_receta, ri.id_ingrediente, i.nombre FROM receta_ingrediente ri
        JOIN ingrediente i ON i.id_ingrediente = ri.id_ingrediente
    ") as $f) {
        $ingredientes[(int)$f['id_receta']][(int)$f['id_ingrediente']] = sinAcentos($f['nombre']);
    }

    $stmt = $pdo->prepare("SELECT id_ingrediente FROM alacena WHERE id_usuario = ?");
    $stmt->execute([$idUsuario]);
    $alacena = array_flip(array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)));

    $evitarNorm = array_map('sinAcentos', $evitar);
    $nivelUsuario = NIVELES[$nivelCocina] ?? 3; // explorador o sin dato: todas

    $candidatas = [];
    foreach ($recetas as $r) {
        $id = (int)$r['id_receta'];
        $suyos = $ingredientes[$id] ?? [];
        // Alergias / alimentos que no le gustan (por nombre, sin acentos)
        foreach ($suyos as $nombreIng) {
            foreach ($evitarNorm as $e) {
                if ($e !== '' && (str_contains($nombreIng, $e) || str_contains($e, $nombreIng))) continue 3;
            }
        }
        if ((NIVELES[$r['nivel_dificultad']] ?? 1) > $nivelUsuario) continue;

        $enAlacena = 0;
        foreach (array_keys($suyos) as $idIng) if (isset($alacena[$idIng])) $enAlacena++;
        $r['alacena'] = $suyos ? $enAlacena / count($suyos) : 0;
        $candidatas[$id] = $r;
    }

    if (!$candidatas) {
        responderJson(422, ["success" => false, "message" =>
            "No hay recetas que cumplan tus restricciones (alergias, alimentos que no te gustan o nivel de cocina)"]);
    }

    // Recetas ya planeadas ese día (para no repetir al regenerar un solo tiempo)
    $stmt = $pdo->prepare("SELECT tiempo, id_receta FROM plan_comida WHERE id_usuario = ? AND fecha = ?");
    $stmt->execute([$idUsuario, $fecha]);
    $yaEnElDia = [];
    $actual = null; // RQNF9.8: la receta regenerada debe ser distinta de la actual
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $f) {
        if ($f['tiempo'] !== $soloTiempo) $yaEnElDia[(int)$f['id_receta']] = true;
        else $actual = (int)$f['id_receta'];
    }

    // ---------------------------------------------------------------- Elección
    $usadas = $soloTiempo !== '' ? $yaEnElDia : [];
    $guardar = $pdo->prepare("
        INSERT INTO plan_comida (id_usuario, fecha, tiempo, hora, id_receta, porciones, cocinada)
        VALUES (?, ?, ?, ?, ?, ?, 0)
        ON DUPLICATE KEY UPDATE id_receta = VALUES(id_receta), porciones = VALUES(porciones), cocinada = 0,
            hora = COALESCE(hora, VALUES(hora))
    ");

    $pdo->beginTransaction();
    foreach ($slots as $tiempo => $porcentaje) {
        if ($soloTiempo !== '' && $tiempo !== $soloTiempo) continue;
        $meta = $calorias * $porcentaje;

        // Sin repetir recetas en el día (si ya no quedan, se permite repetir) y,
        // al regenerar, nunca la misma que ya tenía ese tiempo
        $disponibles = array_filter($candidatas, static fn($r) =>
            (int)$r['id_receta'] !== $actual && !isset($usadas[(int)$r['id_receta']]), ARRAY_FILTER_USE_BOTH);
        if (!$disponibles) {
            $disponibles = array_filter($candidatas, static fn($r) => (int)$r['id_receta'] !== $actual);
        }
        if (!$disponibles) continue;

        // RQNF9.3: siempre 1 porción; dentro de ±10 % de la meta del tiempo.
        // RQNF9.5: entre las que cumplen, la de mayor % de ingredientes en la alacena.
        // Si ninguna cumple, la de menor diferencia.
        $mejor = null;
        $mejorClave = null;
        foreach ($disponibles as $id => $r) {
            $diferencia = abs((float)$r['calorias_porcion'] - $meta) / $meta;
            $cumple = $diferencia <= 0.10;
            $clave = [$cumple ? 0 : 1, $cumple ? -$r['alacena'] : 0, $diferencia, mt_rand()];
            if ($mejorClave === null || $clave < $mejorClave) {
                $mejorClave = $clave;
                $mejor = $id;
            }
        }
        $usadas[$mejor] = true;
        $guardar->execute([$idUsuario, $fecha, $tiempo, HORA_POR_TIEMPO[$tiempo], $mejor, 1]);
    }
    $pdo->commit();

    // ---------------------------------------------------------------- Resumen del día
    $stmt = $pdo->prepare("
        SELECT SUM(r.calorias_porcion * p.porciones) kcal, SUM(r.proteinas_porcion * p.porciones) proteina,
               SUM(r.carbohidratos_porcion * p.porciones) carbohidratos, SUM(r.grasas_porcion * p.porciones) grasa
        FROM plan_comida p JOIN receta r ON r.id_receta = p.id_receta
        WHERE p.id_usuario = ? AND p.fecha = ?
    ");
    $stmt->execute([$idUsuario, $fecha]);
    $total = array_map('floatval', $stmt->fetch(PDO::FETCH_ASSOC));

    // "Ganar músculo" (se busca "scul" para que funcione aunque el acento llegue mal codificado)
    $factorProteina = str_contains($objetivo, 'scul') ? 1.6 : 0.8;
    $proteinaMinima = $peso > 0 ? round($peso * $factorProteina, 1) : null;

    $mensaje = $soloTiempo !== '' ? "Se cambió la receta de $soloTiempo" : "Plan del día generado";
    if ($proteinaMinima !== null && $total['proteina'] < $proteinaMinima) {
        $mensaje .= ". Ojo: la proteína queda por debajo de tu mínimo diario";
    }

    responderJson(200, [
        "success" => true,
        "message" => $mensaje,
        "resumen" => [
            "calorias" => round($total['kcal'], 0),
            "calorias_meta" => round($calorias, 0),
            "proteina" => round($total['proteina'], 1),
            "proteina_minima" => $proteinaMinima,
            "carbohidratos" => round($total['carbohidratos'], 1),
            "grasa" => round($total['grasa'], 1),
        ],
    ]);
} catch (PDOException $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    responderJson(500, ["success" => false, "message" => "Error de conexión con la base de datos"]);
}
