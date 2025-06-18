<?php
session_start();
if (!isset($_SESSION['cargo']) || $_SESSION['cargo'] !== 'repartidor') {
    exit('Acceso denegado');
}
require_once '../conexion.php';

// Procesar formulario de entrega
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_pedido'])) {
    $id_pedido = $_POST['id_pedido'];
    $foto_nombre = null;

    // Procesar foto si se adjunta
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $foto_nombre = 'entrega_' . $id_pedido . '_' . time() . '.' . $ext;
        move_uploaded_file($_FILES['foto']['tmp_name'], '../uploads/' . $foto_nombre);
    }

    // Actualizar status y guardar foto
    $stmt = $conexion->prepare("UPDATE pedidos SET status='entregado', foto_entrega=? WHERE id=? AND status='en_curso'");
    $stmt->execute([$foto_nombre, $id_pedido]);
    $msg = "Pedido marcado como entregado.";
}

// Obtener el usuario repartidor correctamente
$usuario_repartidor = is_array($_SESSION['usuario']) ? $_SESSION['usuario']['usuario'] : $_SESSION['usuario'];

// Obtener pedidos en curso asignados al repartidor
$stmt = $conexion->prepare("SELECT * FROM pedidos WHERE repartidor=? AND status='en_curso'");
$stmt->execute([$usuario_repartidor]);
$pedidos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel Repartidor</title>
    <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f8; margin:0; }
        .container { max-width: 700px; margin: 40px auto; background: #fff; border-radius: 10px; box-shadow: 0 2px 12px rgba(44,62,80,0.07); padding: 32px; }
        h2 { color: #2980b9; margin-bottom: 22px; }
        .pedido { border: 1.5px solid #b2bec3; border-radius: 8px; padding: 18px 18px 12px 18px; margin-bottom: 24px; background: #f8fafc; }
        .pedido-info { margin-bottom: 12px; }
        .pedido label { font-weight: 500; color: #34495e; }
        .pedido input[type="file"] { margin-top: 6px; }
        .pedido button { background: #27ae60; color: #fff; border: none; border-radius: 6px; padding: 8px 22px; font-size: 1em; cursor: pointer; font-weight: 600; transition: background 0.2s; margin-top: 10px; }
        .pedido button:hover { background: #219150; }
        .msg { color: #27ae60; background: #eafaf1; border: 1px solid #b2f2d7; padding: 8px 14px; border-radius: 6px; margin-bottom: 18px; }
    </style>
</head>
<body>
<div class="container">
    <h2><i class="fa-solid fa-truck"></i> Pedidos en curso</h2>
    <?php if (!empty($msg)): ?>
        <div class="msg"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>
    <?php if (empty($pedidos)): ?>
        <div style="color:#888;">No tienes pedidos en curso.</div>
    <?php else: ?>
        <?php foreach ($pedidos as $pedido): ?>
            <div class="pedido">
                <div class="pedido-info">
                    <b>ID Pedido:</b> <?= htmlspecialchars($pedido['id']) ?><br>
                    <b>Cliente:</b> <?= htmlspecialchars($pedido['cliente']) ?><br>
                    <b>Dirección:</b> <?= htmlspecialchars($pedido['direccion']) ?><br>
                    <b>Status:</b> <?= htmlspecialchars($pedido['status']) ?>
                </div>
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="id_pedido" value="<?= htmlspecialchars($pedido['id']) ?>">
                    <label>Adjuntar foto de entrega (opcional):<br>
                        <input type="file" name="foto" accept="image/*">
                    </label><br>
                    <button type="submit"><i class="fa-solid fa-check"></i> Marcar como entregado</button>
                </form>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<!-- FontAwesome CDN para los íconos -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</body>
</html>