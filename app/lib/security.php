<?php
// Functii de securitate: escaparea output-ului (XSS), protectie CSRF,
// captcha propriu pentru formularele publice si validarea metodei HTTP.

// Escapare pentru orice valoare afisata in HTML. Numele scurt "e" incurajeaza
// folosirea ei sistematica: <?= e($valoare) ?\> in toate paginile.
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// ---------------------------------------------------------------- CSRF ----

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): bool
{
    $sent = $_POST['csrf_token'] ?? '';
    return is_string($sent) && $sent !== ''
        && hash_equals($_SESSION['csrf_token'] ?? '', $sent);
}

// Poarta unica prin care paginile accepta actiuni: cererea trebuie sa fie
// POST (protectie impotriva HTTP Request Spoofing prin link-uri GET) si sa
// contina tokenul CSRF valid. Orice esec opreste actiunea.
function is_post_action(?string $action = null): bool
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return false;
    }
    if ($action !== null && (($_POST['action'] ?? '') !== $action)) {
        return false;
    }
    if (!csrf_verify()) {
        set_flash('error', 'Sesiunea a expirat sau cererea este invalidă. Reîncearcă.');
        return false;
    }
    return true;
}

// -------------------------------------------------------------- Captcha ----
// Captcha aritmetic propriu, fara servicii externe: functioneaza identic pe
// hosting gratuit si nu afecteaza utilizatorii legitimi mai mult decat e nevoie.

function captcha_field(): string
{
    $a = random_int(2, 9);
    $b = random_int(2, 9);
    $_SESSION['captcha_answer'] = $a + $b;
    return '<label class="form-field">Verificare anti-robot: cât fac ' . $a . ' + ' . $b . '?'
         . '<input type="text" name="captcha" required autocomplete="off" inputmode="numeric"></label>';
}

function captcha_verify(): bool
{
    $expected = $_SESSION['captcha_answer'] ?? null;
    unset($_SESSION['captcha_answer']);
    return $expected !== null && trim($_POST['captcha'] ?? '') === (string)$expected;
}
