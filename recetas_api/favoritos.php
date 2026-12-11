<?php
/**
 * Copias de recetas en favoritos (las que el autor borró).
 * POST accion=quitar_copia, id_usuario, id_guardado
 * (Las recetas que siguen existiendo se guardan o quitan con feedback_receta.php.)
 */
ob_start();
error_reporting(0);
ini_set('display_errors', 0);

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/favoritos_helper.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(405, ["success" => false, "message" => "Método no permitido"]);
}

$idUsuario = (int)($_POST['id_usuario'] ?? 0);
$idGuardado = (int)($_POST['id_guardado'] ?? 0);

try {
    $pdo = obtenerConexion();

    if (($_POST['accion'] ?? '') !== 'quitar_copia') {
        responderJson(400, ["success" => false, "message" => "Acción no válida"]);
    }
    if ($idUsuario <= 0 || $idGuardado <= 0 || !quitarCopia($pdo, $idUsuario, $idGuardado)) {
        responderJson(404, ["success" => false, "message" => "Esa receta no está en tus favoritos"]);
    }
    responderJson(200, ["success" => true, "message" => "Se quitó de favoritos"]);
} catch (PDOException $e) {
    responderJson(500, ["success" => false, "message" => "Error de conexión con la base de datos"]);
}
