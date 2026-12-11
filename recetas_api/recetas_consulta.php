<?php
/**
 * Consulta de recetas en el formato que usa la app (recetas.php y las copias de favoritos).
 *
 * Opciones: buscar, id, admin, min_reportes, limite, autor, yo, excluir_autor, guardadas
 * (mismo significado que los parámetros GET de recetas.php).
 */
function consultarRecetas(PDO $pdo, array $o): array
{
    $buscar = trim((string)($o['buscar'] ?? ''));
    $idReceta = (int)($o['id'] ?? 0);
    $isAdmin = !empty($o['admin']);
    $minReportes = (int)($o['min_reportes'] ?? 0);
    $limite = max(1, min(100, (int)($o['limite'] ?? 50)));
    $autor = (int)($o['autor'] ?? 0);
    $yo = (int)($o['yo'] ?? 0);
    $excluirAutor = (int)($o['excluir_autor'] ?? 0);
    $guardadas = (int)($o['guardadas'] ?? 0);

    // Los reportes de los usuarios se guardan en reporte_receta (feedback_receta.php)
    $joinReporte = "LEFT JOIN reporte_receta rep ON rep.id_receta = r.id_receta";
    $colReportes = "COUNT(DISTINCT rep.id_reporte) AS total_reportes";
    
    $sql = "
        SELECT
            r.id_receta,
            r.nombre,
            r.porciones,
            r.tiempo_estimado,
            r.nivel_dificultad,
            r.imagen,
            r.descripcion,
            r.id_usuario,
            u.nombre AS autor,
            r.estado,
            r.calorias_porcion,
            r.proteinas_porcion,
            r.carbohidratos_porcion,
            r.grasas_porcion,
            COALESCE(AVG(c.calificacion), 0) AS calificacion_promedio,
            COUNT(DISTINCT c.id_calificacion) AS total_calificaciones,
            $colReportes
        FROM receta r
        LEFT JOIN usuario u ON u.id_usuario = r.id_usuario
        LEFT JOIN calificacion c ON c.id_receta = r.id_receta
        $joinReporte
        WHERE 1=1
    ";
    
    $params = [];
    
    if ($autor > 0) {
        $sql .= " AND r.id_usuario = :autor";
        $params[':autor'] = $autor;
    } elseif (!$isAdmin) {
        $publica = "((r.estado = 'publicada' OR r.estado IS NULL) AND (r.visibilidad = 'publico' OR r.visibilidad IS NULL))";
        if ($yo > 0) {
            $sql .= " AND ($publica OR r.id_usuario = :yo)";
            $params[':yo'] = $yo;
        } else {
            $sql .= " AND $publica";
        }
    }
    
    if ($excluirAutor > 0) {
        $sql .= " AND r.id_usuario <> :excluir_autor";
        $params[':excluir_autor'] = $excluirAutor;
    }
    
    if ($guardadas > 0) {
        $sql .= " AND EXISTS (SELECT 1 FROM receta_guardada g WHERE g.id_receta = r.id_receta AND g.id_usuario = :guardadas)";
        $params[':guardadas'] = $guardadas;
    }
    
    if ($idReceta > 0) {
        $sql .= " AND r.id_receta = :id";
        $params[':id'] = $idReceta;
    }
    
    if ($buscar !== '') {
        // Texto libre: nombre de la receta, un ingrediente o una etiqueta
        $sql .= " AND (r.nombre LIKE :buscar
                   OR EXISTS (SELECT 1 FROM receta_ingrediente bi JOIN ingrediente bn ON bn.id_ingrediente = bi.id_ingrediente
                              WHERE bi.id_receta = r.id_receta AND bn.nombre LIKE :buscar2)
                   OR EXISTS (SELECT 1 FROM receta_etiqueta be JOIN etiqueta bt ON bt.id_etiqueta = be.id_etiqueta
                              WHERE be.id_receta = r.id_receta AND bt.nombre LIKE :buscar3))";
        $params[':buscar'] = '%' . $buscar . '%';
        $params[':buscar2'] = '%' . $buscar . '%';
        $params[':buscar3'] = '%' . $buscar . '%';
    }
    
    $sql .= " GROUP BY r.id_receta";
    
    if ($minReportes > 0) {
        $sql .= " HAVING total_reportes >= $minReportes";
    }
    
    $sql .= " ORDER BY r.id_receta DESC LIMIT $limite";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $recetas = $stmt->fetchAll();
    
    if (count($recetas) === 0) {
        return [];
    }
    
    $ids = array_map(fn($r) => (int)$r['id_receta'], $recetas);
    $marcas = implode(',', array_fill(0, count($ids), '?'));
    
    // Ingredientes
    $ingredientes = [];
    try {
        $stmt = $pdo->prepare("
            SELECT ri.id_receta, i.id_ingrediente, i.nombre,
                   ri.cantidad, ri.unidad, ri.tipo
            FROM receta_ingrediente ri
            JOIN ingrediente i ON i.id_ingrediente = ri.id_ingrediente
            WHERE ri.id_receta IN ($marcas)
            ORDER BY CASE WHEN ri.tipo = 'principal' THEN 0 ELSE 1 END, i.nombre
        ");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll() as $f) {
            $ingredientes[(int)$f['id_receta']][] = [
                "id_ingrediente" => (int)$f['id_ingrediente'],
                "nombre" => $f['nombre'],
                "cantidad" => (float)$f['cantidad'],
                "unidad" => $f['unidad'],
                "tipo" => $f['tipo']
            ];
        }
    } catch (Exception $e) {}
    
    // Condimentos
    $condimentos = [];
    try {
        $stmt = $pdo->prepare("
            SELECT re.id_receta, e.id_especia, e.nombre,
                   re.cantidad, re.unidad
            FROM receta_especia re
            JOIN especia e ON e.id_especia = re.id_especia
            WHERE re.id_receta IN ($marcas)
            ORDER BY e.nombre
        ");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll() as $f) {
            $condimentos[(int)$f['id_receta']][] = [
                "id_especia" => (int)$f['id_especia'],
                "nombre" => $f['nombre'],
                "cantidad" => $f['cantidad'] === null ? 0.0 : (float)$f['cantidad'],
                "unidad" => $f['unidad'] ?? ""
            ];
        }
    } catch (Exception $e) {}
    
    // Pasos
    $pasos = [];
    try {
        $stmt = $pdo->prepare("
            SELECT id_receta, numero_paso, descripcion
            FROM paso
            WHERE id_receta IN ($marcas)
            ORDER BY id_receta, numero_paso
        ");
        $stmt->execute($ids);
        foreach ($stmt->fetchAll() as $f) {
            $pasos[(int)$f['id_receta']][] = [
                "numero_paso" => (int)$f['numero_paso'],
                "descripcion" => $f['descripcion']
            ];
        }
    } catch (Exception $e) {}
    
    // Utensilios
    $utensilios = [];
    $stmt = $pdo->prepare("
        SELECT ru.id_receta, u.id_utensilio, u.nombre
        FROM receta_utensilio ru
        JOIN utensilio u ON u.id_utensilio = ru.id_utensilio
        WHERE ru.id_receta IN ($marcas)
        ORDER BY u.nombre
    ");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $f) {
        $utensilios[(int)$f['id_receta']][] = [
            "id_utensilio" => (int)$f['id_utensilio'],
            "nombre" => $f['nombre']
        ];
    }
    
    // Etiquetas
    $etiquetas = [];
    $stmt = $pdo->prepare("
        SELECT re.id_receta, e.nombre
        FROM receta_etiqueta re
        JOIN etiqueta e ON e.id_etiqueta = re.id_etiqueta
        WHERE re.id_receta IN ($marcas)
        ORDER BY e.id_etiqueta
    ");
    $stmt->execute($ids);
    foreach ($stmt->fetchAll() as $f) {
        $etiquetas[(int)$f['id_receta']][] = [
            "nombre" => $f['nombre']
        ];
    }
    
    $numeroONull = static fn($v) => $v === null ? null : (float)$v;
    
    // Respuesta
    $respuesta = [];
    
    foreach ($recetas as $r) {
        $id = (int)$r['id_receta'];
    
        $respuesta[] = [
            "id_receta" => $id,
            "nombre" => $r['nombre'],
            "porciones" => (int)$r['porciones'],
            "tiempo_estimado" => (int)$r['tiempo_estimado'],
            "nivel_dificultad" => $r['nivel_dificultad'] ?? "Intermedio",
            "imagen" => $r['imagen'] ?? "",
            "descripcion" => $r['descripcion'] ?? "",
            "id_usuario" => (int)$r['id_usuario'],
            "autor" => $r['autor'] ?? "",
            "estado" => $r['estado'] ?? "publicada",
            "calorias_porcion" => $numeroONull($r['calorias_porcion']),
            "proteinas_porcion" => $numeroONull($r['proteinas_porcion']),
            "carbohidratos_porcion" => $numeroONull($r['carbohidratos_porcion']),
            "grasas_porcion" => $numeroONull($r['grasas_porcion']),
            "utensilios" => $utensilios[$id] ?? [],
            "etiquetas" => $etiquetas[$id] ?? [],
            "calificacion_promedio" => round((float)$r['calificacion_promedio'], 1),
            "total_calificaciones" => (int)$r['total_calificaciones'],
            "total_reportes" => isset($r['total_reportes']) ? (int)$r['total_reportes'] : 0,
            "ingredientes" => $ingredientes[$id] ?? [],
            "condimentos" => $condimentos[$id] ?? [],
            "pasos" => $pasos[$id] ?? []
        ];
    }

    return $respuesta;
}
