<?php
// Front controller: singurul punct de intrare al aplicatiei.
// Ruteaza ?page=... catre fisierul corespunzator din app/pages, aplicand
// centralizat autentificarea, verificarea rolurilor si logarea vizitelor.

require __DIR__ . '/../app/config/config.php';
require APP_ROOT . '/lib/db.php';
require APP_ROOT . '/lib/helpers.php';
require APP_ROOT . '/lib/security.php';
require APP_ROOT . '/lib/auth.php';
require APP_ROOT . '/lib/form.php';
require APP_ROOT . '/lib/view.php';
require APP_ROOT . '/lib/analytics.php';
require APP_ROOT . '/lib/models.php';
require APP_ROOT . '/lib/mail.php';
require APP_ROOT . '/lib/extern.php';

// Librarii utilitare instalate prin Composer (PHPMailer, FPDF).
if (file_exists(dirname(__DIR__) . '/vendor/autoload.php')) {
    require dirname(__DIR__) . '/vendor/autoload.php';
}

session_boot();
// Bufferul de iesire permite redirect-uri (header Location) din orice pagina.
ob_start();

$routes = require APP_ROOT . '/config/routes.php';
$page = $_GET['page'] ?? 'home';
if (!isset($routes[$page]) || !file_exists(PAGES_DIR . '/' . $routes[$page]['file'])) {
    http_response_code(404);
    $page = '404';
}
$route = $routes[$page];

// Autorizare centralizata: paginile restrictionate declara rolurile in ruta.
if (!empty($route['roles'])) {
    require_role(...$route['roles']);
}

// Statistici site: doar paginile HTML, nu exporturile/rapoartele.
if (empty($route['raw'])) {
    log_visit($page);
}

if (!empty($route['raw'])) {
    // Rapoartele PDF, exporturile si sitemap-ul isi seteaza singure header-ele.
    include PAGES_DIR . '/' . $route['file'];
} else {
    render_page($route);
}
ob_end_flush();
