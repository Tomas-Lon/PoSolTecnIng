<?php
// filepath: c:\xampp\htdocs\tiendaVirtual\usuario\direcciones_usuario.php
session_start();
header('Content-Type: application/json');
require_once '../conexion.php';

if (!isset($_SESSION['usuario'])) {
    echo json_encode([]);
    exit;
}

$documento = $_SESSION['usuario']['documento'];
$stmt = $conexion->prepare("SELECT id, direccion FROM direcciones WHERE documento = ?");
$stmt->execute([$documento]);
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));