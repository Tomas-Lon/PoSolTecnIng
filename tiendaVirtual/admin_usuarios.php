<?php

require 'conexion.php';

$modo = $_GET['modo'] ?? '';
$id = $_GET['id'] ?? null;
$mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = $_POST['usuario'];

    if ($modo === 'editar' && $id) {
        // Solo cambiar contraseña si se ingresa una nueva
        if (!empty($_POST['contrasena'])) {
            $contrasena = password_hash($_POST['contrasena'], PASSWORD_BCRYPT);
            $stmt = $conexionUsuarios->prepare("UPDATE usuarios SET usuario = ?, contrasena = ? WHERE id = ?");
            $stmt->execute([$usuario, $contrasena, $id]);
        } else {
            $stmt = $conexionUsuarios->prepare("UPDATE usuarios SET usuario = ? WHERE id = ?");
            $stmt->execute([$usuario, $id]);
        }
        header("Location: admin_usuarios.php");
        exit;
    } else {
        // Validar si el usuario ya existe
        $stmt = $conexionUsuarios->prepare("SELECT COUNT(*) FROM usuarios WHERE usuario = ?");
        $stmt->execute([$usuario]);
        if ($stmt->fetchColumn() > 0) {
            $mensaje = "El usuario ya existe.";
        } else {
            $contrasena = password_hash($_POST['contrasena'], PASSWORD_BCRYPT);
            $stmt = $conexionUsuarios->prepare("INSERT INTO usuarios (usuario, contrasena) VALUES (?, ?)");
            $stmt->execute([$usuario, $contrasena]);
            header("Location: admin_usuarios.php");
            exit;
        }
    }
}

if ($modo === 'eliminar' && $id) {
    $stmt = $conexionUsuarios->prepare("DELETE FROM usuarios WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: admin_usuarios.php");
    exit;
}

$usuario_editar = null;
if ($modo === 'editar' && $id) {
    $stmt = $conexionUsuarios->prepare("SELECT * FROM usuarios WHERE id = ?");
    $stmt->execute([$id]);
    $usuario_editar = $stmt->fetch();
}

$stmt = $conexionUsuarios->query("SELECT * FROM usuarios");
$usuarios = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Administrar Usuarios</title>
    <style>
        body {
            background: #f4f6f8;
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 600px;
            margin: 40px auto;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(44,62,80,0.08);
            padding: 30px 40px 40px 40px;
        }
        h2, h3 {
            color: #3498db;
            text-align: center;
            margin-top: 0;
        }
        form {
            margin-bottom: 30px;
            background: #f8fafb;
            padding: 20px 20px 10px 20px;
            border-radius: 8px;
            box-shadow: 0 1px 4px rgba(44,62,80,0.04);
        }
        label {
            display: block;
            margin-bottom: 6px;
            color: #2c3e50;
            font-weight: 500;
        }
        input[type="text"], input[type="password"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 16px;
            border: 1px solid #dfe6e9;
            border-radius: 6px;
            font-size: 15px;
            background: #f8fafb;
            transition: border-color 0.2s;
        }
        input:focus {
            border-color: #3498db;
            outline: none;
        }
        button {
            background: #3498db;
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 10px 24px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.2s;
            margin-bottom: 10px;
        }
        button:hover {
            background: #217dbb;
        }
        .mensaje-error {
            color: #e74c3c;
            background: #fdecea;
            border: 1px solid #f5c6cb;
            border-radius: 6px;
            padding: 10px;
            margin-bottom: 18px;
            text-align: center;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(44,62,80,0.07);
            overflow: hidden;
        }
        th, td {
            border: 1px solid #dfe6e9;
            padding: 10px 8px;
            text-align: center;
        }
        th {
            background: #3498db;
            color: #fff;
        }
        tr:nth-child(even) {
            background: #f4f6f8;
        }
        a {
            color: #3498db;
            text-decoration: none;
            margin: 0 4px;
        }
        a:hover {
            text-decoration: underline;
            color: #217dbb;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Gestión de Usuarios</h2>

    <?php if ($mensaje): ?>
        <div class="mensaje-error"><?= htmlspecialchars($mensaje) ?></div>
    <?php endif; ?>

    <h3><?= $usuario_editar ? "Editar Usuario" : "Registrar Nuevo Usuario" ?></h3>
    <form method="POST">
        <label>Usuario:</label>
        <input type="text" name="usuario" value="<?= $usuario_editar['usuario'] ?? '' ?>" required>
        <?php if (!$usuario_editar): ?>
            <label>Contraseña:</label>
            <input type="password" name="contrasena" required>
        <?php else: ?>
            <label>Nueva contraseña (opcional):</label>
            <input type="password" name="contrasena">
        <?php endif; ?>
        <button type="submit"><?= $usuario_editar ? "Actualizar" : "Registrar" ?></button>
        <?php if ($usuario_editar): ?>
            <a href="admin_usuarios.php" style="margin-left:10px;">Cancelar</a>
        <?php endif; ?>
    </form>

    <h3>Usuarios Registrados</h3>
    <table>
        <tr>
            <th>ID</th><th>Usuario</th><th>Acciones</th>
        </tr>
        <?php foreach ($usuarios as $u): ?>
        <tr>
            <td><?= $u['id'] ?></td>
            <td><?= htmlspecialchars($u['usuario']) ?></td>
            <td>
                <a href="admin_usuarios.php?modo=editar&id=<?= $u['id'] ?>">Editar</a> |
                <a href="admin_usuarios.php?modo=eliminar&id=<?= $u['id'] ?>" onclick="return confirm('¿Eliminar este usuario?')">Eliminar</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
</body>
</html>