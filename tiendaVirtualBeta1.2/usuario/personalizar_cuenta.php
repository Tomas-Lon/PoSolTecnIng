<?php
session_start();
if (!isset($_SESSION['usuario']) || $_SESSION['cargo'] !== 'usuario') {
    header("Location: ../login.php");
    exit();
}
require_once "../conexion.php";

// Obtener datos actuales
$usuario = is_array($_SESSION['usuario']) ? ($_SESSION['usuario']['usuario'] ?? '') : $_SESSION['usuario'];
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
            background: #f7f7f7;
            font-family: 'Segoe UI', Arial, sans-serif;
        }
        .container {
            background: #fff;
            max-width: 520px;
            margin: 36px auto 0 auto;
            border-radius: 10px;
            box-shadow: 0 2px 12px #0001;
            padding: 32px 32px 24px 32px;
        }
        h2 {
            color: #2980b9;
            margin-bottom: 18px;
            font-weight: 600;
        }
        .mensaje {
            background: #eafaf1;
            color: #27ae60;
            border-left: 4px solid #27ae60;
            padding: 10px 16px;
            margin-bottom: 18px;
            border-radius: 5px;
        }
        form#form-cuenta {
            display: flex;
            flex-wrap: wrap;
            gap: 24px 32px;
        }
        .columna {
            flex: 1 1 220px;
            min-width: 220px;
            display: flex;
            flex-direction: column;
            gap: 18px;
        }
        label {
            font-weight: 500;
            color: #34495e;
            margin-bottom: 4px;
        }
        input[type="text"], input[type="email"], input[type="tel"], input[type="password"] {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid #b2bec3;
            border-radius: 5px;
            font-size: 1em;
            background: #f9f9f9;
            transition: border 0.2s;
        }
        input[type="text"]:focus, input[type="email"]:focus, input[type="tel"]:focus, input[type="password"]:focus {
            border: 1.5px solid #2980b9;
            outline: none;
            background: #fff;
        }
        .acciones {
            width: 100%;
            margin-top: 18px;
            display: flex;
            justify-content: flex-end;
        }
        button[type="submit"] {
            background: #2980b9;
            color: #fff;
            border: none;
            padding: 10px 26px;
            border-radius: 6px;
            font-size: 1em;
            font-weight: 500;
            cursor: pointer;
            transition: background 0.2s;
        }
        button[type="submit"]:hover {
            background: #21618c;
        }
        .volver {
            display: inline-block;
            margin-top: 18px;
            color: #2980b9;
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s;
        }
        .volver:hover {
            color: #145a8a;
            text-decoration: underline;
        }
        @media (max-width: 600px) {
            .container {
                padding: 18px 6px 12px 6px;
            }
            form#form-cuenta {
                flex-direction: column;
                gap: 0;
            }
            .columna {
                min-width: 100%;
                margin-bottom: 12px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <h2><i class="fa-solid fa-user-gear"></i> Personalizar mi cuenta</h2>
    <?php if ($mensaje): ?>
        <div class="mensaje"><?= htmlspecialchars($mensaje) ?></div>
    <?php endif; ?>
    <form method="POST" id="form-cuenta" autocomplete="off">
        <div class="columna">
            <div>
                <label for="nombre">Nombre</label>
                <input type="text" id="nombre" value="<?= htmlspecialchars($datos['nombre'] ?? '') ?>" disabled>
            </div>
            <div>
                <label for="correo">Correo electrónico</label>
                <input type="email" id="correo" name="correo" value="<?= htmlspecialchars($datos['correo'] ?? '') ?>" required>
            </div>
        </div>
        <div class="columna">
            <div>
                <label for="telefono">Teléfono</label>
                <input type="tel" id="telefono" name="telefono" value="<?= htmlspecialchars($datos['telefono'] ?? '') ?>" required>
            </div>
            <div>
                <label for="nueva_contrasena">Nueva contraseña</label>
                <input type="password" id="nueva_contrasena" name="nueva_contrasena" placeholder="Dejar en blanco para no cambiar">
            </div>
        </div>
        <div class="acciones">
            <button type="submit"><i class="fa-solid fa-floppy-disk"></i> Guardar cambios</button>
        </div>
    </form>
    <a class="volver" href="usuario.php"><i class="fa-solid fa-arrow-left"></i> Volver al panel</a>
</div>
</body>
</html>