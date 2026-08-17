<?php
// Formular public de contact: captcha anti-robot, mesajul se salveaza in BD
// si se trimite pe email catre administrator.
$errors = [];
$trimis = false;
if (is_post_action('contact')) {
    $errors = validate($_POST, [
        'nume'    => 'required|min:3|max:100',
        'email'   => 'required|email|max:190',
        'subiect' => 'required|min:3|max:190',
        'mesaj'   => 'required|min:10',
    ]);
    if (!captcha_verify()) {
        $errors[] = 'Răspunsul la verificarea anti-robot este greșit.';
    }
    if (!$errors) {
        db_insert('mesaje_contact', [
            'nume'    => trim($_POST['nume']),
            'email'   => trim($_POST['email']),
            'subiect' => trim($_POST['subiect']),
            'mesaj'   => trim($_POST['mesaj']),
        ]);
        send_app_email(
            CONTACT_TO,
            'Mesaj de contact: ' . trim($_POST['subiect']),
            '<p><strong>' . e(trim($_POST['nume'])) . '</strong> (' . e(trim($_POST['email'])) . ') a scris:</p>'
            . '<p>' . nl2br(e(trim($_POST['mesaj']))) . '</p>'
        );
        set_flash('success', 'Mesajul a fost trimis. Îți mulțumim, revenim cât de repede putem!');
        redirect('contact');
    }
}
?>
<h1>Contact</h1>
<p class="muted">Întrebări despre competiții, înscrieri sau platformă? Scrie-ne.</p>
<?= show_errors($errors) ?>
<?= form_open('contact', [], 'contact') ?>
    <?= form_input('nume', 'Numele tău', ['required' => true]) ?>
    <?= form_input('email', 'Adresa de email', ['type' => 'email', 'required' => true]) ?>
    <?= form_input('subiect', 'Subiect', ['required' => true]) ?>
    <?= form_input('mesaj', 'Mesaj', ['type' => 'textarea', 'required' => true]) ?>
    <?= captcha_field() ?>
<?= form_close('Trimite mesajul') ?>
