<?php
// filepath: c:\xampp\htdocs\tiendaVirtual\usuario\direcciones_usuario.php
session_start();
header('Content-Type: application/json');
require_once '../conexion.php';

// Busca el documento en la estructura correcta
if (isset($_SESSION['datos_persona']['documento'])) {
    $documento = $_SESSION['datos_persona']['documento'];
} else {
    echo json_encode([]);
    exit;
}

$stmt = $conexion->prepare("SELECT id, direccion FROM direcciones WHERE documento = ?");
$stmt->execute([$documento]);
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
