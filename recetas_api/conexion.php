<?php

// Hora de México (XAMPP trae Europe/Berlin y "hoy" cambiaba a las 5 de la tarde).
// La base de datos ya usa la hora del sistema (America/Mexico_City).
date_default_timezone_set('America/Mexico_City');

function obtenerConexion(): PDO
{
    $host = "localhost";
    $dbname = "db_recetas";
    $user = "root";
    $password = "";

    return new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $user,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
}
