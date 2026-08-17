<?php
// Autentificare. Cererea POST trece prin poarta CSRF + metoda HTTP.
$errors = [];
if (is_post_action('login')) {
    $errors = validate($_POST, [
        'email'  => 'required|email',
        'parola' => 'required',
    ]);
    if (!$errors) {
        if (attempt_login(trim($_POST['email']), $_POST['parola'])) {
            set_flash('success', 'Bine ai revenit, ' . current_user()['nume'] . '!');
            redirect(has_role('organizator', 'admin') ? 'org-competitii' : 'home');
        }
        // Mesaj generic: nu dezvaluim daca emailul exista (user enumeration).
        $errors[] = 'Email sau parolă incorecte.';
    }
}
?>
<h1>Autentificare</h1>
<?= show_errors($errors) ?>
<?= form_open('login', [], 'login') ?>
    <?= form_input('email', 'Adresa de email', ['type' => 'email', 'required' => true]) ?>
    <?= form_input('parola', 'Parola', ['type' => 'password', 'required' => true]) ?>
<?= form_close('Intră în cont') ?>
<p class="muted">Nu ai cont? <a href="<?= e(url('register')) ?>">Înregistrează-te ca sportiv</a>.</p>
