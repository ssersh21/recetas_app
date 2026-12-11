<?php
/**
 * Lista de compras de lo programado (RQF: plan semanal y recetas programadas por el usuario).
 *
 * GET ?id_usuario=1[&desde=YYYY-MM-DD][&dias=7]
 *   -> {"success":true,"desde":"...","hasta":"...","comidas":5,
 *       "faltantes":[{"id_ingrediente":92,"nombre":"Jitomate","cantidad":3,"unidad":"Piezas",
 *                     "en_alacena":"1 Piezas","fecha":"2026-12-11",
 *                     "recetas":[{"id_receta":6,"receta":"Tacos...","fecha":"...","tiempo":"Comida","hora":"14:00"}]}]}
 *
 * Al marcar un faltante como comprado, la app lo agrega a la alacena (alacena.php) y la
 * lista se vuelve a calcular sola.
 */
ob_start();
error_reporting(0);
ini_set('display_errors', 0);

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/compras_helper.php';

header('Content-Type: application/json; charset=utf-8');

$idUsuario = (int)($_GET['id_usuario'] ?? 0);
$desde = $_GET['desde'] ?? date('Y-m-d');
$dias = max(1, min(31, (int)($_GET['dias'] ?? COMPRAS_DIAS)));

$d = DateTime::createFromFormat('Y-m-d', $desde);
if (!$d || $d->format('Y-m-d') !== $desde) {
    responderJson(400, ["success" => false, "message" => "Fecha no válida"]);
}

try {
    $pdo = obtenerConexion();

    $stmt = $pdo->prepare("SELECT 1 FROM usuario WHERE id_usuario = ?");
    $stmt->execute([$idUsuario]);
    if ($idUsuario <= 0 || !$stmt->fetchColumn()) {
        responderJson(401, ["success" => false, "message" => "Inicia sesión para ver tu lista de compras"]);
    }

    $hasta = (clone $d)->modify('+' . ($dias - 1) . ' day')->format('Y-m-d');
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM plan_comida WHERE id_usuario = ? AND fecha BETWEEN ? AND ? AND cocinada = 0
          AND (fecha > CURDATE() OR hora IS NULL OR hora >= CURTIME())
    ");
    $stmt->execute([$idUsuario, $desde, $hasta]);

    responderJson(200, [
        "success" => true,
        "desde" => $desde,
        "hasta" => $hasta,
        "comidas" => (int)$stmt->fetchColumn(),
        "faltantes" => ingredientesFaltantes($pdo, $idUsuario, $desde, $dias),
    ]);
} catch (Exception $e) {
    responderJson(500, ["success" => false, "message" => "No se pudo calcular la lista de compras"]);
}
