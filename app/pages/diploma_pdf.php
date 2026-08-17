<?php
// Diploma PDF pentru un sportiv clasat pe podium. Acces: sportivul insusi
// sau organizatorul/adminul competitiei respective.
require APP_ROOT . '/lib/pdf.php';

$iid = (int)($_GET['inscriere_id'] ?? 0);
$date = $iid ? db_query_one(
    "SELECT r.loc, r.punctaj, r.valoare, u.id AS sportiv_id, u.nume AS sportiv, u.club,
            p.nume AS proba_nume, p.categorie, c.id AS competitie_id, c.nume AS competitie_nume,
            c.locatie, c.data_start, c.organizator_id, s.nume AS sport_nume
     FROM rezultate r
     JOIN inscrieri i ON i.id = r.inscriere_id
     JOIN users u ON u.id = i.sportiv_id
     JOIN probe p ON p.id = i.proba_id
     JOIN competitii c ON c.id = p.competitie_id
     JOIN sporturi s ON s.id = c.sport_id
     WHERE r.inscriere_id = :iid", [':iid' => $iid]
) : null;

$esteProprietar = $date && (int)$date['sportiv_id'] === (int)current_user()['id'];
$esteOrganizator = $date && poate_administra_competitia(['organizator_id' => $date['organizator_id']]);
if (!$date || (int)$date['loc'] > 3 || (!$esteProprietar && !$esteOrganizator)) {
    set_flash('error', 'Diploma nu este disponibilă pentru această înscriere.');
    redirect('inscrierile-mele');
}

$titluri = [1 => 'LOCUL I', 2 => 'LOCUL AL II-LEA', 3 => 'LOCUL AL III-LEA'];

$pdf = pdf_nou('', 'L');
// Chenar decorativ dublu
$pdf->SetDrawColor(29, 78, 216);
$pdf->SetLineWidth(1.2);
$pdf->Rect(8, 8, 281, 194);
$pdf->SetLineWidth(0.3);
$pdf->Rect(11, 11, 275, 188);

$pdf->SetY(38);
$pdf->SetFont('DejaVu', '', 14);
$pdf->SetTextColor(100, 100, 100);
$pdf->Cell(0, 8, 'Arena — Managementul concursurilor sportive', 0, 1, 'C');

$pdf->SetFont('DejaVu', 'B', 34);
$pdf->SetTextColor(29, 78, 216);
$pdf->Cell(0, 22, 'DIPLOMĂ', 0, 1, 'C');

$pdf->SetFont('DejaVu', 'B', 18);
$pdf->SetTextColor(180, 130, 10);
$pdf->Cell(0, 12, $titluri[(int)$date['loc']], 0, 1, 'C');

$pdf->SetFont('DejaVu', '', 13);
$pdf->SetTextColor(40, 40, 40);
$pdf->Ln(6);
$pdf->Cell(0, 8, 'Se acordă sportivului', 0, 1, 'C');
$pdf->SetFont('DejaVu', 'B', 22);
$pdf->Cell(0, 14, $date['sportiv'] . ($date['club'] ? ' (' . $date['club'] . ')' : ''), 0, 1, 'C');

$pdf->SetFont('DejaVu', '', 13);
$pdf->Cell(0, 8, 'pentru rezultatul obținut la proba „' . $date['proba_nume'] . '”'
    . ($date['categorie'] ? ', categoria ' . $date['categorie'] : ''), 0, 1, 'C');
$pdf->Cell(0, 8, 'din cadrul competiției „' . $date['competitie_nume'] . '” (' . $date['sport_nume'] . ')', 0, 1, 'C');
$pdf->Cell(0, 8, $date['locatie'] . ', ' . format_date($date['data_start'])
    . ($date['valoare'] ? ' — rezultat: ' . $date['valoare'] : '')
    . ($date['punctaj'] !== null ? ' — punctaj: ' . $date['punctaj'] : ''), 0, 1, 'C');

pdf_send($pdf, 'diploma-' . $iid . '.pdf');
