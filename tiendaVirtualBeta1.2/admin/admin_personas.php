<?php
session_start();
if (!isset($_SESSION['cargo']) || $_SESSION['cargo'] !== 'admin') {
    exit('Acceso denegado');
}
require_once '../conexion.php';

// Procesar búsqueda y filtro por cargo
$busqueda = trim($_GET['busqueda'] ?? '');
$cargo = $_GET['cargo'] ?? '';
$where = [];
$params = [];

if ($busqueda !== '') {
    $where[] = "documento LIKE ?";
    $params[] = "%$busqueda%";
}
if ($cargo !== '' && $cargo !== 'todos') {
    $where[] = "cargo = ?";
    $params[] = $cargo;
}
$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT * FROM personas $where_sql ORDER BY nombre ASC";
$stmt = $conexion->prepare($sql);
$stmt->execute($params);
$personas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener lista de cargos únicos para el filtro
$cargos = $conexion->query("SELECT DISTINCT cargo FROM personas ORDER BY cargo")->fetchAll(PDO::FETCH_COLUMN);

// Mensaje de acción
if (isset($_GET['msg'])) {
    echo "<div style='color:#27ae60; background:#eafaf1; border:1px solid #b2f2d7; padding:7px 12px; border-radius:6px; margin-bottom:12px; font-size:0.92em;'>" . htmlspecialchars($_GET['msg']) . "</div>";
}
?>

<style>
    body {
        background: #f4f8fb;
        font-family: 'Segoe UI', Arial, sans-serif;
    }
    .panel-container {
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 2px 12px rgba(44,62,80,0.07);
        padding: 28px 32px 24px 32px;
        margin: 24px auto 0 auto;
        max-width: 1100px;
    }
    h2 {
        color: #2980b9;
        margin-bottom: 18px;
        font-size: 1.45em;
        letter-spacing: 1px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .personas-search-form {
        margin-bottom: 22px;
        display: flex;
        gap: 12px;
        align-items: center;
        font-size: 1em;
        flex-wrap: wrap;
    }
    .personas-search-form input[type="text"], .personas-search-form select {
        padding: 7px 12px;
        border-radius: 6px;
        border: 1px solid #b2bec3;
        font-size: 1em;
        background: #f8fafc;
        transition: border 0.2s;
    }
    .personas-search-form input[type="text"]:focus, .personas-search-form select:focus {
        border: 1.5px solid #2980b9;
        outline: none;
    }
    .personas-search-form button {
        padding: 7px 18px;
        background: linear-gradient(90deg, #2980b9 60%, #6dd5fa 100%);
        color: #fff;
        border: none;
        border-radius: 6px;
        font-size: 1em;
        cursor: pointer;
        font-weight: 500;
        transition: background 0.2s;
        box-shadow: 0 1px 3px rgba(44,62,80,0.06);
    }
    .personas-search-form button:hover {
        background: linear-gradient(90deg, #2471a3 60%, #48c6ef 100%);
    }
    .personas-search-form a {
        color: #e74c3c;
        text-decoration: none;
        font-size: 1em;
        margin-left: 4px;
        font-weight: 500;
        transition: color 0.2s;
    }
    .personas-search-form a:hover {
        color: #c0392b;
    }
    .personas-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        margin-top: 8px;
        background: #fff;
        box-shadow: 0 1px 4px rgba(44,62,80,0.05);
        border-radius: 10px;
        overflow: hidden;
        font-size: 1em;
    }
    .personas-table th, .personas-table td {
        padding: 12px 10px;
        text-align: left;
    }
    .personas-table th {
        background: linear-gradient(90deg, #eaf6fb 60%, #f8fafc 100%);
        color: #2980b9;
        font-weight: 700;
        border-bottom: 2px solid #dfe6e9;
        font-size: 1.05em;
        letter-spacing: 0.5px;
    }
    .personas-table tr {
        transition: background 0.18s;
    }
    .personas-table tr:nth-child(even) {
        background: #f8fafc;
    }
    .personas-table tr:hover {
        background: #eafaf1;
        cursor: pointer;
    }
    .personas-table td {
        border-bottom: 1px solid #f1f2f6;
    }
    .edit-form-container {
        background: #f8fafc;
        border: 1px solid #b2bec3;
        border-radius: 10px;
        padding: 22px 22px 14px 22px;
        margin: 22px 0 0 0;
        max-width: 480px;
        box-shadow: 0 1px 6px rgba(44,62,80,0.07);
    }
    .edit-form-container h3 {
        color: #2980b9;
        margin-bottom: 14px;
        font-size: 1.12em;
    }
    .edit-form-container label {
        display: block;
        margin-bottom: 8px;
        font-weight: 500;
        font-size: 1em;
    }
    .edit-form-container input, .edit-form-container select {
        width: 100%;
        padding: 7px 10px;
        margin-bottom: 14px;
        border-radius: 5px;
        border: 1px solid #b2bec3;
        font-size: 1em;
        background: #fff;
        transition: border 0.2s;
    }
    .edit-form-container input:focus, .edit-form-container select:focus {
        border: 1.5px solid #2980b9;
        outline: none;
    }
    .edit-form-container button {
        background: #27ae60;
        color: #fff;
        border: none;
        border-radius: 6px;
        padding: 8px 22px;
        font-size: 1em;
        cursor: pointer;
        font-weight: 500;
        transition: background 0.2s;
        margin-top: 8px;
    }
    .edit-form-container button:hover {
        background: #219150;
    }
    /* Responsive */
    @media (max-width: 900px) {
        .panel-container { padding: 16px 6px 12px 6px; }
        .edit-form-container { padding: 14px 6px 8px 6px; }
        .personas-table th, .personas-table td { padding: 8px 4px; }
    }
</style>

<div class="panel-container">
    <h2><i class="fa-solid fa-users"></i> Gestión de personas</h2>

    <form method="get" class="personas-search-form">
        <input type="text" name="busqueda" placeholder="Buscar por documento" value="<?= htmlspecialchars($busqueda) ?>">
        <select name="cargo">
            <option value="todos">Todos los cargos</option>
            <?php foreach ($cargos as $c): ?>
                <option value="<?= htmlspecialchars($c) ?>" <?= $cargo === $c ? 'selected' : '' ?>><?= ucfirst($c) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit"><i class="fa-solid fa-magnifying-glass"></i> Buscar</button>
        <?php if ($busqueda !== '' || ($cargo !== '' && $cargo !== 'todos')): ?>
            <a href="admin_personas.php" title="Limpiar búsqueda"><i class="fa-solid fa-xmark"></i> Limpiar</a>
        <?php endif; ?>
    </form>

    <table class="personas-table">
        <thead>
            <tr>
                <th>Documento</th>
                <th>Nombre</th>
                <th>Correo</th>
                <th>Cargo</th>
                <th>Teléfono</th>
                <th>Usuario</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($personas)): ?>
            <tr><td colspan="6" style="text-align:center; color:#888;">No hay personas registradas.</td></tr>
        <?php else: ?>
            <?php foreach ($personas as $persona): ?>
            <tr class="fila-persona" data-doc="<?= htmlspecialchars($persona['documento']) ?>">
                <td><?= htmlspecialchars($persona['documento']) ?></td>
                <td><?= htmlspecialchars($persona['nombre']) ?></td>
                <td><?= htmlspecialchars($persona['correo']) ?></td>
                <td><?= htmlspecialchars(ucfirst($persona['cargo'])) ?></td>
                <td><?= htmlspecialchars($persona['telefono']) ?></td>
                <td><?= htmlspecialchars($persona['usuario']) ?></td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>

    <div id="detalle-persona-area"></div>
    <div id="edit-form-area"></div>
</div>
