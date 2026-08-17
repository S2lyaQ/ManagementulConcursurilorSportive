<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e(($GLOBALS['page_title'] ?? '') . ' | ' . APP_NAME) ?></title>
    <meta name="description" content="<?= e($GLOBALS['page_description'] ?? '') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container header-inner">
        <a class="logo" href="<?= e(url('home')) ?>">🏆 Arena</a>
        <nav class="main-nav">
            <a href="<?= e(url('competitii')) ?>">Competiții</a>
            <a href="<?= e(url('stiri')) ?>">Știri</a>
            <a href="<?= e(url('despre')) ?>">Despre</a>
            <a href="<?= e(url('contact')) ?>">Contact</a>
            <?php if (has_role('sportiv')): ?>
                <a href="<?= e(url('inscrierile-mele')) ?>">Înscrierile mele</a>
            <?php endif; ?>
            <?php if (has_role('organizator', 'admin')): ?>
                <a href="<?= e(url('org-competitii')) ?>">Competițiile mele</a>
            <?php endif; ?>
            <?php if (has_role('admin')): ?>
                <a href="<?= e(url('admin-utilizatori')) ?>">Utilizatori</a>
                <a href="<?= e(url('admin-sporturi')) ?>">Sporturi</a>
                <a href="<?= e(url('admin-mesaje')) ?>">Mesaje</a>
                <a href="<?= e(url('admin-statistici')) ?>">Statistici</a>
            <?php endif; ?>
        </nav>
        <div class="user-nav">
            <?php if (is_logged_in()): ?>
                <a href="<?= e(url('profil')) ?>" class="user-name"><?= e(current_user()['nume']) ?>
                    <span class="badge"><?= e(role_label(current_user()['rol'])) ?></span></a>
                <?= action_button('logout', [], 'logout', 'Ieșire', 'btn btn-small btn-outline') ?>
            <?php else: ?>
                <a class="btn btn-small btn-outline" href="<?= e(url('login')) ?>">Autentificare</a>
                <a class="btn btn-small btn-primary" href="<?= e(url('register')) ?>">Cont nou</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main class="container">
<?php render_flashes(); ?>
