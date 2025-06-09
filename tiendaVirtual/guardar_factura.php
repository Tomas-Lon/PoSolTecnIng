<?php
session_start();
$data = json_decode(file_get_contents('php://input'), true);
if (isset($data['factura'])) {
    $_SESSION['factura'] = $data['factura'];
    echo json_encode(['ok' => true]);
} else {
    echo json_encode(['ok' => false]);
}
?>