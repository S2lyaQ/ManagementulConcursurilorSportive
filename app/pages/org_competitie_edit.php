<?php
// Creare/editare competitie (formular unic pentru ambele operatii).
$id = (int)($_GET['id'] ?? 0);
$competitie = $id ? db_select_one('competitii', ['id' => $id]) : null;
if ($id && (!$competitie || !poate_administra_competitia($competitie))) {
    set_flash('error', 'Competiția nu există sau nu o poți administra.');
    redirect('org-competitii');
}

$sporturi = array_column(db_select('sporturi', [], ['order' => 'nume']), 'nume', 'id');
$statusuri = ['draft' => 'Ciornă', 'deschisa' => 'Înscrieri deschise', 'in_desfasurare' => 'În desfășurare', 'incheiata' => 'Încheiată'];
$errors = [];

if (is_post_action('salveaza')) {
    $errors = validate($_POST, [
        'nume'               => 'required|min:3|max:190',
        'sport_id'           => 'required|numeric',
        'locatie'            => 'required|min:3|max:190',
        'data_start'         => 'required|date',
        'data_sfarsit'       => 'required|date',
        'deadline_inscriere' => 'required|date',
        'status'             => 'required|in:draft,deschisa,in_desfasurare,incheiata',
        'descriere'          => 'max:5000',
    ]);
    // Whitelisting suplimentar (anti Form Spoofing): sportul trebuie sa existe.
    if (!$errors && !isset($sporturi[(int)$_POST['sport_id']])) {
        $errors[] = 'Sportul selectat nu există.';
    }
    if (!$errors && strtotime($_POST['data_sfarsit']) < strtotime($_POST['data_start'])) {
        $errors[] = 'Data de sfârșit nu poate fi înaintea datei de start.';
    }
    if (!$errors) {
        $data = [
            'nume'               => trim($_POST['nume']),
            'sport_id'           => (int)$_POST['sport_id'],
            'locatie'            => trim($_POST['locatie']),
            'data_start'         => $_POST['data_start'],
            'data_sfarsit'       => $_POST['data_sfarsit'],
            'deadline_inscriere' => $_POST['deadline_inscriere'],
            'status'             => $_POST['status'],
            'descriere'          => trim($_POST['descriere']) ?: null,
        ];
        if ($competitie) {
            db_update('competitii', $data, ['id' => $id]);
            set_flash('success', 'Competiția a fost actualizată.');
        } else {
            $data['organizator_id'] = (int)current_user()['id'];
            $id = db_insert('competitii', $data);
            set_flash('success', 'Competiția a fost creată. Adaugă-i probele!');
            redirect('org-probe', ['competitie_id' => $id]);
        }
        redirect('org-competitii');
    }
}
?>
<h1><?= $competitie ? 'Editează competiția' : 'Competiție nouă' ?></h1>
<?= show_errors($errors) ?>
<?= form_open('org-competitie', $id ? ['id' => $id] : [], 'salveaza') ?>
    <?= form_input('nume', 'Numele competiției', ['required' => true, 'value' => $competitie['nume'] ?? '']) ?>
    <?= form_select('sport_id', 'Sport', $sporturi, ['required' => true, 'value' => $competitie['sport_id'] ?? '', 'empty' => 'Alege sportul…']) ?>
    <?= form_input('locatie', 'Locație', ['required' => true, 'value' => $competitie['locatie'] ?? '']) ?>
    <?= form_input('data_start', 'Data de start', ['type' => 'date', 'required' => true, 'value' => $competitie['data_start'] ?? '']) ?>
    <?= form_input('data_sfarsit', 'Data de sfârșit', ['type' => 'date', 'required' => true, 'value' => $competitie['data_sfarsit'] ?? '']) ?>
    <?= form_input('deadline_inscriere', 'Termen limită de înscriere', ['type' => 'date', 'required' => true, 'value' => $competitie['deadline_inscriere'] ?? '']) ?>
    <?= form_select('status', 'Status', $statusuri, ['required' => true, 'value' => $competitie['status'] ?? 'draft']) ?>
    <?= form_input('descriere', 'Descriere', ['type' => 'textarea', 'value' => $competitie['descriere'] ?? '']) ?>
<?= form_close($competitie ? 'Salvează modificările' : 'Creează competiția') ?>
