<?php
// CRUD sporturi (doar admin).
$editId = (int)($_GET['sport_id'] ?? 0);
$sportEditat = $editId ? db_select_one('sporturi', ['id' => $editId]) : null;
$errors = [];

if (is_post_action('salveaza_sport')) {
    $errors = validate($_POST, ['nume' => 'required|min:2|max:100', 'descriere' => 'max:2000']);
    $duplicat = db_select_one('sporturi', ['nume' => trim($_POST['nume'])]);
    if (!$errors && $duplicat && (int)$duplicat['id'] !== $editId) {
        $errors[] = 'Există deja un sport cu acest nume.';
    }
    if (!$errors) {
        $data = ['nume' => trim($_POST['nume']), 'descriere' => trim($_POST['descriere']) ?: null];
        if ($sportEditat) {
            db_update('sporturi', $data, ['id' => $editId]);
            set_flash('success', 'Sportul a fost actualizat.');
        } else {
            db_insert('sporturi', $data);
            set_flash('success', 'Sportul a fost adăugat.');
        }
        redirect('admin-sporturi');
    }
}

if (is_post_action('sterge_sport')) {
    $sid = (int)($_POST['sport_id'] ?? 0);
    if (db_count('competitii', ['sport_id' => $sid]) > 0) {
        set_flash('error', 'Sportul are competiții asociate și nu poate fi șters.');
    } elseif (db_delete('sporturi', ['id' => $sid])) {
        set_flash('success', 'Sportul a fost șters.');
    } else {
        set_flash('error', 'Sportul nu există.');
    }
    redirect('admin-sporturi');
}

$sporturi = db_select('sporturi', [], ['order' => 'nume']);
foreach ($sporturi as &$s) {
    $s['nr_competitii'] = db_count('competitii', ['sport_id' => $s['id']]);
}
unset($s);
?>
<h1>Sporturi</h1>
<?php render_table($sporturi, [
    'nume'          => 'Sport',
    'descriere'     => 'Descriere',
    'nr_competitii' => 'Competiții',
    'actiuni'       => ['label' => 'Acțiuni', 'render' => fn($r) =>
        '<a class="btn btn-small btn-outline" href="' . e(url('admin-sporturi', ['sport_id' => $r['id']])) . '">Editează</a> '
        . action_button('admin-sporturi', [], 'sterge_sport', 'Șterge', 'btn btn-small btn-danger',
            'Ștergi acest sport?', ['sport_id' => (int)$r['id']])],
]); ?>

<h2><?= $sportEditat ? 'Editează sportul' : 'Adaugă un sport' ?></h2>
<?= show_errors($errors) ?>
<?= form_open('admin-sporturi', $editId ? ['sport_id' => $editId] : [], 'salveaza_sport') ?>
    <?= form_input('nume', 'Numele sportului', ['required' => true, 'value' => $sportEditat['nume'] ?? '']) ?>
    <?= form_input('descriere', 'Descriere', ['type' => 'textarea', 'rows' => 3, 'value' => $sportEditat['descriere'] ?? '']) ?>
<?= form_close($sportEditat ? 'Salvează' : 'Adaugă') ?>
