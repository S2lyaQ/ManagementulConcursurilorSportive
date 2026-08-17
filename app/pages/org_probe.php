<?php
// Administrarea probelor unei competitii: adaugare, editare, stergere.
$competitieId = (int)($_GET['competitie_id'] ?? 0);
$competitie = $competitieId ? db_select_one('competitii', ['id' => $competitieId]) : null;
if (!$competitie || !poate_administra_competitia($competitie)) {
    set_flash('error', 'Competiția nu există sau nu o poți administra.');
    redirect('org-competitii');
}

$editId = (int)($_GET['proba_id'] ?? 0);
// Proba editata trebuie sa apartina competitiei din URL (ownership).
$probaEditata = $editId ? db_select_one('probe', ['id' => $editId, 'competitie_id' => $competitieId]) : null;
$errors = [];

if (is_post_action('salveaza_proba')) {
    $errors = validate($_POST, [
        'nume'           => 'required|min:2|max:190',
        'categorie'      => 'max:100',
        'data_ora'       => 'required|date',
        'capacitate_max' => 'required|numeric',
    ]);
    if (!$errors && ((int)$_POST['capacitate_max'] < 1 || (int)$_POST['capacitate_max'] > 10000)) {
        $errors[] = 'Capacitatea trebuie să fie între 1 și 10000.';
    }
    if (!$errors) {
        $data = [
            'nume'           => trim($_POST['nume']),
            'categorie'      => trim($_POST['categorie']) ?: null,
            'data_ora'       => date('Y-m-d H:i:s', strtotime($_POST['data_ora'])),
            'capacitate_max' => (int)$_POST['capacitate_max'],
        ];
        if ($probaEditata) {
            db_update('probe', $data, ['id' => $editId]);
            set_flash('success', 'Proba a fost actualizată.');
        } else {
            $data['competitie_id'] = $competitieId;
            db_insert('probe', $data);
            set_flash('success', 'Proba a fost adăugată.');
        }
        redirect('org-probe', ['competitie_id' => $competitieId]);
    }
}

if (is_post_action('sterge_proba')) {
    $pid = (int)($_POST['proba_id'] ?? 0);
    if (db_select_one('probe', ['id' => $pid, 'competitie_id' => $competitieId])) {
        db_delete('probe', ['id' => $pid]);
        set_flash('success', 'Proba a fost ștearsă.');
    } else {
        set_flash('error', 'Proba nu aparține acestei competiții.');
    }
    redirect('org-probe', ['competitie_id' => $competitieId]);
}

$probe = probe_cu_statistici($competitieId);
?>
<h1>Probe — <?= e($competitie['nume']) ?></h1>
<p><a href="<?= e(url('org-competitii')) ?>">← Înapoi la competițiile mele</a></p>

<?php render_table($probe, [
    'nume'      => 'Probă',
    'categorie' => 'Categorie',
    'data_ora'  => ['label' => 'Data și ora', 'render' => fn($r) => e(format_date($r['data_ora'], true))],
    'locuri'    => ['label' => 'Locuri', 'render' => fn($r) => e($r['nr_inscrisi'] . '/' . $r['capacitate_max'])],
    'actiuni'   => ['label' => 'Acțiuni', 'render' => fn($r) =>
        '<a class="btn btn-small btn-outline" href="' . e(url('org-inscrieri', ['proba_id' => $r['id']])) . '">Înscrieri/Rezultate</a> '
        . '<a class="btn btn-small btn-outline" href="' . e(url('org-probe', ['competitie_id' => $r['competitie_id'], 'proba_id' => $r['id']])) . '">Editează</a> '
        . action_button('org-probe', ['competitie_id' => $r['competitie_id']], 'sterge_proba', 'Șterge', 'btn btn-small btn-danger',
            'Ștergi proba și înscrierile ei?', ['proba_id' => (int)$r['id']])],
], 'Această competiție nu are încă probe.'); ?>

<h2><?= $probaEditata ? 'Editează proba' : 'Adaugă o probă' ?></h2>
<?= show_errors($errors) ?>
<?= form_open('org-probe', array_filter(['competitie_id' => $competitieId, 'proba_id' => $editId]), 'salveaza_proba') ?>
    <?= form_input('nume', 'Numele probei', ['required' => true, 'value' => $probaEditata['nume'] ?? '']) ?>
    <?= form_input('categorie', 'Categorie (ex. Seniori M, Junioare U18)', ['value' => $probaEditata['categorie'] ?? '']) ?>
    <?= form_input('data_ora', 'Data și ora', ['type' => 'datetime-local', 'required' => true,
        'value' => $probaEditata ? date('Y-m-d\TH:i', strtotime($probaEditata['data_ora'])) : '']) ?>
    <?= form_input('capacitate_max', 'Capacitate maximă', ['type' => 'number', 'required' => true, 'min' => 1,
        'value' => $probaEditata['capacitate_max'] ?? 50]) ?>
<?= form_close($probaEditata ? 'Salvează proba' : 'Adaugă proba') ?>
