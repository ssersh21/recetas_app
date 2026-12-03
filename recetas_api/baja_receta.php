<?php
/**
 * Da de baja (borra) cualquier receta. Solo administradores.
 * POST: id_admin, id_receta
 * (Un usuario borra las suyas con eliminar_receta.php.)
 */
ob_start();
error_reporting(0);
ini_set('display_errors', 0);

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/auth_helper.php';
require_once __DIR__ . '/receta_helper.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responderJson(405, ["success" => false, "message" => "Método no permitido"]);
}

$idAdmin = (int)($_POST['id_admin'] ?? 0);
$idReceta = (int)($_POST['id_receta'] ?? 0);

try {
    $pdo = obtenerConexion();

    if (!esAdministrador($pdo, $idAdmin)) {
        responderJson(403, ["success" => false, "message" => "Solo un administrador puede dar de baja recetas"]);
    }

    $stmt = $pdo->prepare("SELECT imagen FROM receta WHERE id_receta = ?");
    $stmt->execute([$idReceta]);
    $receta = $stmt->fetch();
    if (!$receta) {
        responderJson(404, ["success" => false, "message" => "La receta no existe"]);
    }

    $pdo->prepare("DELETE FROM receta WHERE id_receta = ?")->execute([$idReceta]);
    borrarImagen($receta['imagen']);

    responderJson(200, ["success" => true, "message" => "Receta dada de baja correctamente"]);
} catch (PDOException $e) {
    responderJson(500, ["success" => false, "message" => "No se pudo dar de baja la receta"]);
}
