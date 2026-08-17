<?php
// Rapoarte PDF generate cu tFPDF (FPDF cu suport UTF-8, deci diacritice
// romanesti corecte). Layout-ul comun (antet/subsol) este definit o data.

class ArenaPdf extends tFPDF
{
    public string $titluRaport = '';

    public function Header(): void
    {
        $this->SetFont('DejaVu', '', 9);
        $this->SetTextColor(120, 120, 120);
        $this->Cell(0, 6, 'Arena — Managementul concursurilor sportive', 0, 1, 'L');
        if ($this->titluRaport !== '') {
            $this->SetFont('DejaVu', 'B', 15);
            $this->SetTextColor(20, 20, 20);
            $this->Cell(0, 10, $this->titluRaport, 0, 1, 'C');
        }
        $this->Ln(2);
    }

    public function Footer(): void
    {
        $this->SetY(-15);
        $this->SetFont('DejaVu', '', 8);
        $this->SetTextColor(120, 120, 120);
        $this->Cell(0, 10, 'Generat la ' . date('d.m.Y H:i') . ' — pagina ' . $this->PageNo(), 0, 0, 'C');
    }

    public function tabel(array $header, array $rows, array $widths): void
    {
        $this->SetFont('DejaVu', 'B', 10);
        $this->SetFillColor(235, 240, 250);
        foreach ($header as $i => $col) {
            $this->Cell($widths[$i], 8, $col, 1, 0, 'L', true);
        }
        $this->Ln();
        $this->SetFont('DejaVu', '', 10);
        foreach ($rows as $row) {
            foreach (array_values($row) as $i => $cell) {
                $this->Cell($widths[$i], 7, (string)$cell, 1);
            }
            $this->Ln();
        }
    }
}

function pdf_nou(string $titlu, string $orientare = 'P'): ArenaPdf
{
    $pdf = new ArenaPdf($orientare, 'mm', 'A4');
    $pdf->AddFont('DejaVu', '', 'DejaVuSansCondensed.ttf', true);
    $pdf->AddFont('DejaVu', 'B', 'DejaVuSansCondensed-Bold.ttf', true);
    $pdf->titluRaport = $titlu;
    $pdf->AddPage();
    return $pdf;
}

function pdf_send(ArenaPdf $pdf, string $filename): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    $pdf->Output('D', $filename);
    exit;
}
