<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['cargo'] !== 'usuario') {
    header("Location: ../login.php");
    exit();
}
require_once "../conexion.php";

// Obtener datos actuales
$usuario = $_SESSION['usuario'];
$stmt = $conexion->prepare("SELECT * FROM personas WHERE usuario = ?");
$stmt->execute([$usuario]);
$datos = $stmt->fetch(PDO::FETCH_ASSOC);

$mensaje = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = $_POST['correo'] ?? '';
    $telefono = $_POST['telefono'] ?? '';
    $nueva_contrasena = $_POST['nueva_contrasena'] ?? '';

    // Actualizar solo correo, teléfono y contraseña
    if (!empty($nueva_contrasena)) {
        $contrasena_hash = password_hash($nueva_contrasena, PASSWORD_BCRYPT);
        $stmt = $conexion->prepare("UPDATE personas SET correo=?, telefono=?, contrasena=? WHERE usuario=?");
        $stmt->execute([$correo, $telefono, $contrasena_hash, $usuario]);
    } else {
        $stmt = $conexion->prepare("UPDATE personas SET correo=?, telefono=? WHERE usuario=?");
        $stmt->execute([$correo, $telefono, $usuario]);
    }
    // Actualizar sesión
    $_SESSION['datos_persona']['correo'] = $correo;
    $_SESSION['datos_persona']['telefono'] = $telefono;
    $mensaje = "Datos actualizados correctamente.";
    // Refrescar datos
    $stmt = $conexion->prepare("SELECT * FROM personas WHERE usuario = ?");
    $stmt->execute([$usuario]);
    $datos = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Personalizar Cuenta</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f4f6f8;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 480px;
            margin: 60px auto;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(44,62,80,0.08);
            padding: 40px 30px 30px 30px;
        }
        h2 {
            text-align: center;
            color: #2980b9;
            margin-bottom: 30px;
        }
        form label {
            display: block;
            margin-bottom: 6px;
            color: #2c3e50;
            font-weight: 500;
        }
        form input[type="text"], form input[type="email"], form input[type="password"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 18px;
            border: 1px solid #dfe6e9;
            border-radius: 6px;
            font-size: 15px;
            background: #f8fafb;
            transition: border-color 0.2s;
        }
        form input:focus {
            border-color: #2980b9;
            outline: none;
        }
        form button {
            width: 100%;
            background: #2980b9;
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 12px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.2s;
        }
        form button:hover {
            background: #217dbb;
        }
        .readonly {
            background: #eaf6fb;
            color: #888;
        }
        .mensaje {
            background: #eafaf1;
            color: #218c5a;
            border: 1px solid #b2f2d7;
            border-radius: 6px;
            padding: 10px;
            margin-bottom: 18px;
            text-align: center;
        }
        .volver {
            display: block;
            text-align: center;
            margin-top: 18px;
            color: #2980b9;
            text-decoration: none;
            font-weight: 500;
        }
        .volver:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="container">
    <h2><i class="fa-solid fa-user-gear"></i> Personalizar mi cuenta</h2>
    <?php if ($mensaje): ?>
        <div class="mensaje"><?= htmlspecialchars($mensaje) ?></div>
    <?php endif; ?>
    <form method="POST" id="form-cuenta">
        <label>Correo:</label>
        <input type="email" name="correo" value="<?= htmlspecialchars($datos['correo'] ?? '') ?>" required>

        <label>Teléfono:</label>
        <input type="text" name="telefono" value="<?= htmlspecialchars($datos['telefono'] ?? '') ?>">

        <label>Nueva contraseña (opcional):</label>
        <input type="password" name="nueva_contrasena" placeholder="Dejar en blanco para no cambiar">

        <label>Nombre:</label>
        <input type="text" value="<?= htmlspecialchars($datos['nombre'] ?? '') ?>" class="readonly" readonly>

        <label>Documento:</label>
        <input type="text" value="<?= htmlspecialchars($datos['documento'] ?? '') ?>" class="readonly" readonly>

        <label>Usuario:</label>
        <input type="text" value="<?= htmlspecialchars($datos['usuario'] ?? '') ?>" class="readonly" readonly>

        <label>Cargo:</label>
        <input type="text" value="<?= htmlspecialchars($datos['cargo'] ?? '') ?>" class="readonly" readonly>

        <button type="submit">Guardar cambios</button>
    </form>
    <a class="volver" href="usuario.php"><i class="fa-solid fa-arrow-left"></i> Volver al panel</a>
</div>
</body>
</html>