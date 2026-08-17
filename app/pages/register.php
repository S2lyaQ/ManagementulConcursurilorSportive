<?php
// Inregistrare cont nou (rol implicit: sportiv). Formular public =>
// protejat si cu captcha impotriva trimiterii automate.
$errors = [];
if (is_post_action('register')) {
    $errors = validate($_POST, [
        'nume'           => 'required|min:3|max:100',
        'email'          => 'required|email|max:190',
        'parola'         => 'required|min:8',
        'parola_confirm' => 'required',
        'club'           => 'max:100',
        'data_nasterii'  => 'date',
    ]);
    if (!captcha_verify()) {
        $errors[] = 'Răspunsul la verificarea anti-robot este greșit.';
    }
    if ($_POST['parola'] !== $_POST['parola_confirm']) {
        $errors[] = 'Parolele nu coincid.';
    }
    if (!$errors && db_select_one('users', ['email' => trim($_POST['email'])])) {
        $errors[] = 'Există deja un cont cu această adresă de email.';
    }
    if (!$errors) {
        register_user([
            'nume'          => trim($_POST['nume']),
            'email'         => trim($_POST['email']),
            'parola'        => $_POST['parola'],
            'club'          => trim($_POST['club']) ?: null,
            'data_nasterii' => $_POST['data_nasterii'] ?? '',
        ]);
        attempt_login(trim($_POST['email']), $_POST['parola']);
        set_flash('success', 'Contul a fost creat. Bine ai venit în Arena!');
        redirect('competitii');
    }
}
?>
<h1>Cont nou de sportiv</h1>
<p class="muted">Cu un cont te poți înscrie la probele competițiilor deschise și îți poți urmări rezultatele.</p>
<?= show_errors($errors) ?>
<?= form_open('register', [], 'register') ?>
    <?= form_input('nume', 'Nume complet', ['required' => true]) ?>
    <?= form_input('email', 'Adresa de email', ['type' => 'email', 'required' => true]) ?>
    <?= form_input('parola', 'Parola (minim 8 caractere)', ['type' => 'password', 'required' => true]) ?>
    <?= form_input('parola_confirm', 'Confirmă parola', ['type' => 'password', 'required' => true]) ?>
    <?= form_input('club', 'Club sportiv (opțional)') ?>
    <?= form_input('data_nasterii', 'Data nașterii (opțional)', ['type' => 'date']) ?>
    <?= captcha_field() ?>
<?= form_close('Creează contul') ?>
