<?php
// filepath: c:\xampp\htdocs\tiendaVirtual\usuario\facturacion_usuario.php
session_start();
header('Content-Type: application/json');
require_once '../conexion.php';

if (!isset($_SESSION['usuario'])) {
    echo json_encode([]);
    exit;
}

$documento = $_SESSION['usuario']['documento'];
$stmt = $conexion->prepare("SELECT nombre, documento, correo, telefono FROM personas WHERE documento = ?");
$stmt->execute([$documento]);
echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));