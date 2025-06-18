<?php
session_start();
if (!isset($_SESSION['cargo']) || $_SESSION['cargo'] !== 'admin') {
    exit('Acceso denegado');
}
require_once '../conexion.php';

// Procesar búsqueda
$busqueda = trim($_GET['busqueda'] ?? '');
$where = '';
$params = [];
if ($busqueda !== '') {
    $where = "WHERE descripcion LIKE ? OR codigo LIKE ?";
    $params[] = "%$busqueda%";
    $params[] = "%$busqueda%";
}

$sql = "SELECT * FROM productos $where ORDER BY codigo ASC";
$stmt = $conexion->prepare($sql);
$stmt->execute($params);
$productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Mensaje de acción
if (isset($_GET['msg'])) {
    echo "<div style='color:#27ae60; background:#eafaf1; border:1px solid #b2f2d7; padding:7px 12px; border-radius:6px; margin-bottom:12px; font-size:0.92em;'>" . htmlspecialchars($_GET['msg']) . "</div>";
}
?>

<style>
    .prod-search-form {
        margin-bottom: 16px;
        display: flex;
        gap: 7px;
        align-items: center;
        font-size: 0.92em;
    }
    .prod-search-form input[type="text"] {
        padding: 4px 8px;
        border-radius: 4px;
        border: 1px solid #b2bec3;
        font-size: 0.92em;
        width: 160px;
        background: #f8fafc;
    }
    .prod-search-form button {
        padding: 5px 12px;
        background: #2980b9;
        color: #fff;
        border: none;
        border-radius: 4px;
        font-size: 0.92em;
        cursor: pointer;
        transition: background 0.2s;
    }
    .prod-search-form button:hover {
        background: #1d6fa5;
    }
    .prod-search-form a {
        color: #e74c3c;
        text-decoration: none;
        font-size: 0.92em;
        margin-left: 4px;
    }
    .prod-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 8px;
        background: #fff;
        box-shadow: 0 1px 4px rgba(44,62,80,0.05);
        border-radius: 6px;
        overflow: hidden;
        font-size: 0.92em;
    }
    .prod-table th, .prod-table td {
        padding: 7px 6px;
        text-align: left;
    }
    .prod-table th {
        background: #eaf6fb;
        color: #2980b9;
        font-weight: 600;
        border-bottom: 1px solid #dfe6e9;
        font-size: 0.95em;
    }
    .prod-table tr:nth-child(even) {
        background: #f8fafc;
    }
    .prod-table tr:hover {
        background: #eafaf1;
    }
    .prod-table td {
        border-bottom: 1px solid #f1f2f6;
    }
    .prod-actions a {
        margin-right: 7px;
        text-decoration: none;
        font-weight: 500;
        transition: color 0.2s;
        font-size: 0.92em;
    }
    .prod-actions a.edit {
        color: #2980b9;
    }
    .prod-actions a.edit:hover {
        color: #145a8a;
    }
    .prod-actions a.delete {
        color: #e74c3c;
    }
    .prod-actions a.delete:hover {
        color: #c0392b;
    }
    .add-product-btn {
        display: inline-block;
        margin-bottom: 12px;
        background: #27ae60;
        color: #fff;
        padding: 6px 14px;
        border-radius: 5px;
        text-decoration: none;
        font-size: 0.93em;
        font-weight: 500;
        transition: background 0.2s;
    }
    .add-product-btn:hover {
        background: #219150;
    }
    h2 {
        color: #2980b9;
        margin-bottom: 12px;
        font-size: 1.1em;
    }
</style>

<h2><i class="fa-solid fa-boxes-stacked"></i> Gestión de productos</h2>

<form method="get" class="prod-search-form">
    <input type="text" name="busqueda" placeholder="Buscar por código o nombre" value="<?= htmlspecialchars($busqueda) ?>">
    <button type="submit"><i class="fa-solid fa-magnifying-glass"></i> Buscar</button>
    <?php if ($busqueda !== ''): ?>
        <a href="gestion_productos.php" title="Limpiar búsqueda"><i class="fa-solid fa-xmark"></i> Limpiar</a>
    <?php endif; ?>
</form>

<a href="nuevo_producto.php" class="add-product-btn"><i class="fa-solid fa-plus"></i> Agregar nuevo producto</a>

<table class="prod-table">
    <tr>
        <th>Código</th>
        <th>Descripción</th>
        <th>Valor</th>
        <th>Acciones</th>
    </tr>
    <?php if (empty($productos)): ?>
        <tr><td colspan="4" style="text-align:center; color:#888;">No hay productos registrados.</td></tr>
    <?php else: ?>
        <?php foreach ($productos as $prod): ?>
        <tr>
            <td><?= htmlspecialchars($prod['codigo']) ?></td>
            <td><?= htmlspecialchars($prod['descripcion']) ?></td>
            <td>$<?= number_format($prod['valor'], 0, ',', '.') ?></td>
            <td class="prod-actions">
                <a href="editar_producto.php?codigo=<?= urlencode($prod['codigo']) ?>" class="edit"><i class="fa-solid fa-pen-to-square"></i> Editar</a>
                <a href="eliminar_producto.php?codigo=<?= urlencode($prod['codigo']) ?>" class="delete" onclick="return confirm('¿Seguro que deseas eliminar este producto?')"><i class="fa-solid fa-trash"></i> Eliminar</a>
            </td>
        </tr>
        <?php endforeach; ?>
    <?php endif; ?>
</table>