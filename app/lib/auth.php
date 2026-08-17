<?php
// Autentificare si autorizare: sesiuni, login/register/logout, verificarea
// rolurilor. Parolele sunt stocate exclusiv cu password_hash().

function session_boot(): void
{
    // Cookie-ul de sesiune nu este accesibil din JavaScript (HttpOnly) si nu
    // este trimis pe cereri cross-site (SameSite=Lax) — protectie XSS/CSRF.
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    session_start();
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $user = null;
    if ($user === null || $user['id'] !== $_SESSION['user_id']) {
        $user = db_select_one('users', ['id' => $_SESSION['user_id']]);
        if (!$user) {
            // Contul a fost sters intre timp — sesiunea nu mai e valida.
            unset($_SESSION['user_id']);
            return null;
        }
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function has_role(string ...$roles): bool
{
    $user = current_user();
    return $user !== null && in_array($user['rol'], $roles, true);
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Trebuie să fii autentificat pentru a accesa această pagină.');
        redirect('login');
    }
}

// Separarea rolurilor: fiecare pagina/actiune restrictionata declara rolurile
// acceptate; orice alt utilizator este refuzat indiferent de URL-ul cerut.
function require_role(string ...$roles): void
{
    require_login();
    if (!has_role(...$roles)) {
        set_flash('error', 'Nu ai permisiunea necesară pentru această pagină.');
        redirect('home');
    }
}

function attempt_login(string $email, string $password): bool
{
    $user = db_select_one('users', ['email' => $email]);
    if (!$user || !password_verify($password, $user['parola_hash'])) {
        return false;
    }
    // Un nou ID de sesiune la autentificare previne session fixation.
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    return true;
}

function register_user(array $data): int
{
    return db_insert('users', [
        'nume'          => $data['nume'],
        'email'         => $data['email'],
        'parola_hash'   => password_hash($data['parola'], PASSWORD_DEFAULT),
        'rol'           => 'sportiv', // rolurile privilegiate se acorda doar de admin
        'club'          => $data['club'] ?? null,
        'data_nasterii' => $data['data_nasterii'] ?: null,
    ]);
}

// "Terminarea sesiunii": distruge datele serverului si cookie-ul clientului.
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}
