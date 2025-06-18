<?php
session_start();
if (!isset($_SESSION['cargo']) || $_SESSION['cargo'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['ok'=>false, 'msg'=>'No autorizado']);
    exit();
}
require_once '../conexion.php';

$id = $_POST['id'] ?? null;
$status = $_POST['status'] ?? null;

if ($id && in_array($status, ['generado','en curso','entregado'])) {
    $stmt = $conexion->prepare("UPDATE facturas SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);
    echo json_encode(['ok'=>true]);
    exit();
}
echo json_encode(['ok'=>false, 'msg'=>'Datos inválidos']);
exit();