<?php

/**
 * Lista las recetas con sus ingredientes, condimentos y pasos.
 * Soporta consulta pública y consulta de administración.
 *
 * Parámetros opcionales (GET):
 *   buscar         texto a buscar en el nombre de la receta, un ingrediente o una etiqueta
 *   id             devuelve solo la receta con ese id
 *   admin          si es 1, omite los filtros de estado/visibilidad
 *   min_reportes   devuelve solo recetas con reportes >= valor (ej. 5)
 *   limite         máximo de recetas (por defecto 50, máximo 100)
 *   autor=X        recetas de ese usuario ("Mis recetas"), en cualquier estado
 *   yo=X           además de las públicas, incluye las de ese usuario que no están publicadas
 *   excluir_autor  oculta las recetas de ese usuario (el Inicio es para explorar las de otros)
 *   guardadas=X    favoritos de X: las recetas que guardó y, si el autor las borró,
 *                  la copia que se conservó (con "copia": true e "id_guardado")
 */

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/recetas_consulta.php';
require_once __DIR__ . '/favoritos_helper.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = obtenerConexion();

    $opciones = [
        'buscar' => $_GET['buscar'] ?? '',
        'id' => $_GET['id'] ?? 0,
        'admin' => ($_GET['admin'] ?? '') === '1',
        'min_reportes' => $_GET['min_reportes'] ?? 0,
        'limite' => $_GET['limite'] ?? 50,
        'autor' => $_GET['autor'] ?? 0,
        'yo' => $_GET['yo'] ?? 0,
        'excluir_autor' => $_GET['excluir_autor'] ?? 0,
        'guardadas' => $_GET['guardadas'] ?? 0,
    ];
    $respuesta = consultarRecetas($pdo, $opciones);

    if ((int)$opciones['guardadas'] > 0) {
        $respuesta = array_merge($respuesta, copiasGuardadas($pdo, (int)$opciones['guardadas']));
    }

    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "error" => true,
        "mensaje" => "Error al consultar las recetas"
    ], JSON_UNESCAPED_UNICODE);
}
