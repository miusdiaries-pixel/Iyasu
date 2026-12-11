<?php
// Incluir TCPDF manualmente
// ✅ RUTA CORREGIDA
require_once __DIR__ . '/../vendor/tecnickcom/tcpdf.php';

// Crear PDF de prueba
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
$pdf->AddPage();
$pdf->SetFont('helvetica', 'B', 16);
$pdf->Cell(0, 10, '¡TCPDF funciona en localhost!', 0, 1, 'C');
$pdf->Output('test_localhost.pdf', 'D');
?>