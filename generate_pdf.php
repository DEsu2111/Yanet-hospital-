<?php
require_once 'fpdf.php';

$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 10, 'Our Services', 0, 1, 'C');
$pdf->SetFont('Arial', '', 12);
$pdf->Ln(10);
$pdf->MultiCell(0, 10, "Appointments\nBook, manage, and track your medical appointments easily.");
$pdf->Ln(5);
$pdf->MultiCell(0, 10, "Video Consultations\nConsult with doctors remotely, saving time and travel.");
$pdf->Ln(5);
$pdf->MultiCell(0, 10, "Home-to-Home Delivery\nGet medications delivered directly to your home for convenience.");
$pdf->Ln(5);
$pdf->MultiCell(0, 10, "Expert Doctors\nAccess a network of professional doctors for your healthcare needs.");
$pdf->Output('D', 'services.pdf');
