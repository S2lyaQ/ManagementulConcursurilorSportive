<?php
// Panoul sportivului: inscrierile proprii, statusul lor, rezultatele
// obtinute si retragerea (cat timp proba nu a avut loc).
$sportivId = (int)current_user()['id'];

if (is_post_action('retragere')) {
    $inscriereId = (int)($_POST['inscriere_id'] ?? 0);
    // Ownership: sportivul isi poate retrage doar propriile inscrieri.
    $inscriere = db_select_one('inscrieri', ['id' => $inscriereId, 'sportiv_id' => $sportivId]);
    $areRezultat = $inscriere && db_select_one('rezultate', ['inscriere_id' => $inscriereId]);
    if (!$inscriere) {
        set_flash('error', 'Înscrierea nu există sau nu îți aparține.');
    } elseif ($areRezultat) {
        set_flash('error', 'Nu te poți retrage: proba are deja rezultate înregistrate.');
    } else {
        db_delete('inscrieri', ['id' => $inscriereId]);
        set_flash('success', 'Te-ai retras de la probă.');
    }
    redirect('inscrierile-mele');
}

$inscrieri = inscrierile_sportivului($sportivId);
?>
<h1>Înscrierile mele</h1>
<?php render_table($inscrieri, [
    'competitie_nume' => ['label' => 'Competiție', 'render' => fn($r) =>
        '<a href="' . e(url('competitie', ['id' => $r['competitie_id']])) . '">' . e($r['competitie_nume']) . '</a>'],
    'proba_nume' => 'Probă',
    'data_ora'   => ['label' => 'Data', 'render' => fn($r) => e(format_date($r['data_ora'], true))],
    'status'     => ['label' => 'Status', 'render' => fn($r) =>
        '<span class="status status-' . e($r['status']) . '">' . e(status_label($r['status'])) . '</span>'],
    'rezultat'   => ['label' => 'Rezultat', 'render' => fn($r) =>
        $r['loc'] !== null ? 'Locul ' . e($r['loc']) . ($r['punctaj'] !== null ? ' · ' . e($r['punctaj']) . ' p' : '') : '—'],
    'actiuni'    => ['label' => 'Acțiuni', 'render' => function ($r) {
        if ($r['loc'] === null) {
            return action_button('inscrierile-mele', [], 'retragere', 'Retrage-te', 'btn btn-small btn-danger',
                'Sigur te retragi de la această probă?', ['inscriere_id' => (int)$r['id']]);
        }
        if ((int)$r['loc'] <= 3) {
            return '<a class="btn btn-small btn-outline" href="' . e(url('diploma-pdf', ['inscriere_id' => $r['id']])) . '">Diplomă PDF</a>';
        }
        return '';
    }],
], 'Nu ești înscris(ă) la nicio probă — vezi pagina Competiții pentru înscrieri deschise.'); ?>
