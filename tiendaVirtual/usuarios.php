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
        header("Location: usuarios.php");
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
            header("Location: usuarios.php");
            exit;
        }
    }
}

if ($modo === 'eliminar' && $id) {
    $stmt = $conexionUsuarios->prepare("DELETE FROM usuarios WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: usuarios.php");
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

<h2>Gestión de Usuarios</h2>

<?php if ($mensaje): ?>
    <div style="color:red;"><?= htmlspecialchars($mensaje) ?></div>
<?php endif; ?>

<h3><?= $usuario_editar ? "Editar Usuario" : "Registrar Nuevo Usuario" ?></h3>
<form method="POST">
    Usuario: <input type="text" name="usuario" value="<?= $usuario_editar['usuario'] ?? '' ?>" required><br>
    <?php if (!$usuario_editar): ?>
        Contraseña: <input type="password" name="contrasena" required><br>
    <?php else: ?>
        Nueva contraseña (opcional): <input type="password" name="contrasena"><br>
    <?php endif; ?>
    <button type="submit"><?= $usuario_editar ? "Actualizar" : "Registrar" ?></button>
</form>

<h3>Usuarios Registrados</h3>
<table border="1">
    <tr>
        <th>ID</th><th>Usuario</th><th>Acciones</th>
    </tr>
    <?php foreach ($usuarios as $u): ?>
    <tr>
        <td><?= $u['id'] ?></td>
        <td><?= $u['usuario'] ?></td>
        <td>
            <a href="usuarios.php?modo=editar&id=<?= $u['id'] ?>">Editar</a> |
            <a href="usuarios.php?modo=eliminar&id=<?= $u['id'] ?>" onclick="return confirm('¿Eliminar este usuario?')">Eliminar</a>
        </td>
    </tr>
    <?php endforeach; ?>
</table>