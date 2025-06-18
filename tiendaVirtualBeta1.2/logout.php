<?php
// Al inicio del archivo
session_start();
if (!isset($_SESSION['cargo']) || $_SESSION['cargo'] !== 'repartidor') {
    header("Location: login.php");
    exit();
}
if (isset($_SESSION['cargo']) && $_SESSION['cargo'] === 'admin') {
    // Mostrar opciones de administración
    echo '<a href="admin/admin_personasphp">Administrar personas</a>';
}
session_unset();
session_destroy();
header("Location: usuario/login.html");
exit();
