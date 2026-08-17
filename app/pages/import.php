<?php
// Import de date din CSV: probele unei competitii (nume;categorie;data_ora;capacitate).
// Completeaza cerinta de import/export alaturi de exporturile XLSX/CSV/PDF.
$competitii = competitiile_organizatorului((int)current_user()['id']);
$optiuni = array_column($competitii, 'nume', 'id');
$errors = [];
$raport = null;

if (is_post_action('import_probe')) {
    $cid = (int)($_POST['competitie_id'] ?? 0);
    $competitie = $cid ? db_select_one('competitii', ['id' => $cid]) : null;
    if (!$competitie || !poate_administra_competitia($competitie)) {
        $errors[] = 'Alege una dintre competițiile tale.';
    } elseif (empty($_FILES['fisier']['tmp_name']) || $_FILES['fisier']['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Încarcă un fișier CSV valid.';
    } else {
        $fh = fopen($_FILES['fisier']['tmp_name'], 'r');
        $importate = 0;
        $sarite = [];
        $linie = 0;
        while (($row = fgetcsv($fh, 2000, ';')) !== false) {
            $linie++;
            if ($linie === 1 && stripos($row[0] ?? '', 'nume') !== false) {
                continue; // sare peste antet
            }
            [$nume, $categorie, $dataOra, $capacitate] = array_pad($row, 4, '');
            $verificare = validate(
                ['nume' => $nume, 'data_ora' => $dataOra, 'capacitate' => $capacitate],
                ['nume' => 'required|min:2|max:190', 'data_ora' => 'required|date', 'capacitate' => 'required|numeric']
            );
            if ($verificare) {
                $sarite[] = 'Linia ' . $linie . ': ' . implode(' ', $verificare);
                continue;
            }
            db_insert('probe', [
                'competitie_id'  => $cid,
                'nume'           => trim($nume),
                'categorie'      => trim($categorie) ?: null,
                'data_ora'       => date('Y-m-d H:i:s', strtotime($dataOra)),
                'capacitate_max' => max(1, (int)$capacitate),
            ]);
            $importate++;
        }
        fclose($fh);
        $raport = ['importate' => $importate, 'sarite' => $sarite];
    }
}
?>
<h1>Import probe din CSV</h1>
<p class="muted">Format așteptat (separator „;”): <code>nume;categorie;data_ora;capacitate</code> —
    prima linie poate fi antetul. Exemplu: <code>100m sprint;Seniori M;2026-09-12 10:00;24</code></p>
<?= show_errors($errors) ?>

<?php if ($raport): ?>
    <div class="alert alert-success"><?= (int)$raport['importate'] ?> probe importate cu succes.</div>
    <?php if ($raport['sarite']): ?>
        <div class="alert alert-error"><strong>Linii sărite:</strong><ul>
            <?php foreach ($raport['sarite'] as $s): ?><li><?= e($s) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>
<?php endif; ?>

<form method="post" action="<?= e(url('import')) ?>" enctype="multipart/form-data" class="form">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="import_probe">
    <?= form_select('competitie_id', 'Competiția', $optiuni, ['required' => true, 'empty' => 'Alege competiția…']) ?>
    <label class="form-field">Fișier CSV
        <input type="file" name="fisier" accept=".csv,text/csv" required></label>
    <button type="submit" class="btn btn-primary">Importă probele</button>
</form>
