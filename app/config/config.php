<?php
// Configurarea aplicatiei. Valorile pot fi suprascrise prin variabile de mediu
// sau printr-un fisier local neversionat (config.local.php) — util pentru a
// separa mediul de dezvoltare de cel de productie (hosting).

// Suprascrieri locale: fisierul optional defineste constantele inaintea
// valorilor implicite de mai jos (define-urile nu pot fi redefinite).
if (file_exists(__DIR__ . '/config.local.php')) {
    require __DIR__ . '/config.local.php';
}

// Valoare implicita doar daca nu a fost deja definita local.
function def(string $name, $value): void
{
    if (!defined($name)) {
        define($name, $value);
    }
}

def('APP_NAME', 'Arena — Managementul concursurilor sportive');
def('APP_ROOT', dirname(__DIR__));           // directorul /app
def('PAGES_DIR', APP_ROOT . '/pages');
def('PARTIALS_DIR', APP_ROOT . '/views/partials');
def('UPLOADS_DIR', dirname(APP_ROOT) . '/public/uploads');

// Baza de date
def('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
def('DB_PORT', getenv('DB_PORT') ?: '3306');
def('DB_NAME', getenv('DB_NAME') ?: 'concursuri');
def('DB_USER', getenv('DB_USER') ?: 'root');
def('DB_PASS', getenv('DB_PASS') ?: '');

// SMTP pentru trimiterea de email-uri (formular de contact, notificari).
// Daca SMTP_HOST e gol, email-urile sunt salvate in tabela `email_log`
// (mod "dezvoltare"), ca aplicatia sa functioneze si fara un cont SMTP.
def('SMTP_HOST', getenv('SMTP_HOST') ?: '');
def('SMTP_PORT', (int)(getenv('SMTP_PORT') ?: 587));
def('SMTP_USER', getenv('SMTP_USER') ?: '');
def('SMTP_PASS', getenv('SMTP_PASS') ?: '');
def('SMTP_FROM', getenv('SMTP_FROM') ?: 'noreply@arena-sport.example');
def('CONTACT_TO', getenv('CONTACT_TO') ?: 'admin@arena-sport.example');

