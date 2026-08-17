<?php
// Export de date in XLSX sau CSV. Ruta "raw" (trimite fisier, nu HTML).
// Fiecare tip de export isi verifica dreptul de acces (ownership).
require APP_ROOT . '/lib/xlsx.php';

$tip = $_GET['tip'] ?? '';
$format = ($_GET['format'] ?? 'xlsx') === 'csv' ? 'csv' : 'xlsx';
$send = $format === 'csv' ? 'csv_send' : 'xlsx_send';

if ($tip === 'inscrieri') {
    $cid = (int)($_GET['competitie_id'] ?? 0);
    $competitie = $cid ? db_select_one('competitii', ['id' => $cid]) : null;
    if (!$competitie || !poate_administra_competitia($competitie)) {
        set_flash('error', 'Nu poți exporta datele acestei competiții.');
        redirect('org-competitii');
    }
    $rows = db_query(
        "SELECT p.nume AS proba, u.nume AS sportiv, u.email, IFNULL(u.club, '') AS club,
                i.status, i.data_inscriere
         FROM inscrieri i
         JOIN probe p ON p.id = i.proba_id
         JOIN users u ON u.id = i.sportiv_id
         WHERE p.competitie_id = :cid ORDER BY p.data_ora, u.nume", [':cid' => $cid]
    );
    $send('inscrieri-competitia-' . $cid . '.' . $format,
        ['Probă', 'Sportiv', 'Email', 'Club', 'Status', 'Data înscrierii'], $rows);
}

if ($tip === 'rezultate') {
    $pid = (int)($_GET['proba_id'] ?? 0);
    $proba = $pid ? db_select_one('probe', ['id' => $pid]) : null;
    $competitie = $proba ? db_select_one('competitii', ['id' => $proba['competitie_id']]) : null;
    if (!$competitie || !poate_administra_competitia($competitie)) {
        set_flash('error', 'Nu poți exporta datele acestei probe.');
        redirect('org-competitii');
    }
    $rows = db_query(
        "SELECT r.loc, u.nume AS sportiv, IFNULL(u.club, '') AS club,
                IFNULL(r.punctaj, '') AS punctaj, IFNULL(r.valoare, '') AS valoare, IFNULL(r.observatii, '') AS obs
         FROM rezultate r
         JOIN inscrieri i ON i.id = r.inscriere_id
         JOIN users u ON u.id = i.sportiv_id
         WHERE i.proba_id = :pid ORDER BY r.loc", [':pid' => $pid]
    );
    $send('rezultate-proba-' . $pid . '.' . $format,
        ['Loc', 'Sportiv', 'Club', 'Punctaj', 'Rezultat', 'Observații'], $rows);
}

if ($tip === 'statistici') {
    require_role('admin');
    $rows = statistici_participare();
    $send('statistici-participare.' . $format, ['Sport', 'Competiții', 'Înscrieri'], $rows);
}

set_flash('error', 'Tip de export necunoscut.');
redirect('home');
