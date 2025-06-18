<?php
session_start();
if (!isset($_SESSION['cargo']) || $_SESSION['cargo'] !== 'admin') {
    exit('Acceso denegado');
}
require_once '../conexion.php';

$documento = $_GET['documento'] ?? '';
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $documento = $_POST['documento'] ?? '';
    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $cargo = trim($_POST['cargo'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');
    $usuario = trim($_POST['usuario'] ?? '');
    $contrasena = trim($_POST['contrasena'] ?? '');

    if ($documento && $nombre && $correo && $cargo && $usuario) {
        $sql = "UPDATE personas SET nombre=?, correo=?, cargo=?, telefono=?, usuario=?" . ($contrasena !== '' ? ", contrasena=?" : "") . " WHERE documento=?";
        $params = [$nombre, $correo, $cargo, $telefono, $usuario];
        if ($contrasena !== '') {
            $params[] = password_hash($contrasena, PASSWORD_DEFAULT);
        }
        $params[] = $documento;
        $stmt = $conexion->prepare($sql);
        $stmt->execute($params);
        $mensaje = "<div style='color:#27ae60; margin-bottom:10px;'>Datos actualizados correctamente.</div>";

        // Actualizar direcciones existentes
        if (!empty($_POST['direcciones_existentes'])) {
            foreach ($_POST['direcciones_existentes'] as $id => $direccion) {
                $stmt = $conexion->prepare("UPDATE direcciones SET direccion=? WHERE id=? AND documento=?");
                $stmt->execute([trim($direccion), $id, $documento]);
            }
        }
        // Eliminar direcciones marcadas
        if (!empty($_POST['direcciones_eliminar'])) {
            foreach ($_POST['direcciones_eliminar'] as $id) {
                $stmt = $conexion->prepare("DELETE FROM direcciones WHERE id=? AND documento=?");
                $stmt->execute([$id, $documento]);
            }
        }
        // Agregar nuevas direcciones
        if (!empty($_POST['direcciones_nuevas'])) {
            foreach ($_POST['direcciones_nuevas'] as $direccion) {
                $direccion = trim($direccion);
                if ($direccion !== '') {
                    $stmt = $conexion->prepare("INSERT INTO direcciones (documento, direccion) VALUES (?, ?)");
                    $stmt->execute([$documento, $direccion]);
                }
            }
        }
    } else {
        $mensaje = "<div style='color:#e74c3c; margin-bottom:10px;'>Todos los campos obligatorios deben estar completos.</div>";
    }
}

// Obtener datos actuales
$stmt = $conexion->prepare("SELECT * FROM personas WHERE documento=?");
$stmt->execute([$documento]);
$persona = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$persona) {
    echo "<div style='color:#e74c3c;'>Persona no encontrada.</div>";
    exit;
}

// Obtener direcciones asociadas
$stmt = $conexion->prepare("SELECT * FROM direcciones WHERE documento = ?");
$stmt->execute([$persona['documento']]);
$direcciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Opciones de cargo
$cargos = $conexion->query("SELECT DISTINCT cargo FROM personas ORDER BY cargo")->fetchAll(PDO::FETCH_COLUMN);
?>

<style>
.edit-form-container {
    background: #f8fafc;
    border: 1.5px solid #b2bec3;
    border-radius: 12px;
    padding: 28px 28px 18px 28px;
    margin: 28px auto 0 auto;
    max-width: 480px;
    box-shadow: 0 2px 12px rgba(44,62,80,0.08);
}
.edit-form-container h3 {
    color: #2980b9;
    margin-bottom: 18px;
    font-size: 1.22em;
    letter-spacing: 1px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.edit-form-container label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    font-size: 1em;
    color: #34495e;
}
.edit-form-container input, .edit-form-container select {
    width: 100%;
    padding: 8px 12px;
    margin-bottom: 16px;
    border-radius: 6px;
    border: 1.2px solid #b2bec3;
    font-size: 1em;
    background: #fff;
    transition: border 0.2s;
}
.edit-form-container input:focus, .edit-form-container select:focus {
    border: 1.5px solid #2980b9;
    outline: none;
}
.edit-form-container button[type="submit"] {
    background-color: #2980b9;
    color: #fff;
    border: none;
    border-radius: 6px;
    padding: 9px 28px;
    font-size: 1em;
    cursor: pointer;
    font-weight: 600;
    transition: background-color 0.2s;
    margin-top: 10px;
}
.edit-form-container button[type="submit"]:hover {
    background: linear-gradient(90deg, #2471a3 60%, #48c6ef 100%);
}
.edit-form-container .cancelar-btn {
    background: #e74c3c;
    color: #fff;
    border: none;
    border-radius: 6px;
    padding: 9px 22px;
    font-size: 1em;
    cursor: pointer;
    font-weight: 600;
    margin-left: 10px;
    transition: background 0.2s;
}
.edit-form-container .cancelar-btn:hover {
    background: #c0392b;
}
#direcciones-list {
    margin-bottom: 10px;
}
.direccion-item {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 8px;
    background: #eaf6fb;
    border-radius: 5px;
    padding: 6px 10px;
    border: 1px solid #b2bec3;
}
.direccion-item input[type="text"] {
    width: 80%;
    margin-bottom: 0;
    background: #fff;
    border: 1px solid #b2bec3;
    border-radius: 4px;
    padding: 6px 8px;
    font-size: 0.97em;
}
.direccion-item button {
    background: #e74c3c;
    color: #fff;
    border: none;
    border-radius: 4px;
    padding: 4px 12px;
    font-size: 0.97em;
    cursor: pointer;
    transition: background 0.2s;
}
.direccion-item button:hover {
    background: #c0392b;
}
#agregar-direccion-btn {
    background: #27ae60;
    color: #fff;
    border: none;
    border-radius: 5px;
    padding: 6px 18px;
    font-size: 0.97em;
    cursor: pointer;
    margin: 8px 0 14px 0;
    transition: background 0.2s;
}
#agregar-direccion-btn:hover {
    background: #219150;
}
@media (max-width: 600px) {
    .edit-form-container { padding: 14px 4px 8px 4px; }
}
</style>

<div id="edit-form-area">
    <div class="edit-form-container">
        <h3><i class="fa-solid fa-user-pen"></i> Editar persona</h3>
        <?= $mensaje ?>
        <form method="post" onsubmit="return guardarEdicionPersona(this);">
            <input type="hidden" name="documento" value="<?= htmlspecialchars($persona['documento']) ?>">
            <label>Nombre:
                <input type="text" name="nombre" value="<?= htmlspecialchars($persona['nombre']) ?>" required>
            </label>
            <label>Correo:
                <input type="email" name="correo" value="<?= htmlspecialchars($persona['correo']) ?>" required>
            </label>
            <label>Cargo:
                <select name="cargo" required>
                    <?php foreach ($cargos as $c): ?>
                        <option value="<?= htmlspecialchars($c) ?>" <?= $persona['cargo'] === $c ? 'selected' : '' ?>><?= ucfirst($c) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Teléfono:
                <input type="text" name="telefono" value="<?= htmlspecialchars($persona['telefono'] ?? '') ?>">
            </label>
            <label>Usuario:
                <input type="text" name="usuario" value="<?= htmlspecialchars($persona['usuario']) ?>" required>
            </label>
            <label>Contraseña (dejar en blanco para no cambiar):
                <input type="password" name="contrasena" autocomplete="new-password">
            </label>
            <label>Direcciones:</label>
            <div id="direcciones-list">
                <?php foreach ($direcciones as $dir): ?>
                    <div class="direccion-item" data-id="<?= $dir['id'] ?>">
                        <input type="text" name="direcciones_existentes[<?= $dir['id'] ?>]" value="<?= htmlspecialchars($dir['direccion']) ?>">
                        <button type="button" onclick="eliminarDireccion(this, <?= $dir['id'] ?>)"><i class="fa-solid fa-trash"></i> Eliminar</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <button type="button" id="agregar-direccion-btn" onclick="agregarDireccionCampo()"><i class="fa-solid fa-plus"></i> Agregar dirección</button>
            <br>
            <button type="submit" id="guardar-btn"><i class="fa-solid fa-floppy-disk"></i> Guardar cambios</button>
            <button type="button" class="cancelar-btn" onclick="cancelarEdicionPersona()"><i class="fa-solid fa-xmark"></i> Cancelar</button>
        </form>
    </div>
</div>
<script>
function cancelarEdicionPersona() {
    var area = document.getElementById('edit-form-area');
    if(area) area.innerHTML = '';
}

function guardarEdicionPersona(form) {
    const formData = new FormData(form);
    fetch('editar_persona.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.text())
    .then(html => {
        // Si la respuesta contiene "Datos actualizados correctamente", ocultar el menú de edición
        if (html.includes('Datos actualizados correctamente')) {
            document.getElementById('edit-form-area').innerHTML = '';
            // Recargar el detalle de la persona
            const doc = form.documento.value;
            fetch('detalle_persona.php?documento=' + encodeURIComponent(doc))
                .then(r => r.text())
                .then(htmlDetalle => {
                    document.getElementById('detalle-persona-area').innerHTML = htmlDetalle;
                    if (typeof asignarEventosDetalleBotones === 'function') {
                        asignarEventosDetalleBotones();
                    }
                });
            // Recargar la tabla de personas
            fetch('admin_personas.php')
                .then(r => r.text())
                .then(htmlTabla => {
                    const temp = document.createElement('div');
                    temp.innerHTML = htmlTabla;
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
                });
        } else {
            // Si hay error, mostrar el formulario con el mensaje de error
            document.getElementById('edit-form-area').innerHTML = html;
        }
    });
    return false;
}
</script>
