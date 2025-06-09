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

$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 10, 'Factura de Compra', 0, 1, 'C');
$pdf->Ln(10);

$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(30, 10, 'Referencia', 1);
$pdf->Cell(60, 10, 'Producto', 1);
$pdf->Cell(20, 10, 'Cantidad', 1);
$pdf->Cell(30, 10, 'Precio', 1);
$pdf->Cell(30, 10, 'Subtotal', 1);
$pdf->Ln();

$pdf->SetFont('Arial', '', 12);
foreach ($factura as $item) {
    $pdf->Cell(30, 10, $item['referencia'], 1);
    $pdf->Cell(60, 10, $item['nombre'], 1);
    $pdf->Cell(20, 10, $item['cantidad'], 1);
    $pdf->Cell(30, 10, '$' . number_format($item['precio'], 2), 1);
    $pdf->Cell(30, 10, '$' . number_format($item['subtotal'], 2), 1);
    $pdf->Ln();
}

$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(140, 10, 'Total', 1);
$pdf->Cell(30, 10, '$' . number_format($total, 2), 1);
$pdf->Output('D', 'factura.pdf');
exit;