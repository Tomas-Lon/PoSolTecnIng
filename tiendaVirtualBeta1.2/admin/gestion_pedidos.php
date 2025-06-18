<?php
session_start();
if (!isset($_SESSION['cargo']) || $_SESSION['cargo'] !== 'admin') exit('Acceso denegado');
require_once '../conexion.php';

$pedidos = $conexion->query("SELECT * FROM pedidos ORDER BY fecha DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<h2>Gestión de pedidos</h2>
<table border="1" cellpadding="7" style="border-collapse:collapse; background:#fff;">
    <tr style="background:#eaf6fb;">
        <th>ID</th>
        <th>Cliente</th>
        <th>Dirección</th>
        <th>Repartidor</th>
        <th>Status</th>
        <th>Fecha</th>
        <th>Foto entrega</th>
    </tr>
    <?php foreach($pedidos as $p): ?>
    <tr>
        <td><?= $p['id'] ?></td>
        <td><?= htmlspecialchars($p['cliente']) ?></td>
        <td><?= htmlspecialchars($p['direccion']) ?></td>
        <td><?= htmlspecialchars($p['repartidor']) ?></td>
        <td><?= htmlspecialchars($p['status']) ?></td>
        <td><?= htmlspecialchars($p['fecha']) ?></td>
        <td>
            <?php if($p['foto_entrega']): ?>
                <a href="../uploads/<?= htmlspecialchars($p['foto_entrega']) ?>" target="_blank">Ver foto</a>
            <?php else: ?>
                <span style="color:#888;">Sin foto</span>
            <?php endif; ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>