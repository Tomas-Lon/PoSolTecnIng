<?php
session_start();
require_once __DIR__ . '/../conexion.php';
require_once __DIR__ . '/../fpdf/fpdf.php';
require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../PHPMailer/src/SMTP.php';
require_once __DIR__ . '/../PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// --- NUEVO: Obtener el id de la factura por GET ---
$id_factura = $_GET['id'] ?? null;
if (!$id_factura) {
    echo "No se especificó la factura.";
    exit;
}

// Buscar la factura en la base de datos
$stmt = $conexion->prepare("SELECT * FROM facturas WHERE id = ?");
$stmt->execute([$id_factura]);
$factura_db = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$factura_db) {
    echo "Factura no encontrada.";
    exit;
}

// Obtener datos del usuario (comprador)
$stmt = $conexion->prepare("SELECT * FROM personas WHERE documento = ?");
$stmt->execute([$factura_db['id_usuario']]);
$datos_persona = $stmt->fetch(PDO::FETCH_ASSOC);

// Obtener datos del vendedor
$stmt = $conexion->prepare("SELECT * FROM personas WHERE nombre = ? AND cargo = 'vendedor' LIMIT 1");
$stmt->execute([$factura_db['nombre_vendedor']]);
$datos_vendedor = $stmt->fetch(PDO::FETCH_ASSOC);

// Obtener productos de la factura (si tienes tabla de productos por factura, ajústalo aquí)
// Si no tienes, puedes obtenerlos de la sesión como fallback:
$productos = $_SESSION['factura']['productos'] ?? [];

// Si tienes una tabla de productos por factura, usa algo como:
// $stmt = $conexion->prepare("SELECT * FROM factura_productos WHERE factura_id = ?");
// $stmt->execute([$id_factura]);
// $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Campos adicionales
$comentarios = $_SESSION['factura']['comentarios'] ?? '';
$medio_pago = $_SESSION['factura']['medio_pago'] ?? '';
$fecha_entrega_aprox = $_SESSION['factura']['fecha_entrega_aprox'] ?? '';
$numero_factura = $factura_db['numero_factura'] ?? $factura_db['id'];
$total = 0;
if ($productos) {
    $total = array_sum(array_column($productos, 'subtotal'));
}

// Si no tienes productos en sesión ni en la base, muestra mensaje
if (empty($productos)) {
    echo "No hay productos asociados a esta factura.";
    exit;
}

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
$pdf->Cell(0, 6, 'Fecha: ' . date('d/m/Y H:i', strtotime($factura_db['fecha'] ?? 'now')), 0, 1, 'R');
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetTextColor(40, 60, 120);
$pdf->Cell(0, 8, 'Factura Numero: ' . $numero_factura, 0, 1, 'R');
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
    $pdf->Cell(0, 5, 'Usuario: ', 0, 1, 'L');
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
$pdf->Ln(2);

// --- NUEVA SECCIÓN: Forma de pago, comentarios y entrega estimada ---
$pdf->SetFont('Arial', 'B', 10);
$pdf->SetFillColor(230, 240, 255);
$pdf->Cell(0, 7, utf8_decode('Detalles de la entrega y pago'), 0, 1, 'L', true);
$pdf->SetFont('Arial', '', 9);
$pdf->SetFillColor(255,255,255);
$pdf->Cell(0, 5, utf8_decode('Forma de pago: ') . utf8_decode(ucfirst($medio_pago)), 0, 1, 'L');
if ($comentarios) {
    $pdf->MultiCell(0, 5, utf8_decode('Comentarios: ') . utf8_decode($comentarios), 0, 'L');
}
if ($fecha_entrega_aprox) {
    $pdf->Cell(0, 5, utf8_decode('Entrega estimada: ') . utf8_decode($fecha_entrega_aprox), 0, 1, 'L');
}
$pdf->Ln(2);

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

foreach ($productos as $item) {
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
    $total += $item['subtotal'];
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

$id_factura = $conexion->lastInsertId();
header("Location: detalle_factura.php?id=$id_factura");
exit;
?>
<a href="detalle_factura.php?id=<?= $factura['id'] ?>">Ver factura</a>