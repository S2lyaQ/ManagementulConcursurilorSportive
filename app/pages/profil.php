<?php
// Profilul utilizatorului curent: actualizare date si schimbare parola.
$user = current_user();
$errors = [];

if (is_post_action('update_profil')) {
    $errors = validate($_POST, [
        'nume'          => 'required|min:3|max:100',
        'club'          => 'max:100',
        'data_nasterii' => 'date',
    ]);
    if (!$errors) {
        db_update('users', [
            'nume'          => trim($_POST['nume']),
            'club'          => trim($_POST['club']) ?: null,
            'data_nasterii' => $_POST['data_nasterii'] ?: null,
        ], ['id' => $user['id']]);
        set_flash('success', 'Profilul a fost actualizat.');
        redirect('profil');
    }
}

if (is_post_action('schimba_parola')) {
    $errors = validate($_POST, [
        'parola_actuala' => 'required',
        'parola_noua'    => 'required|min:8',
    ]);
    if (!$errors && !password_verify($_POST['parola_actuala'], $user['parola_hash'])) {
        $errors[] = 'Parola actuală nu este corectă.';
    }
    if (!$errors) {
        db_update('users', ['parola_hash' => password_hash($_POST['parola_noua'], PASSWORD_DEFAULT)], ['id' => $user['id']]);
        set_flash('success', 'Parola a fost schimbată.');
        redirect('profil');
    }
}
?>
<h1>Profilul meu</h1>
<p class="meta">Cont: <?= e($user['email']) ?> · Rol: <?= e(role_label($user['rol'])) ?>
    · Membru din <?= e(format_date($user['created_at'])) ?></p>
<?= show_errors($errors) ?>

<h2>Date personale</h2>
<?= form_open('profil', [], 'update_profil') ?>
    <?= form_input('nume', 'Nume complet', ['required' => true, 'value' => $user['nume']]) ?>
    <?= form_input('club', 'Club sportiv', ['value' => $user['club'] ?? '']) ?>
    <?= form_input('data_nasterii', 'Data nașterii', ['type' => 'date', 'value' => $user['data_nasterii'] ?? '']) ?>
<?= form_close('Salvează profilul') ?>

<h2>Schimbă parola</h2>
<?= form_open('profil', [], 'schimba_parola') ?>
    <?= form_input('parola_actuala', 'Parola actuală', ['type' => 'password', 'required' => true]) ?>
    <?= form_input('parola_noua', 'Parola nouă (minim 8 caractere)', ['type' => 'password', 'required' => true]) ?>
<?= form_close('Schimbă parola') ?>
