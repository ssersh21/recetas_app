<?php

/**
 * Funciones compartidas de autenticación.
 * Las contraseñas se guardan con PBKDF2-SHA256 (RQNF1.4), nunca en texto plano:
 *   pbkdf2_sha256$<iteraciones>$<sal base64>$<hash base64>
 */

function responderJson(int $codigo, array $datos): void
{
    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

const PBKDF2_ITERACIONES = 600000; // recomendación de OWASP para PBKDF2-SHA256

/** Cifra una contraseña con PBKDF2-SHA256 y una sal aleatoria de 16 bytes. */
function cifrarContrasena(string $contrasena): string
{
    $sal = random_bytes(16);
    $hash = hash_pbkdf2('sha256', $contrasena, $sal, PBKDF2_ITERACIONES, 32, true);
    return 'pbkdf2_sha256$' . PBKDF2_ITERACIONES . '$' . base64_encode($sal) . '$' . base64_encode($hash);
}

/** Requisitos de RQNF1.1. Devuelve el mensaje de error o null si es válida. */
function errorContrasena(string $contrasena): ?string
{
    if (mb_strlen($contrasena) < 8
            || !preg_match('/\p{Lu}/u', $contrasena)
            || !preg_match('/\d/', $contrasena)
            || !preg_match('/[^\p{L}\d\s]/u', $contrasena)) {
        return "La contraseña debe tener al menos 8 caracteres, una mayúscula, un número y un símbolo";
    }
    return null;
}

/**
 * Verifica la contraseña de un usuario. Las cuentas que aún tienen bcrypt o
 * texto plano se pasan a PBKDF2 la primera vez que la contraseña es correcta.
 */
function verificarContrasena(PDO $pdo, array $usuario, string $contrasena): bool
{
    $guardada = (string)$usuario['contrasena'];

    if (str_starts_with($guardada, 'pbkdf2_sha256$')) {
        $partes = explode('$', $guardada);
        if (count($partes) !== 4) return false;
        [, $iteraciones, $sal, $hash] = $partes;
        $calculado = hash_pbkdf2('sha256', $contrasena, base64_decode($sal), (int)$iteraciones, 32, true);
        if (!hash_equals(base64_decode($hash), $calculado)) return false;
        if ((int)$iteraciones < PBKDF2_ITERACIONES) actualizarHash($pdo, (int)$usuario['id_usuario'], $contrasena);
        return true;
    }

    $info = password_get_info($guardada);
    $correcta = ($info['algo'] !== null && $info['algo'] !== 0)
        ? password_verify($contrasena, $guardada)  // bcrypt (versión anterior)
        : hash_equals($guardada, $contrasena);     // texto plano (cuentas muy viejas)
    if ($correcta) {
        actualizarHash($pdo, (int)$usuario['id_usuario'], $contrasena);
    }
    return $correcta;
}

function actualizarHash(PDO $pdo, int $idUsuario, string $contrasena): void
{
    $stmt = $pdo->prepare("UPDATE usuario SET contrasena = :hash WHERE id_usuario = :id");
    $stmt->execute([':hash' => cifrarContrasena($contrasena), ':id' => $idUsuario]);
}

/** Formato de usuario que espera la app (AuthResponse.Usuario). */
function usuarioParaApp(array $fila): array
{
    return [
        "id_usuario" => (int)$fila["id_usuario"],
        "nombre" => $fila["nombre"],
        "nombre_usuario" => $fila["nombre"],
        "correo" => $fila["correo"],
        // La app reconoce al administrador con el valor "admin"
        "rol" => ($fila["rol"] ?? "usuario") === "administrador" ? "admin" : "usuario"
    ];
}
