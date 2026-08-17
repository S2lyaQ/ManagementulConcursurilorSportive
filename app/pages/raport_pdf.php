<?php
// Raport PDF public: clasamentele unei competitii incheiate.
require APP_ROOT . '/lib/pdf.php';

$id = (int)($_GET['id'] ?? 0);
$competitie = $id ? competitie_detalii($id) : null;
if (!$competitie || $competitie['status'] === 'draft') {
    set_flash('error', 'Competiția nu există.');
    redirect('competitii');
}

$pdf = pdf_nou('Clasament — ' . $competitie['nume']);
$pdf->SetFont('DejaVu', '', 10);
$pdf->Cell(0, 6, $competitie['sport_nume'] . ' · ' . $competitie['locatie'] . ' · '
    . format_date($competitie['data_start']) . '–' . format_date($competitie['data_sfarsit']), 0, 1, 'C');
$pdf->Ln(4);

$areRezultate = false;
foreach (probe_cu_statistici($id) as $proba) {
    $clasament = clasament_proba((int)$proba['id']);
    if (!$clasament) {
        continue;
    }
    $areRezultate = true;
    $pdf->SetFont('DejaVu', 'B', 12);
    $pdf->Cell(0, 9, $proba['nume'] . ($proba['categorie'] ? ' — ' . $proba['categorie'] : ''), 0, 1);
    $rows = array_map(fn($r) => [
        $r['loc'], $r['sportiv'], $r['club'] ?: '—',
        $r['punctaj'] !== null ? $r['punctaj'] : '—', $r['valoare'] ?: '—',
    ], $clasament);
    $pdf->tabel(['Loc', 'Sportiv', 'Club', 'Punctaj', 'Rezultat'], $rows, [15, 70, 45, 25, 35]);
    $pdf->Ln(6);
}

if (!$areRezultate) {
    $pdf->SetFont('DejaVu', '', 11);
    $pdf->Cell(0, 8, 'Competiția nu are încă rezultate înregistrate.', 0, 1, 'C');
}

pdf_send($pdf, 'clasament-' . $id . '.pdf');
