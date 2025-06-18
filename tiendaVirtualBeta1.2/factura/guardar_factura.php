<?php
session_start();
require_once __DIR__ . '/../conexion.php';

$data = json_decode(file_get_contents('php://input'), true);
if (isset($data['factura'])) {
    $_SESSION['factura'] = $data['factura'];

    $factura = $data['factura'];
    $productos = $factura['productos'] ?? [];
    $medio_pago = $factura['medio_pago'] ?? '';
    $comentarios = $factura['comentarios'] ?? '';
    $fecha_entrega_aprox = $factura['fecha_entrega_aprox'] ?? '';
    $usuario = $_SESSION['datos_persona']['documento'] ?? null;

    // Asignar vendedor aleatorio
    if (empty($_SESSION['datos_vendedor'])) {
        $stmt = $conexion->query("SELECT nombre FROM personas WHERE cargo = 'vendedor' ORDER BY RAND() LIMIT 1");
        $vendedor = $stmt->fetch(PDO::FETCH_ASSOC);
        $_SESSION['datos_vendedor'] = $vendedor ?: [];
    }
    $nombre_vendedor = $_SESSION['datos_vendedor']['nombre'] ?? null;

    if ($usuario && $productos) {
        // Obtener el último número de factura y sumarle 1
        $stmt = $conexion->query("SELECT MAX(numero_factura) FROM facturas");
        $ultimo_numero = $stmt->fetchColumn();
        $nuevo_numero = $ultimo_numero ? $ultimo_numero + 1 : 1;

        // Insertar factura con el nuevo número
        $stmt = $conexion->prepare("INSERT INTO facturas (nombre_vendedor, id_usuario, status, numero_factura) VALUES (?, ?, 'generado', ?)");
        $stmt->execute([$nombre_vendedor, $usuario, $nuevo_numero]);
        $factura_id = $conexion->lastInsertId();

        $_SESSION['factura_id'] = $factura_id;
        $_SESSION['numero_factura'] = $nuevo_numero;
    }

    echo json_encode(['ok' => true]);
} else {
    echo json_encode(['ok' => false]);
}
?>