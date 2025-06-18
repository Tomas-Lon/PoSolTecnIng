<?php
// Ejemplo para admin.php
if (!isset($_SESSION['cargo']) || $_SESSION['cargo'] !== 'admin') {
    header("Location: ../acceso_denegado.php");
    exit();
}