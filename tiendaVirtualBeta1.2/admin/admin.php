<?php
session_start();
if (!isset($_SESSION['cargo']) || $_SESSION['cargo'] !== 'admin') {
    exit('Acceso denegado');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Administración</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body { margin:0; font-family: 'Segoe UI', Arial, sans-serif; background: #f4f6f8; }
        .sidebar {
            width: 230px;
            background: #2980b9;
            color: #fff;
            min-height: 100vh;
            float: left;
            padding-top: 30px;
            box-shadow: 2px 0 8px rgba(44,62,80,0.07);
        }
        .sidebar h2 {
            text-align: center;
            margin-bottom: 30px;
            font-size: 1.3em;
            letter-spacing: 1px;
        }
        .sidebar .menu-link {
            display: block;
            width: 90%;
            margin: 12px auto;
            padding: 12px 18px;
            background: #3498db;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 1em;
            text-align: left;
            cursor: pointer;
            transition: background 0.2s;
            outline: none;
        }
        .sidebar .menu-link.active, .sidebar .menu-link:hover {
            background: #27ae60;
        }
        .sidebar form {
            margin-top: 40px;
            text-align: center;
        }
        .sidebar .btn {
            background: #e74c3c;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 10px 24px;
            font-size: 1em;
            cursor: pointer;
            margin-top: 10px;
        }
        .main-content {
            margin-left: 230px;
            padding: 36px 40px;
        }
        @media (max-width: 800px) {
            .sidebar { width: 100%; float: none; min-height: auto; }
            .main-content { margin-left: 0; padding: 18px; }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2><i class="fa-solid fa-user-shield"></i> Admin</h2>
        <button class="menu-link active" data-panel="gestion_productos.php"><i class="fa-solid fa-boxes-stacked"></i> Gestión de productos</button>
        <button class="menu-link" data-panel="gestion_facturas.php"><i class="fa-solid fa-file-invoice"></i> Gestión de facturas</button>
        <button class="menu-link" data-panel="admin_personas.php"><i class="fa-solid fa-users"></i> Gestión de personas</button>
        <button class="menu-link" data-panel="alta_pedido.php"><i class="fa-solid fa-plus"></i> Alta de pedido</button>
        <button class="menu-link" data-panel="gestion_pedidos.php"><i class="fa-solid fa-list"></i> Gestión de pedidos</button>
        <form action="../logout.php" method="post">
            <button type="submit" class="btn"><i class="fa-solid fa-right-from-bracket"></i> Cerrar sesión</button>
        </form>
    </div>
    <div class="main-content" id="main-content">
        <h1>Bienvenido al Panel de Administración</h1>
        <p>Selecciona una opción del menú para comenzar.</p>
    </div>
    <script src="admin_panel.js"></script>
</body>
</html>