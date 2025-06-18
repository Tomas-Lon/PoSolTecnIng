<?php
session_start();
require_once "../conexion.php";

// Cambia aquí para usar el documento
$usuario = is_array($_SESSION['usuario']) ? ($_SESSION['usuario']['documento'] ?? null) : $_SESSION['usuario'];
if (!$usuario) {
    echo "<div class='mensaje'>Debes iniciar sesión para ver tu historial.</div>";
    exit;
}

// Filtros
$status = $_GET['status'] ?? '';
$fecha = $_GET['fecha'] ?? '';

// Construir consulta dinámica
$where = "id_usuario = ?";
$params = [$usuario];

if ($status && in_array($status, ['generado','en curso','entregado'])) {
    $where .= " AND status = ?";
    $params[] = $status;
}
if ($fecha) {
    $where .= " AND DATE(fecha) = ?";
    $params[] = $fecha;
}

// Selecciona también el campo 'id' para el enlace PDF
$stmt = $conexion->prepare("SELECT id, numero_factura, fecha, status FROM facturas WHERE $where ORDER BY fecha DESC");
$stmt->execute($params);
$facturas = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<h2><i class="fa-solid fa-box-archive"></i> Historial de pedidos</h2>

<form method="get" style="margin-bottom:18px; display:flex; gap:12px; align-items:center;">
    <label>Status:
        <select name="status">
            <option value="">Todos</option>
            <option value="generado" <?= $status=='generado'?'selected':'' ?>>Generado</option>
            <option value="en curso" <?= $status=='en curso'?'selected':'' ?>>En curso</option>
            <option value="entregado" <?= $status=='entregado'?'selected':'' ?>>Entregado</option>
        </select>
    </label>
    <label>Fecha:
        <input type="date" name="fecha" value="<?= htmlspecialchars($fecha) ?>">
    </label>
    <button type="submit" style="background:#2980b9;color:#fff;border:none;padding:6px 16px;border-radius:5px;cursor:pointer;">Filtrar</button>
</form>

<?php if (empty($facturas)): ?>
    <div class="mensaje">No tienes pedidos registrados con estos filtros.</div>
<?php else: ?>
    <table style="width:100%; border-collapse:collapse; margin-top:18px;">
        <thead>
            <tr style="background:#eaf6fb; color:#2980b9;">
                <th style="padding:8px; border-bottom:1px solid #dfe6e9;">Factura N°</th>
                <th style="padding:8px; border-bottom:1px solid #dfe6e9;">Fecha</th>
                <th style="padding:8px; border-bottom:1px solid #dfe6e9;">Status</th>
                <th style="padding:8px; border-bottom:1px solid #dfe6e9;">Acciones</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($facturas as $factura): ?>
            <tr>
                <td style="padding:8px;"><?= htmlspecialchars($factura['numero_factura']) ?></td>
                <td style="padding:8px;"><?= htmlspecialchars(date('d/m/Y H:i', strtotime($factura['fecha']))) ?></td>
                <td style="padding:8px;">
                    <?php
                        $color = [
                            'generado' => '#f1c40f',
                            'en curso' => '#2980b9',
                            'entregado' => '#27ae60'
                        ][$factura['status']] ?? '#888';
                    ?>
                    <span style="color:<?= $color ?>;font-weight:bold;"><?= ucfirst($factura['status']) ?></span>
                </td>
                <td style="padding:8px;">
                    <a href="../factura/generar_factura.php?id=<?= urlencode($factura['id']) ?>" target="_blank" style="color:#2980b9; text-decoration:none;">
                        <i class="fa-solid fa-file-pdf"></i> Ver PDF
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>