<?php
$host = "localhost";
$usuario = "root";
$contrasena = "";

try {
    $conexion = new PDO("mysql:host=$host;dbname=databasesoltecnind;charset=utf8", $usuario, $contrasena);
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error de conexión a productos: " . $e->getMessage());
}

try {
    $conexionPersonas = new PDO("mysql:host=$host;dbname=databasesoltecnind;charset=utf8", $usuario, $contrasena);
    $conexionPersonas->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error de conexión a personas: " . $e->getMessage());
}

try {
    $conexionFacturas = new PDO("mysql:host=$host;dbname=databasesoltecnind;charset=utf8", $usuario, $contrasena);
    $conexionFacturas->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Error de conexión a facturas: " . $e->getMessage());
}
?>