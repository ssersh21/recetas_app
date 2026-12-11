<?php
/**
 * Migración única: cifra con PBKDF2 (cifrarContrasena) las contraseñas que sigan en texto plano.
 * Ejecutar desde consola:  C:\xampp\php\php.exe sql\03_cifrar_contrasenas.php
 * Es seguro ejecutarlo varias veces (las ya cifradas se omiten).
 * Aunque no se ejecute, login.php cifra cada contraseña vieja la primera vez que ese usuario entra.
 */
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . "/../auth_helper.php";

$pdo = obtenerConexion();
$usuarios = $pdo->query("SELECT id_usuario, contrasena FROM usuario")->fetchAll();
$update = $pdo->prepare("UPDATE usuario SET contrasena = :hash WHERE id_usuario = :id");

$cifradas = 0;
foreach ($usuarios as $u) {
    $info = password_get_info($u['contrasena']);
    if (str_starts_with($u["contrasena"], "pbkdf2_sha256$") || ($info["algo"] !== null && $info["algo"] !== 0)) {
        continue; // ya está cifrada (PBKDF2, o bcrypt: se convierte al iniciar sesión)
    }
    $update->execute([':hash' => cifrarContrasena($u["contrasena"]), ':id' => $u['id_usuario']]);
    $cifradas++;
}

echo "Contraseñas cifradas: $cifradas de " . count($usuarios) . PHP_EOL;
