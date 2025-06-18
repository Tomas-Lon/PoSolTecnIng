<?php
header('Content-Type: application/json');
require '../conexion.php'; // <-- Cambiado aquí

if (!isset($_GET['ref'])) {
    echo json_encode(["error" => "Referencia no proporcionada"]);
    exit;
}

$referencia = $_GET['ref'];

try {
    $stmt = $conexion->prepare("SELECT descripcion AS nombre, valor AS precio FROM productos WHERE codigo = ?");
    $stmt->execute([$referencia]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($fila) {
        echo json_encode($fila);
    } else {
        echo json_encode(["error" => "Producto no encontrado"]);
    }
} catch (PDOException $e) {
    echo json_encode(["error" => "Error en la consulta: " . $e->getMessage()]);
}
?>
