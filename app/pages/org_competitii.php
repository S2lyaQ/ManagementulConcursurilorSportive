<?php
// Panoul organizatorului: competitiile proprii (adminul le vede pe toate).
if (is_post_action('sterge_competitie')) {
    $cid = (int)($_POST['competitie_id'] ?? 0);
    $competitie = $cid ? db_select_one('competitii', ['id' => $cid]) : null;
    if (!$competitie || !poate_administra_competitia($competitie)) {
        set_flash('error', 'Competiția nu există sau nu o poți administra.');
    } else {
        db_delete('competitii', ['id' => $cid]); // probele/inscrierile cad in cascada
        set_flash('success', 'Competiția „' . $competitie['nume'] . '” a fost ștearsă.');
    }
    redirect('org-competitii');
}

$competitii = competitiile_organizatorului((int)current_user()['id']);
?>
<h1>Competițiile mele</h1>
<p><a class="btn btn-primary" href="<?= e(url('org-competitie')) ?>">+ Competiție nouă</a>
   <a class="btn btn-outline" href="<?= e(url('import')) ?>">Import probe din CSV</a></p>
<?php render_table($competitii, [
    'nume'   => ['label' => 'Competiție', 'render' => fn($r) =>
        '<a href="' . e(url('competitie', ['id' => $r['id']])) . '">' . e($r['nume']) . '</a>'],
    'perioada' => ['label' => 'Perioada', 'render' => fn($r) =>
        e(format_date($r['data_start']) . '–' . format_date($r['data_sfarsit']))],
    'status' => ['label' => 'Status', 'render' => fn($r) =>
        '<span class="status status-' . e($r['status']) . '">' . e(status_label($r['status'])) . '</span>'],
    'nr_probe'     => 'Probe',
    'nr_inscrieri' => 'Înscrieri',
    'actiuni' => ['label' => 'Acțiuni', 'render' => fn($r) =>
        '<a class="btn btn-small btn-outline" href="' . e(url('org-competitie', ['id' => $r['id']])) . '">Editează</a> '
        . '<a class="btn btn-small btn-outline" href="' . e(url('org-probe', ['competitie_id' => $r['id']])) . '">Probe</a> '
        . '<a class="btn btn-small btn-outline" href="' . e(url('export', ['tip' => 'inscrieri', 'competitie_id' => $r['id'], 'format' => 'xlsx'])) . '">Export</a> '
        . action_button('org-competitii', [], 'sterge_competitie', 'Șterge', 'btn btn-small btn-danger',
            'Ștergi competiția și toate probele/înscrierile ei?', ['competitie_id' => (int)$r['id']])],
], 'Nu ai creat încă nicio competiție.'); ?>
