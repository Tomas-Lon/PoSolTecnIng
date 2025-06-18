<?php
session_start();
require_once "conexion.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = $_POST['usuario'];
    $clave = $_POST['clave'];
    $captcha = $_POST['captcha'] ?? '';
    $captcha_valido = isset($_SESSION['captcha']) && strtolower($captcha) === strtolower($_SESSION['captcha']);

    $stmt = $conexionPersonas->prepare("SELECT * FROM personas WHERE usuario = ?");
    $stmt->execute([$usuario]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$captcha_valido) {
        $error = "Captcha incorrecto";
    } elseif ($fila && password_verify($clave, $fila['contrasena'])) {
        $_SESSION['usuario'] = [
            'id' => $fila['id'],
            'usuario' => $fila['usuario'],
            'documento' => $fila['documento'],
            'nombre' => $fila['nombre'],
            'correo' => $fila['correo'],
            'telefono' => $fila['telefono'],
            'direccion' => $fila['direccion']
        ];
        $_SESSION['cargo'] = $fila['cargo'];
        // Redirección según cargo
        switch ($fila['cargo']) {
            case 'admin':
                header("Location: admin/admin.php");
                break;
            case 'vendedor':
                header("Location: vendedor/vendedor.php");
                break;
            case 'repartidor':
                header("Location: repartidor/repartidor.php");
                break;
            default:
                header("Location: usuario/usuario.php");
        }
        exit();
    } else {
        $error = "Usuario o contraseña incorrectos";
    }
}

// Generar captcha simple
$caracteres = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
$captcha_text = '';
for ($i = 0; $i < 5; $i++) {
    $captcha_text .= $caracteres[random_int(0, strlen($caracteres) - 1)];
}
$_SESSION['captcha'] = $captcha_text;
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
        .captcha-box {
            display: flex;
            align-items: center;
            margin-bottom: 18px;
        }
        .captcha-img {
            font-family: 'Courier New', Courier, monospace;
            font-size: 22px;
            letter-spacing: 4px;
            background: #eaf6fb;
            color: #217dbb;
            padding: 6px 18px;
            border-radius: 6px;
            margin-right: 12px;
            user-select: none;
            font-weight: bold;
            border: 1px solid #b2bec3;
        }
        .refresh-captcha {
            background: none;
            border: none;
            color: #3498db;
            font-size: 18px;
            cursor: pointer;
            margin-left: 4px;
            padding: 0;
        }
    </style>
    <script>
        function recargarCaptcha() {
            location.reload();
        }
    </script>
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
        <label for="captcha">Captcha</label>
        <div class="captcha-box">
            <span class="captcha-img"><?= htmlspecialchars($_SESSION['captcha']) ?></span>
            <button type="button" class="refresh-captcha" onclick="recargarCaptcha()" title="Actualizar captcha">&#x21bb;</button>
        </div>
        <input type="text" name="captcha" id="captcha" maxlength="5" required autocomplete="off" placeholder="Ingrese el texto">
        <button type="submit">Ingresar</button>
    </form>
</div>
</body>
</html>