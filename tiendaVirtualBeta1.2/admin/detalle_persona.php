<?php
session_start();
if (!isset($_SESSION['cargo']) || $_SESSION['cargo'] !== 'admin') exit('Acceso denegado');
require_once '../conexion.php';

$documento = $_GET['documento'] ?? '';
$stmt = $conexion->prepare("SELECT * FROM personas WHERE documento=?");
$stmt->execute([$documento]);
$persona = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $conexion->prepare("SELECT id, direccion FROM direcciones WHERE documento=?");
$stmt->execute([$documento]);
$direcciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$persona) {
    echo "<div style='color:#e74c3c;'>Persona no encontrada.</div>";
    exit;
}
?>
<div style="background:#f8fafc; border:1px solid #b2bec3; border-radius:10px; padding:22px; margin:18px 0; max-width:520px; box-shadow:0 2px 12px rgba(44,62,80,0.07);">
    <h3 style="color:#2980b9; margin-bottom:14px; font-size:1.15em;"><i class="fa-solid fa-id-card"></i> Detalles de la persona</h3>
    <div style="margin-bottom:8px;"><b>Documento:</b> <?= htmlspecialchars($persona['documento']) ?></div>
    <div style="margin-bottom:8px;"><b>Nombre:</b> <?= htmlspecialchars($persona['nombre']) ?></div>
    <div style="margin-bottom:8px;"><b>Correo:</b> <?= htmlspecialchars($persona['correo']) ?></div>
    <div style="margin-bottom:8px;"><b>Cargo:</b> <?= htmlspecialchars($persona['cargo']) ?></div>
    <div style="margin-bottom:8px;"><b>Teléfono:</b> <?= htmlspecialchars($persona['telefono']) ?></div>
    <div style="margin-bottom:8px;"><b>Usuario:</b> <?= htmlspecialchars($persona['usuario']) ?></div>
    <div style="margin-bottom:8px;"><b>Direcciones:</b></div>
    <div id="detalle-direcciones" style="margin:0 0 0 0;">
        <?php if (empty($direcciones)): ?>
            <div style="color:#888; font-style:italic; margin:8px 0 0 8px;">Sin direcciones registradas.</div>
        <?php else: ?>
            <ul style="list-style:none; padding-left:0; margin:10px 0 0 0;">
                <?php foreach ($direcciones as $i => $dir): ?>
                    <li style="background:#eaf6fb; border:1px solid #b2bec3; border-radius:5px; margin-bottom:8px; padding:7px 12px; display:flex; align-items:center;">
                        <span style="color:#2980b9; font-weight:500; margin-right:8px;">
                            <i class="fa-solid fa-location-dot"></i> Dirección <?= ($i+1) ?>:
                        </span>
                        <span style="color:#222;"><?= htmlspecialchars($dir['direccion']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
    <div style="margin-top:18px;">
        <button class="btn-editar-detalle" data-doc="<?= htmlspecialchars($persona['documento']) ?>" style="background:#2980b9; color:#fff; border:none; border-radius:5px; padding:7px 16px; margin-right:10px; cursor:pointer;">
            <i class="fa-solid fa-pen-to-square"></i> Editar persona
        </button>
        <button class="btn-eliminar-detalle" data-doc="<?= htmlspecialchars($persona['documento']) ?>" style="background:#e74c3c; color:#fff; border:none; border-radius:5px; padding:7px 16px; cursor:pointer;">
            <i class="fa-solid fa-trash"></i> Eliminar persona
        </button>
    </div>
</div>
<script>
document.querySelector('.btn-editar-detalle').onclick = function() {
    const doc = this.getAttribute('data-doc');
    fetch('editar_persona.php?documento=' + encodeURIComponent(doc))
        .then(r => r.text())
        .then(html => {
            document.getElementById('edit-form-area').innerHTML = html;
            window.scrollTo({top: document.getElementById('edit-form-area').offsetTop - 40, behavior: 'smooth'});
        });
};
document.querySelector('.btn-eliminar-detalle').onclick = function() {
    const doc = this.getAttribute('data-doc');
    if (confirm('¿Seguro que deseas eliminar esta persona?')) {
        fetch('eliminar_persona.php?documento=' + encodeURIComponent(doc))
            .then(r => r.text())
            .then(html => {
                fetch('admin_personas.php')
                    .then(r => r.text())
                    .then(html => {
                        const temp = document.createElement('div');
                        temp.innerHTML = html;
                        const nuevaTabla = temp.querySelector('table');
                        if (nuevaTabla) {
                            document.querySelector('.personas-table').replaceWith(nuevaTabla);
                            if (typeof asignarEventosEditarPersona === 'function') {
                                asignarEventosEditarPersona();
                            }
                            if (typeof asignarEventosDetallePersona === 'function') {
                                asignarEventosDetallePersona();
                            }
                        }
                        document.getElementById('detalle-persona-area').innerHTML = '';
                        document.getElementById('edit-form-area').innerHTML = '';
                    });
            });
    }
};
</script>