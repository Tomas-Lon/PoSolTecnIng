<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require(__DIR__ . '/fpdf/fpdf.php');

$factura = $_SESSION['factura'] ?? [];
if (empty($factura)) {
    echo "No hay datos de factura para descargar.";
    exit;
}

$total = array_sum(array_column($factura, 'subtotal'));

class PDF extends FPDF {
    function Header() {
        // Empresa ficticia y datos
        $this->SetFont('Arial', 'B', 14);
        $this->SetTextColor(52, 152, 219);
        $this->Cell(0, 8, utf8_decode('Soluciones Tecnológicas Industriales S.A.'), 0, 1, 'C');
        $this->SetFont('Arial', '', 9);
        $this->SetTextColor(60,60,60);
        $this->Cell(0, 6, utf8_decode('RFC: STI123456789 | Carrera Caracas #10-32'), 0, 1, 'C');
        $this->Cell(0, 6, utf8_decode('Tel: (57) 123-5678900 | contacto@soltecnind.com'), 0, 1, 'C');
        $this->Ln(2);
        $this->SetTextColor(0,0,0);
    }
}

$pdf = new PDF('P', 'mm', 'A4');
$pdf->AddPage();

// Título de factura y fecha
$pdf->SetFont('Arial', 'B', 13);
$pdf->SetTextColor(52, 152, 219);
$pdf->Cell(0, 8, utf8_decode('Factura de Compra'), 0, 1, 'C');
$pdf->SetTextColor(0,0,0);

$pdf->SetFont('Arial', '', 8);
$pdf->Cell(0, 6, 'Fecha: ' . date('d/m/Y H:i'), 0, 1, 'R');
$pdf->Ln(2);

// Tabla de productos
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetFillColor(52, 152, 219);
$pdf->SetTextColor(255,255,255);
$pdf->Cell(28, 7, 'Referencia', 1, 0, 'C', true);
$pdf->Cell(68, 7, 'Producto', 1, 0, 'C', true);
$pdf->Cell(20, 7, 'Cantidad', 1, 0, 'C', true);
$pdf->Cell(32, 7, 'Precio', 1, 0, 'C', true);
$pdf->Cell(32, 7, 'Subtotal', 1, 1, 'C', true);

$pdf->SetFont('Arial', '', 8);
$pdf->SetTextColor(0,0,0);

foreach ($factura as $item) {
    $y = $pdf->GetY();
    $x = $pdf->GetX();

    $pdf->Cell(28, 6, $item['referencia'], 1);

    // MultiCell para nombre de producto largo
    $x1 = $pdf->GetX();
    $y1 = $pdf->GetY();
    $pdf->MultiCell(68, 6, utf8_decode($item['nombre']), 1, 'L');
    $h = $pdf->GetY() - $y1;

    // Ajustar las otras celdas a la altura de MultiCell
    $pdf->SetXY($x + 28 + 68, $y);
    $pdf->Cell(20, $h, $item['cantidad'], 1, 0, 'C');
    $pdf->Cell(32, $h, '$' . number_format($item['precio'], 2), 1, 0, 'R');
    $pdf->Cell(32, $h, '$' . number_format($item['subtotal'], 2), 1, 1, 'R');
}

// Total
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetFillColor(230, 240, 250);
$pdf->Cell(148, 8, 'Total a pagar', 1, 0, 'R', true);
$pdf->Cell(32, 8, '$' . number_format($total, 2), 1, 1, 'R', true);


$pdf->Output('D', 'factura.pdf');
exit;