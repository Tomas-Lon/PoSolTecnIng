<?php
session_start();
require_once "conexion.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = $_POST['usuario'];
    $clave = $_POST['clave'];

    $stmt = $conexionUsuarios->prepare("SELECT * FROM usuarios WHERE usuario = ?");
    $stmt->execute([$usuario]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($fila && password_verify($clave, $fila['contrasena'])) {
        $_SESSION['usuario'] = $usuario;
        header("Location: index.php");
        exit();
    } else {
        $error = "Usuario o contraseña incorrectos";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Iniciar sesión - Tienda Virtual</title>
    <style>
        body {
            background: #f4f6f8;
            font-family: 'Segoe UI', Arial, sans-serif;
            margin: 0;
            padding: 0;
        }
        .login-container {
            max-width: 350px;
            margin: 80px auto;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(44,62,80,0.08);
            padding: 40px 30px 30px 30px;
        }
        h2 {
            text-align: center;
            color: #3498db;
            margin-bottom: 30px;
        }
        .login-form label {
            display: block;
            margin-bottom: 6px;
            color: #2c3e50;
            font-weight: 500;
        }
        .login-form input[type="text"],
        .login-form input[type="password"] {
            width: 100%;
            padding: 10px;
            margin-bottom: 18px;
            border: 1px solid #dfe6e9;
            border-radius: 6px;
            font-size: 15px;
            background: #f8fafb;
            transition: border-color 0.2s;
        }
        .login-form input:focus {
            border-color: #3498db;
            outline: none;
        }
        .login-form button {
            width: 100%;
            background: #3498db;
            color: #fff;
            border: none;
            border-radius: 6px;
            padding: 12px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.2s;
        }
        .login-form button:hover {
            background: #217dbb;
        }
        .error {
            color: #e74c3c;
            background: #fdecea;
            border: 1px solid #f5c6cb;
            border-radius: 6px;
            padding: 10px;
            margin-bottom: 18px;
            text-align: center;
        }
    </style>
</head>
<body>
<div class="login-container">
    <h2>Iniciar sesión</h2>
    <?php if (!empty($error)): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <form class="login-form" method="POST" autocomplete="off">
        <label for="usuario">Usuario</label>
        <input type="text" name="usuario" id="usuario" required autofocus>
        <label for="clave">Contraseña</label>
        <input type="password" name="clave" id="clave" required>
        <button type="submit">Ingresar</button>
    </form>
</div>
</body>
</html>