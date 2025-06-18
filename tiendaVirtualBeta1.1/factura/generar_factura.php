<?php
session_start();
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../fpdf/fpdf.php';
require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';
require_once __DIR__ . '/../PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Asignar vendedor aleatorio si no hay uno
if (empty($_SESSION['datos_vendedor'])) {
    $stmt = $conexion->query("SELECT nombre, correo, telefono FROM personas WHERE cargo = 'vendedor' ORDER BY RAND() LIMIT 1");
    $vendedor = $stmt->fetch(PDO::FETCH_ASSOC);
    $_SESSION['datos_vendedor'] = $vendedor ?: [];
}
$datos_vendedor = $_SESSION['datos_vendedor'] ?? [];

// Obtener el id del usuario (documento)
$id_usuario = $datos_persona['documento'] ?? null;

// Generar número de factura secuencial solo si no existe en sesión
if (!isset($_SESSION['factura_id'])) {
    $nombre_vendedor = $datos_vendedor['nombre'] ?? null;
    $stmt = $conexion->prepare("INSERT INTO facturas (nombre_vendedor, id_usuario) VALUES (?, ?)");
    $stmt->execute([$nombre_vendedor, $id_usuario]);
    $_SESSION['factura_id'] = $conexion->lastInsertId();
}
$factura_id = $_SESSION['factura_id'];

// Obtener la factura y datos de usuario/vendedor de la sesión
$factura = $_SESSION['factura'] ?? [];
$usuario = $_SESSION['usuario'] ?? '';
$cargo = $_SESSION['cargo'] ?? '';
$datos_persona = $_SESSION['datos_persona'] ?? [];

if (empty($factura)) {
    echo "No hay datos de factura.";
    exit;
}

$total = array_sum(array_column($factura, 'subtotal'));

class PDF extends FPDF {
    function Header() {
        $this->SetFont('Arial', 'B', 15);
        $this->SetTextColor(40, 60, 120);
        $this->Cell(0, 10, utf8_decode('Soluciones Tecnológicas Industriales S.A.'), 0, 1, 'C');
        $this->SetFont('Arial', '', 10);
        $this->SetTextColor(60,60,60);
        $this->Cell(0, 6, utf8_decode('RFC: STI123456789 | Carrera Caracas #10-32'), 0, 1, 'C');
        $this->Cell(0, 6, utf8_decode('Tel: (57) 123-5678900 | contacto@soltecnind.com'), 0, 1, 'C');
        $this->Ln(2);
        $this->SetDrawColor(40, 60, 120);
        $this->SetLineWidth(0.8);
        $this->Line(10, $this->GetY(), 200, $this->GetY());
        $this->Ln(4);
        $this->SetTextColor(0,0,0);
    }
    function Footer() {
        $this->SetY(-18);
        $this->SetFont('Arial', 'I', 8);
        $this->SetTextColor(120,120,120);
        $this->Cell(0, 8, utf8_decode('Gracias por su compra - STI S.A. | Página ') . $this->PageNo(), 0, 0, 'C');
    }
}

$pdf = new PDF('P', 'mm', 'A4');
$pdf->AddPage();

// Título de factura, fecha y número único
$pdf->SetFont('Arial', 'B', 13);
$pdf->SetTextColor(40, 60, 120);
$pdf->Cell(0, 10, utf8_decode('Factura de Compra'), 0, 1, 'C');
$pdf->SetTextColor(0,0,0);

$pdf->SetFont('Arial', '', 9);
$pdf->Cell(0, 6, 'Fecha: ' . date('d/m/Y H:i'), 0, 1, 'R');
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetTextColor(40, 60, 120);
$pdf->Cell(0, 8, 'Factura Numero: ' . $factura_id, 0, 1, 'R');
$pdf->SetTextColor(0,0,0);
$pdf->Ln(2);

// Información del comprador
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(230, 240, 255);
$pdf->Cell(0, 7, utf8_decode('Información del Comprador'), 0, 1, 'L', true);
$pdf->SetFont('Arial', '', 9);
$pdf->SetFillColor(255,255,255);
if (!empty($datos_persona)) {
    $pdf->Cell(0, 5, 'Nombre: ' . utf8_decode($datos_persona['nombre'] ?? ''), 0, 1, 'L');
    $pdf->Cell(0, 5, 'Documento: ' . utf8_decode($datos_persona['documento'] ?? ''), 0, 1, 'L');
    $pdf->Cell(0, 5, 'Correo: ' . utf8_decode($datos_persona['correo'] ?? ''), 0, 1, 'L');
    $pdf->Cell(0, 5, 'Telefono: ' . utf8_decode($datos_persona['telefono'] ?? ''), 0, 1, 'L');
    $pdf->MultiCell(0, 5, 'Direccion: ' . utf8_decode(str_replace("\n", ", ", $datos_persona['direccion'] ?? '')), 0, 'L');
} else {
    $pdf->Cell(0, 5, 'Usuario: ' . utf8_decode($usuario), 0, 1, 'L');
}
$pdf->Ln(2);

// Información del vendedor
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(230, 240, 255);
$pdf->Cell(0, 7, utf8_decode('Información del Vendedor'), 0, 1, 'L', true);
$pdf->SetFont('Arial', '', 9);
$pdf->SetFillColor(255,255,255);
if (!empty($datos_vendedor)) {
    $pdf->Cell(0, 5, 'Nombre: ' . utf8_decode($datos_vendedor['nombre'] ?? ''), 0, 1, 'L');
    $pdf->Cell(0, 5, 'Correo: ' . utf8_decode($datos_vendedor['correo'] ?? ''), 0, 1, 'L');
    $pdf->Cell(0, 5, 'Telefono: ' . utf8_decode($datos_vendedor['telefono'] ?? ''), 0, 1, 'L');
} else {
    $pdf->Cell(0, 5, 'No asignado.', 0, 1, 'L');
}
$pdf->Ln(4);

// Tabla de productos
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetFillColor(40, 60, 120);
$pdf->SetTextColor(255,255,255);
$pdf->Cell(28, 8, 'Referencia', 1, 0, 'C', true);
$pdf->Cell(68, 8, 'Producto', 1, 0, 'C', true);
$pdf->Cell(20, 8, 'Cantidad', 1, 0, 'C', true);
$pdf->Cell(32, 8, 'Precio', 1, 0, 'C', true);
$pdf->Cell(32, 8, 'Subtotal', 1, 1, 'C', true);

$pdf->SetFont('Arial', '', 9);
$pdf->SetTextColor(0,0,0);

foreach ($factura as $item) {
    $y = $pdf->GetY();
    $x = $pdf->GetX();

    $pdf->Cell(28, 8, $item['referencia'], 1);

    // MultiCell para nombre de producto largo
    $x1 = $pdf->GetX();
    $y1 = $pdf->GetY();
    $pdf->MultiCell(68, 8, utf8_decode($item['nombre']), 1, 'L');
    $h = $pdf->GetY() - $y1;

    // Ajustar las otras celdas a la altura de MultiCell
    $pdf->SetXY($x + 28 + 68, $y);
    $pdf->Cell(20, $h, $item['cantidad'], 1, 0, 'C');
    $pdf->Cell(32, $h, '$' . number_format($item['precio'], 2), 1, 0, 'R');
    $pdf->Cell(32, $h, '$' . number_format($item['subtotal'], 2), 1, 1, 'R');
}

// Total
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(230, 240, 255);
$pdf->Cell(148, 10, 'Total a pagar', 1, 0, 'R', true);
$pdf->Cell(32, 10, '$' . number_format($total, 2), 1, 1, 'R', true);

$pdf->Ln(8);
$pdf->SetFont('Arial', 'I', 9);
$pdf->SetTextColor(80,80,80);
$pdf->MultiCell(0, 6, utf8_decode("Esta factura es un documento generado electrónicamente. Si tiene dudas o requiere soporte, comuníquese con nuestro equipo de atención al cliente.\n\n¡Gracias por confiar en Soluciones Tecnológicas Industriales S.A.!"), 0, 'C');

// --- ACCIÓN SEGÚN PARÁMETRO ---
$accion = $_GET['accion'] ?? 'descargar';

if ($accion === 'correo') {
    // Enviar por correo
    $pdfdoc = $pdf->Output('S');

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'tomaslondonomuriel123@gmail.com';
        $mail->Password = 'bkpm ddzq mlpz tpyl'; 
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('tomaslondonomuriel123@gmail.com', 'Tienda Virtual');
        $mail->addAddress($datos_persona['correo'], $datos_persona['nombre']);

        $mail->Subject = 'Factura de tu compra';
        $mail->Body = 'Adjuntamos la factura de tu compra. ¡Gracias por confiar en nosotros!';
        $mail->addStringAttachment($pdfdoc, 'factura.pdf');

        $mail->send();
        echo json_encode(['ok' => true]);
    } catch (Exception $e) {
        echo json_encode(['ok' => false, 'error' => $mail->ErrorInfo]);
    }
    exit;
} else {
    // Descargar PDF
    $pdf->Output();
    exit;
}