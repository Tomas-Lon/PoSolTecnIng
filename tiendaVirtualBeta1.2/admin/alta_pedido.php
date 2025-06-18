<?php
session_start();
if (!isset($_SESSION['cargo']) || $_SESSION['cargo'] !== 'admin') exit('Acceso denegado');
require_once '../conexion.php';

$repartidores = $conexion->query("SELECT usuario, nombre FROM personas WHERE cargo='repartidor'")->fetchAll(PDO::FETCH_ASSOC);

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cliente = trim($_POST['cliente'] ?? '');
    $direccion = trim($_POST['direccion'] ?? '');
    $repartidor = trim($_POST['repartidor'] ?? '');

    if ($cliente && $direccion && $repartidor) {
        // Al asignar un repartidor, el status pasa a 'en_curso'
        $stmt = $conexion->prepare("INSERT INTO pedidos (cliente, direccion, repartidor, status) VALUES (?, ?, ?, 'en_curso')");
        $stmt->execute([$cliente, $direccion, $repartidor]);
        $msg = '<div style="color:#27ae60;">Pedido registrado y asignado correctamente.</div>';
    } else {
        $msg = '<div style="color:#e74c3c;">Todos los campos son obligatorios.</div>';
    }
}
?>
<h2>Alta de pedido</h2>
<?= $msg ?>
<form method="post" style="max-width:400px;">
    <label>Cliente:<br>
        <input type="text" name="cliente" required>
    </label><br>
    <label>Dirección:<br>
        <input type="text" name="direccion" required>
    </label><br>
    <label>Repartidor:<br>
        <select name="repartidor" required>
            <option value="">Seleccione...</option>
            <?php foreach($repartidores as $r): ?>
                <option value="<?= htmlspecialchars($r['usuario']) ?>"><?= htmlspecialchars($r['nombre']) ?> (<?= htmlspecialchars($r['usuario']) ?>)</option>
            <?php endforeach; ?>
        </select>
    </label><br><br>
    <button type="submit" style="background:#2980b9; color:#fff; border:none; border-radius:5px; padding:8px 18px;">Registrar pedido</button>
</form>