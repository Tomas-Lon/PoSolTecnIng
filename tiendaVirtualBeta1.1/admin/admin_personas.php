<?php

require '../conexion.php';

$modo = $_GET['modo'] ?? '';
$id = $_GET['id'] ?? null;
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = $_POST['nombre'] ?? '';
    $documento = $_POST['documento'] ?? '';
    $correo = $_POST['correo'] ?? '';
    $telefono = $_POST['telefono'] ?? '';
    $direcciones = $_POST['direcciones'] ?? '';
    $cargo = $_POST['cargo'] ?? 'usuario';
    $usuario = $_POST['usuario'] ?? '';
    $contrasena = $_POST['contrasena'] ?? '';

    if ($modo === 'editar' && $id) {
        if (!empty($contrasena)) {
            $contrasena_hash = password_hash($contrasena, PASSWORD_BCRYPT);
            $stmt = $conexionPersonas->prepare("UPDATE personas SET nombre=?, documento=?, correo=?, telefono=?, cargo=?, usuario=?, contrasena=? WHERE id=?");
            $stmt->execute([$nombre, $documento, $correo, $telefono, $cargo, $usuario, $contrasena_hash, $id]);
        } else {
            $stmt = $conexionPersonas->prepare("UPDATE personas SET nombre=?, documento=?, correo=?, telefono=?, cargo=?, usuario=? WHERE id=?");
            $stmt->execute([$nombre, $documento, $correo, $telefono, $cargo, $usuario, $id]);
        }
        // Actualizar direcciones (usando documento)
        $conexionPersonas->prepare("DELETE FROM direcciones WHERE documento=?")->execute([$documento]);
        $direccionesArr = array_filter(array_map('trim', explode("\n", $direcciones)));
        foreach ($direccionesArr as $dir) {
            $conexionPersonas->prepare("INSERT INTO direcciones (documento, direccion) VALUES (?, ?)")->execute([$documento, $dir]);
        }
        header("Location: admin_personas.php");
        exit;
    } else {
        // Validar si el usuario ya existe
        $stmt = $conexionPersonas->prepare("SELECT COUNT(*) FROM personas WHERE usuario = ?");
        $stmt->execute([$usuario]);
        if ($stmt->fetchColumn() > 0) {
            $mensaje = "El usuario ya existe.";
        } else {
            $contrasena_hash = password_hash($contrasena, PASSWORD_BCRYPT);
            $stmt = $conexionPersonas->prepare("INSERT INTO personas (nombre, documento, correo, telefono, cargo, usuario, contrasena) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$nombre, $documento, $correo, $telefono, $cargo, $usuario, $contrasena_hash]);
            $direccionesArr = array_filter(array_map('trim', explode("\n", $direcciones)));
            foreach ($direccionesArr as $dir) {
                $conexionPersonas->prepare("INSERT INTO direcciones (documento, direccion) VALUES (?, ?)")->execute([$documento, $dir]);
            }
            header("Location: admin_personas.php");
            exit;
        }
    }
}

if ($modo === 'eliminar' && $id) {
    // Obtener el documento antes de eliminar la persona
    $stmt = $conexionPersonas->prepare("SELECT documento FROM personas WHERE id = ?");
    $stmt->execute([$id]);
    $documentoEliminar = $stmt->fetchColumn();
    if ($documentoEliminar) {
        $conexionPersonas->prepare("DELETE FROM direcciones WHERE documento=?")->execute([$documentoEliminar]);
    }
    $stmt = $conexionPersonas->prepare("DELETE FROM personas WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: admin_personas.php");
    exit;
}

$persona_editar = null;
$direcciones_editar = '';
if ($modo === 'editar' && $id) {
    $stmt = $conexionPersonas->prepare("SELECT * FROM personas WHERE id = ?");
    $stmt->execute([$id]);
    $persona_editar = $stmt->fetch();
    // Obtener direcciones usando documento
    $stmt = $conexionPersonas->prepare("SELECT direccion FROM direcciones WHERE documento = ?");
    $stmt->execute([$persona_editar['documento']]);
    $direcciones_editar = implode("\n", array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'direccion'));
}

// Obtener personas y sus direcciones
$stmt = $conexionPersonas->query("SELECT * FROM personas");
$personas = $stmt->fetchAll();
$direcciones_usuarios = [];
$stmtDir = $conexionPersonas->query("SELECT documento, direccion FROM direcciones");
foreach ($stmtDir->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $direcciones_usuarios[$row['documento']][] = $row['direccion'];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Administrar Personas</title>
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f4f7fa;
            margin: 0;
            padding: 0;
        }
        .container {
            background: #fff;
            max-width: 1100px;
            margin: 40px auto 40px auto;
            padding: 30px 40px 40px 40px;
            border-radius: 12px;
            box-shadow: 0 4px 24px rgba(0,0,0,0.08);
        }
        h2, h3 {
            color: #2980b9;
            margin-bottom: 18px;
        }
        form {
            margin-bottom: 30px;
            background: #f8fafd;
            padding: 18px 24px 12px 24px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(41,128,185,0.04);
        }
        label {
            display: block;
            margin-top: 12px;
            color: #333;
            font-weight: 500;
        }
        input[type="text"], input[type="password"], textarea, select {
            width: 100%;
            padding: 8px 10px;
            margin-top: 4px;
            border: 1px solid #b2bec3;
            border-radius: 5px;
            font-size: 15px;
            background: #f9fbfc;
            transition: border 0.2s;
        }
        input:focus, textarea:focus, select:focus {
            border: 1.5px solid #2980b9;
            outline: none;
        }
        textarea {
            min-height: 48px;
            resize: vertical;
        }
        .cargo-select {
            width: 100%;
            padding: 8px 10px;
            border: 1.5px solid #6c7ae0;
            border-radius: 5px;
            background: linear-gradient(90deg, #eaf6fb 60%, #d6eaff 100%);
            font-size: 15px;
            color: #2d3436;
            font-weight: 600;
            margin-bottom: 8px;
            transition: border 0.2s;
        }
        .cargo-select:focus {
            border: 2px solid #2980b9;
        }
        button[type="submit"] {
            background: linear-gradient(90deg, #2980b9 60%, #6dd5fa 100%);
            color: #fff;
            border: none;
            padding: 10px 28px;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 600;
            margin-top: 16px;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(41,128,185,0.08);
            transition: background 0.2s, box-shadow 0.2s;
        }
        button[type="submit"]:hover {
            background: linear-gradient(90deg, #2471a3 60%, #48c6ef 100%);
            box-shadow: 0 4px 16px rgba(41,128,185,0.12);
        }
        .mensaje-error {
            background: #ffdddd;
            color: #c0392b;
            padding: 10px 18px;
            border-radius: 5px;
            margin-bottom: 18px;
            font-weight: 500;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 18px;
            background: #f8fafd;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(41,128,185,0.04);
        }
        th, td {
            padding: 10px 8px;
            text-align: left;
        }
        th {
            background: linear-gradient(90deg, #2980b9 60%, #6dd5fa 100%);
            color: #fff;
            font-weight: 600;
            font-size: 15px;
        }
        tr:nth-child(even) {
            background: #eaf6fb;
        }
        tr:hover {
            background: #d6eaff;
        }
        a {
            color: #2980b9;
            text-decoration: none;
            font-weight: 500;
            margin: 0 4px;
        }
        a:hover {
            text-decoration: underline;
            color: #1a5276;
        }
        .direcciones-lista {
            white-space: pre-line;
            font-size: 14px;
            color: #2d3436;
        }
        .acciones {
            min-width: 110px;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Gestión de Personas</h2>

    <?php if ($mensaje): ?>
        <div class="mensaje-error"><?= htmlspecialchars($mensaje) ?></div>
    <?php endif; ?>

    <h3><?= $persona_editar ? "Editar Persona" : "Registrar Nueva Persona" ?></h3>
    <form method="POST">
        <label>Nombre:</label>
        <input type="text" name="nombre" value="<?= htmlspecialchars($persona_editar['nombre'] ?? '') ?>" required>
        <label>Documento:</label>
        <input type="text" name="documento" value="<?= htmlspecialchars($persona_editar['documento'] ?? '') ?>" required>
        <label>Correo:</label>
        <input type="text" name="correo" value="<?= htmlspecialchars($persona_editar['correo'] ?? '') ?>" required>
        <label>Teléfono:</label>
        <input type="text" name="telefono" value="<?= htmlspecialchars($persona_editar['telefono'] ?? '') ?>">
        <label>Direcciones (una por línea):</label>
        <textarea name="direcciones" placeholder="Ejemplo:&#10;Calle 1 #2-3&#10;Carrera 4 #5-6"><?= htmlspecialchars($direcciones_editar) ?></textarea>
        <label>Cargo:</label>
        <select name="cargo" class="cargo-select" required>
            <option value="usuario" <?= (isset($persona_editar['cargo']) && $persona_editar['cargo'] === 'usuario') ? 'selected' : '' ?>>🛒 Usuario</option>
            <option value="admin" <?= (isset($persona_editar['cargo']) && $persona_editar['cargo'] === 'admin') ? 'selected' : '' ?>>⚙️ Admin</option>
            <option value="repartidor" <?= (isset($persona_editar['cargo']) && $persona_editar['cargo'] === 'repartidor') ? 'selected' : '' ?>>🚚 Repartidor</option>
            <option value="vendedor" <?= (isset($persona_editar['cargo']) && $persona_editar['cargo'] === 'vendedor') ? 'selected' : '' ?>>👨‍💼 Vendedor</option>
        </select>
        <label>Usuario:</label>
        <input type="text" name="usuario" value="<?= htmlspecialchars($persona_editar['usuario'] ?? '') ?>" required>
        <?php if (!$persona_editar): ?>
            <label>Contraseña:</label>
            <input type="password" name="contrasena" required>
        <?php else: ?>
            <label>Nueva contraseña (opcional):</label>
            <input type="password" name="contrasena">
        <?php endif; ?>
        <button type="submit"><?= $persona_editar ? "Actualizar" : "Registrar" ?></button>
        <?php if ($persona_editar): ?>
            <a href="admin_personas.php" style="margin-left:10px;">Cancelar</a>
        <?php endif; ?>
    </form>

    <h3>Personas Registradas</h3>
    <table>
        <tr>
            <th>ID</th>
            <th>Nombre</th>
            <th>Documento</th>
            <th>Correo</th>
            <th>Teléfono</th>
            <th>Direcciones</th>
            <th>Cargo</th>
            <th>Usuario</th>
            <th class="acciones">Acciones</th>
        </tr>
        <?php foreach ($personas as $u): ?>
        <tr>
            <td><?= $u['id'] ?></td>
            <td><?= htmlspecialchars($u['nombre']) ?></td>
            <td><?= htmlspecialchars($u['documento']) ?></td>
            <td><?= htmlspecialchars($u['correo']) ?></td>
            <td><?= htmlspecialchars($u['telefono']) ?></td>
            <td class="direcciones-lista">
                <?php
                    $dirs = $direcciones_usuarios[$u['documento']] ?? [];
                    echo htmlspecialchars(implode("\n", $dirs));
                ?>
            </td>
            <td>
                <?php
                    if ($u['cargo'] === 'usuario') echo '🛒 Usuario';
                    elseif ($u['cargo'] === 'admin') echo '⚙️ Admin';
                    elseif ($u['cargo'] === 'repartidor') echo '🚚 Repartidor';
                    elseif ($u['cargo'] === 'vendedor') echo '👨‍💼 Vendedor';
                    else echo htmlspecialchars($u['cargo']);
                ?>
            </td>
            <td><?= htmlspecialchars($u['usuario']) ?></td>
            <td class="acciones">
                <a href="admin_personas.php?modo=editar&id=<?= $u['id'] ?>">Editar</a> |
                <a href="admin_personas.php?modo=eliminar&id=<?= $u['id'] ?>" onclick="return confirm('¿Eliminar esta persona?')">Eliminar</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
</body>
</html>