<?php
/**
 * Llena la caché de USDA (nutricion_ingrediente) y recalcula la nutrición y las
 * etiquetas automáticas de TODAS las recetas.
 *
 *   C:\xampp\php\php.exe recetas_api\sql\09_cargar_nutricion_usda.php           (solo lo que falta)
 *   C:\xampp\php\php.exe recetas_api\sql\09_cargar_nutricion_usda.php --todo    (vuelve a consultar todo)
 *
 * Necesita USDA_API_KEY en recetas_api/config.local.php.
 */
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../auth_helper.php';
require_once __DIR__ . '/../receta_helper.php';

if (USDA_API_KEY === '') {
    fwrite(STDERR, "Falta USDA_API_KEY en recetas_api/config.local.php\n");
    exit(1);
}

$pdo = obtenerConexion();
if (in_array('--todo', $argv, true)) {
    $pdo->exec("DELETE FROM nutricion_ingrediente");
}

$ingredientes = $pdo->query("
    SELECT i.id_ingrediente, i.nombre, i.nombre_usda
    FROM ingrediente i
    LEFT JOIN nutricion_ingrediente n ON n.id_ingrediente = i.id_ingrediente
    WHERE n.id_ingrediente IS NULL
    ORDER BY i.nombre
")->fetchAll();

$sinDatos = [];
foreach ($ingredientes as $i) {
    $n = nutricionIngrediente($pdo, (int)$i['id_ingrediente']);
    if ($n === null) {
        $sinDatos[] = $i['nombre'];
    }
    usleep(150000); // no saturar la API
}
echo "Ingredientes consultados: " . count($ingredientes) . " | sin datos: " . count($sinDatos) . "\n";
if ($sinDatos) echo "  Sin datos: " . implode(', ', $sinDatos) . "\n";

$recetas = $pdo->query("SELECT id_receta, nombre FROM receta ORDER BY id_receta")->fetchAll();
foreach ($recetas as $r) {
    $n = actualizarNutricionYEtiquetas($pdo, (int)$r['id_receta']);
    printf("Receta %-3d %-40s %s\n", $r['id_receta'], mb_substr($r['nombre'], 0, 40),
        $n ? sprintf('%.0f kcal, %.1f g prot (%d%% ingredientes)', $n['calorias_porcion'], $n['proteinas_porcion'], $n['cobertura'])
           : 'sin datos');
}
