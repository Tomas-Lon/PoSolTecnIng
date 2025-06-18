<?php
session_start();
if (!isset($_SESSION['cargo']) || $_SESSION['cargo'] !== 'admin') {
    header("Location: ../acceso_denegado.php");
    exit();
}
require_once '../conexion.php';

// Obtener facturas/pedidos
$stmt = $conexion->query("SELECT * FROM facturas ORDER BY fecha DESC");
$facturas = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<style>
.facturas-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 18px;
    background: #fff;
    box-shadow: 0 2px 8px rgba(44,62,80,0.07);
    border-radius: 8px;
    overflow: hidden;
    font-size: 0.95em;
}
.facturas-table th, .facturas-table td {
    padding: 10px 8px;
    text-align: left;
}
.facturas-table th {
    background: #eaf6fb;
    color: #2980b9;
    font-weight: 600;
    border-bottom: 2px solid #dfe6e9;
    font-size: 1em;
}
.facturas-table tr:nth-child(even) {
    background: #f8fafc;
}
.facturas-table tr:hover {
    background: #eafaf1;
}
.facturas-table td {
    border-bottom: 1px solid #f1f2f6;
}
.status-label {
    font-weight: bold;
    padding: 3px 10px;
    border-radius: 6px;
    font-size: 0.97em;
    display: inline-block;
}
.status-generado { background: #f9e79f; color: #b7950b; }
.status-en-curso { background: #d6eaf8; color: #2471a3; }
.status-entregado { background: #d5f5e3; color: #229954; }
.form-status select, .form-status button {
    font-size: 0.95em;
    padding: 4px 8px;
    border-radius: 4px;
    border: 1px solid #b2bec3;
    margin-right: 4px;
}
.form-status button {
    background: #27ae60;
    color: #fff;
    border: none;
    cursor: pointer;
    transition: background 0.2s;
}
.form-status button:hover {
    background: #219150;
}
.acciones-link {
    color: #2980b9;
    text-decoration: none;
    font-weight: 500;
    transition: color 0.2s;
    font-size: 0.97em;
}
.acciones-link:hover {
    color: #145a8a;
}
h2 {
    color: #2980b9;
    margin-bottom: 18px;
    font-size: 1.15em;
}
</style>

<h2><i class="fa-solid fa-file-invoice"></i> Gestión de facturas/pedidos</h2>
<table class="facturas-table">
    <tr>
        <th>N° Factura</th>
        <th>Usuario</th>
        <th>Fecha</th>
        <th>Status</th>
        <th>Cambiar status</th>
        <th>Acciones</th>
    </tr>
    <?php foreach ($facturas as $fac): ?>
    <tr>
        <td><?= $fac['numero_factura'] ?? $fac['id'] ?></td>
        <td><?= htmlspecialchars($fac['id_usuario']) ?></td>
        <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($fac['fecha']))) ?></td>
        <td>
            <?php
                $status = $fac['status'];
                $statusClass = [
                    'generado' => 'status-generado',
                    'en curso' => 'status-en-curso',
                    'entregado' => 'status-entregado'
                ][$status] ?? '';
            ?>
            <span class="status-label <?= $statusClass ?>">
                <?= ucfirst($status) ?>
            </span>
        </td>
        <td>
            <form class="form-status" data-id="<?= $fac['id'] ?>" style="display:inline;">
                <select name="status">
                    <option value="generado" <?= $fac['status']=='generado'?'selected':'' ?>>Generado</option>
                    <option value="en curso" <?= $fac['status']=='en curso'?'selected':'' ?>>En curso</option>
                    <option value="entregado" <?= $fac['status']=='entregado'?'selected':'' ?>>Entregado</option>
                </select>
                <button type="submit">Actualizar</button>
            </form>
        </td>
        <td>
            <a href="../factura/generar_factura.php?id=<?= $fac['id'] ?>" target="_blank" class="acciones-link">
                <i class="fa-solid fa-file-pdf"></i> Ver PDF
            </a>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
<script>
function asignarEventosStatus() {
    document.querySelectorAll('.form-status').forEach(form => {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const id = this.getAttribute('data-id');
            const status = this.querySelector('select[name="status"]').value;
            const btn = this.querySelector('button[type="submit"]');
            btn.disabled = true;
            fetch('cambiar_status_factura.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `id=${encodeURIComponent(id)}&status=${encodeURIComponent(status)}`
            })
            .then(r => r.json())
            .then(res => {
                btn.disabled = false;
                if (res.ok) {
                    // Recargar solo la tabla de facturas/pedidos
                    fetch('gestion_facturas.php')
                        .then(r => r.text())
                        .then(html => {
                            const temp = document.createElement('div');
                            temp.innerHTML = html;
                            const nuevaTabla = temp.querySelector('table');
                            if (nuevaTabla) {
                                document.querySelector('table').replaceWith(nuevaTabla);
                                asignarEventosStatus(); // <--- Vuelve a asignar los eventos
                            } else {
                                location.reload();
                            }
                        });
                } else {
                    alert('No se pudo actualizar el status');
                }
            })
            .catch(() => {
                btn.disabled = false;
                alert('Error de red');
            });
        });
    });
}

// Inicializar al cargar el panel
document.addEventListener('DOMContentLoaded', asignarEventosStatus);
</script>