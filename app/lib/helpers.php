<?php
// Functii utilitare folosite in toata aplicatia.

// Construieste URL-ul intern pentru o pagina, pastrand parametrii doriti.
function url(string $page = 'home', array $params = []): string
{
    $query = array_merge(['page' => $page], $params);
    return 'index.php?' . http_build_query($query);
}

function redirect(string $page = 'home', array $params = []): void
{
    // Bufferul de iesire este curatat ca header-ul Location sa poata fi trimis
    // indiferent de momentul in care pagina decide redirectarea.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Location: ' . url($page, $params));
    exit;
}

// Mesaje "flash": setate inainte de un redirect, afisate o singura data.
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'text' => $message];
}

function get_flashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

// Persistenta parametrilor: valorile trimise prin POST sunt pastrate pentru
// repopularea formularelor atunci cand validarea esueaza.
function old(string $name, $default = '')
{
    return $_POST[$name] ?? $default;
}

function format_date(?string $date, bool $withTime = false): string
{
    if (!$date) {
        return '—';
    }
    $ts = strtotime($date);
    return $ts ? date($withTime ? 'd.m.Y H:i' : 'd.m.Y', $ts) : '—';
}

// Eticheta prietenoasa pentru statusurile din baza de date.
function status_label(string $status): string
{
    $labels = [
        'draft'           => 'Ciornă',
        'deschisa'        => 'Înscrieri deschise',
        'in_desfasurare'  => 'În desfășurare',
        'incheiata'       => 'Încheiată',
        'in_asteptare'    => 'În așteptare',
        'aprobata'        => 'Aprobată',
        'respinsa'        => 'Respinsă',
    ];
    return $labels[$status] ?? $status;
}

function role_label(string $role): string
{
    $labels = ['sportiv' => 'Sportiv', 'organizator' => 'Organizator', 'admin' => 'Administrator'];
    return $labels[$role] ?? $role;
}
