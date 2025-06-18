<?php
$host = "localhost";
$usuario = "root";
$contrasena = "";

// Cambia 'tienda_virtual' por 'databasesoltecnind'
try {
    $conexion = new PDO("mysql:host=$host;dbname=databasesoltecnind;charset=utf8", $usuario, $contrasena);
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error de conexión a productos: " . $e->getMessage());
}

try {
    $conexionUsuarios = new PDO("mysql:host=$host;dbname=databasesoltecnind;charset=utf8", $usuario, $contrasena);
    $conexionUsuarios->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error de conexión a usuarios: " . $e->getMessage());
}
?>