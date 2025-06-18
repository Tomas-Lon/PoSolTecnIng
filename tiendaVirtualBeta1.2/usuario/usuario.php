<?php

session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.html");
    exit();
}
if (!isset($_SESSION['cargo']) || $_SESSION['cargo'] !== 'usuario') {
    header("Location: ../index.php");
    exit();
}
$nombre = $_SESSION['datos_persona']['nombre'] ?? $_SESSION['usuario'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Usuario</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #f4f6f8;
            margin: 0;
            padding: 0;
            color: #2c3e50;
        }
        .sidebar {
            float: left;
            width: 230px;
            min-height: 100vh;
            background: #eaf6fb;
            box-shadow: 2px 0 8px rgba(44,62,80,0.04);
            padding: 0 0 40px 0;
        }
        .sidebar h2 {
            text-align: center;
            color: #2980b9;
            margin: 32px 0 24px 0;
            font-size: 1.4em;
            letter-spacing: 1px;
        }
        .menu-link {
            display: flex;
            align-items: center;
            width: 90%;
            margin: 0 auto 12px auto;
            padding: 12px 18px;
            background: #eaf6fb;
            border: none;
            color: #2980b9;
            font-size: 17px;
            cursor: pointer;
            border-radius: 8px;
            text-align: left;
            transition: background 0.2s, color 0.2s;
            gap: 12px;
        }
        .menu-link.active, .menu-link:hover {
            background: #d0eafc;
            color: #217dbb;
            font-weight: 600;
        }
        .main-content {
            margin-left: 230px;
            padding: 0;
            min-height: 100vh;
            background: #f4f6f8;
        }
        .header {
            background: #2980b9;
            color: #fff;
            padding: 24px 40px 18px 40px;
            border-bottom-left-radius: 24px;
            box-shadow: 0 2px 8px rgba(44,62,80,0.06);
        }
        .header h1 {
            margin: 0 0 8px 0;
            font-size: 2em;
            font-weight: 700;
            letter-spacing: 1px;
        }
        .bienvenida {
            margin: 0 0 24px 0;
            font-size: 1.1em;
            color: #eaf6fb;
        }
        #contenido-compra {
            padding: 36px 40px 40px 40px;
            min-height: 500px;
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
        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(44,62,80,0.04);
        }
        th, td {
            padding: 12px 10px;
            border-bottom: 1px solid #eaf6fb;
            text-align: left;
        }
        th {
            background: #eaf6fb;
            color: #2980b9;
            font-weight: 600;
        }
        tr:last-child td {
            border-bottom: none;
        }
        button, .btn {
            background: #2980b9;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 12px 24px;
            font-size: 16px;
            cursor: pointer;
            transition: background 0.2s;
        }
        button:disabled, .btn:disabled {
            background: #b2bec3;
            cursor: not-allowed;
        }
        button:hover:not(:disabled), .btn:hover:not(:disabled) {
            background: #217dbb;
        }
        input[type="text"], input[type="email"], input[type="password"], input[type="date"], select {
            width: 100%;
            padding: 10px;
            margin-bottom: 18px;
            border: 1px solid #dfe6e9;
            border-radius: 6px;
            font-size: 15px;
            background: #f8fafb;
            transition: border-color 0.2s;
        }
        input:focus, select:focus {
            border-color: #2980b9;
            outline: none;
        }
        .readonly {
            background: #eaf6fb;
            color: #888;
        }
        @media (max-width: 900px) {
            .sidebar { width: 100%; float: none; min-height: unset; box-shadow: none; }
            .main-content { margin-left: 0; }
            .header, #contenido-compra { padding: 18px 8vw; }
        }
    </style>
</head>
<body>
<div class="sidebar">
    <h2>Menú</h2>
    <button class="menu-link active" data-panel="nueva_compra.php"><i class="fa-solid fa-cart-plus"></i> Nueva compra</button>
    <button class="menu-link" data-panel="historial_pedidos.php"><i class="fa-solid fa-box-archive"></i> Historial de pedidos</button>
    <button class="menu-link" data-panel="personalizar_cuenta.php"><i class="fa-solid fa-user-gear"></i> Personalizar cuenta</button>
    <button class="menu-link" data-panel="soporte.php"><i class="fa-solid fa-headset"></i> Soporte y ayuda</button>
    <form action="../logout.php" method="post" style="margin-top:32px; text-align:center;">
        <button type="submit" class="btn" style="width:80%; background:#e74c3c; color:#fff;">
            <i class="fa-solid fa-right-from-bracket"></i> Cerrar sesión
        </button>
    </form>
</div>
<div class="main-content">
    <div class="header">
        <h1>Panel de Usuario</h1>
        <div class="bienvenida">
            ¡Bienvenido, <?= htmlspecialchars($nombre) ?>!<br>
            Desde este panel puedes gestionar tu cuenta, ver tus pedidos, realizar nuevas compras y contactar soporte.
        </div>
    </div>
    <div id="contenido-compra"></div>
</div>
<script src="paneles.js"></script>
<script>
function actualizarResumenCantidad() {
    const resumenCantidad = document.getElementById('resumenCantidad');
    let pedido = [];
    try {
        pedido = JSON.parse(sessionStorage.getItem('pedido')) || [];
    } catch(e) {
        pedido = [];
    }
    const cantidadArticulos = pedido.reduce((acc, item) => acc + item.cantidad, 0);
    if (resumenCantidad) {
        resumenCantidad.textContent = `Cantidad de artículos: ${cantidadArticulos}`;
    }
}
// Inicializa el resumen al cargar la página
document.addEventListener('DOMContentLoaded', actualizarResumenCantidad);
// Permite que paneles.js la use globalmente
window.actualizarResumenCantidad = actualizarResumenCantidad;
</script>
</body>
</html>