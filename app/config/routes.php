<?php
// Harta paginilor aplicatiei: cheia din ?page=... => fisier, titlu (SEO),
// descriere (SEO) si rolurile care au acces (null = pagina publica).
// Orice pagina care nu e in aceasta lista inseamna 404 — nu se includ
// niciodata fisiere pe baza input-ului utilizatorului.

return [
    // Pagini publice
    'home'       => ['file' => 'home.php', 'title' => 'Acasă', 'roles' => null,
                     'description' => 'Arena — platformă de management al concursurilor sportive: calendar competiții, înscrieri online, rezultate și clasamente.'],
    'competitii' => ['file' => 'competitii.php', 'title' => 'Competiții', 'roles' => null,
                     'description' => 'Calendarul competițiilor sportive: caută după sport, status sau locație și înscrie-te online.'],
    'competitie' => ['file' => 'competitie.php', 'title' => 'Detalii competiție', 'roles' => null,
                     'description' => 'Probe, program și clasamente pentru competiție.'],
    'despre'     => ['file' => 'despre.php', 'title' => 'Despre proiect', 'roles' => null,
                     'description' => 'Despre platforma Arena: arhitectură, roluri și funcționalități.'],
    'stiri'      => ['file' => 'stiri.php', 'title' => 'Știri sportive', 'roles' => null,
                     'description' => 'Știri din sport, agregate și afișate direct în platformă.'],
    'contact'    => ['file' => 'contact.php', 'title' => 'Contact', 'roles' => null,
                     'description' => 'Contactează echipa Arena printr-un formular securizat.'],
    'login'      => ['file' => 'login.php', 'title' => 'Autentificare', 'roles' => null],
    'register'   => ['file' => 'register.php', 'title' => 'Înregistrare', 'roles' => null],
    'logout'     => ['file' => 'logout.php', 'title' => 'Ieșire din cont', 'roles' => null],

    // Sportiv (si celelalte roluri autentificate, unde are sens)
    'profil'          => ['file' => 'profil.php', 'title' => 'Profilul meu', 'roles' => ['sportiv', 'organizator', 'admin']],
    'inscrierile-mele'=> ['file' => 'inscrierile_mele.php', 'title' => 'Înscrierile mele', 'roles' => ['sportiv']],

    // Organizator (adminul are acces peste tot)
    'org-competitii'    => ['file' => 'org_competitii.php', 'title' => 'Competițiile mele', 'roles' => ['organizator', 'admin']],
    'org-competitie'    => ['file' => 'org_competitie_edit.php', 'title' => 'Editare competiție', 'roles' => ['organizator', 'admin']],
    'org-probe'         => ['file' => 'org_probe.php', 'title' => 'Probe competiție', 'roles' => ['organizator', 'admin']],
    'org-inscrieri'     => ['file' => 'org_inscrieri.php', 'title' => 'Înscrieri și rezultate', 'roles' => ['organizator', 'admin']],
    'import'            => ['file' => 'import.php', 'title' => 'Import date', 'roles' => ['organizator', 'admin']],

    // Admin
    'admin-utilizatori' => ['file' => 'admin_utilizatori.php', 'title' => 'Utilizatori', 'roles' => ['admin']],
    'admin-sporturi'    => ['file' => 'admin_sporturi.php', 'title' => 'Sporturi', 'roles' => ['admin']],
    'admin-mesaje'      => ['file' => 'admin_mesaje.php', 'title' => 'Mesaje contact', 'roles' => ['admin']],
    'admin-statistici'  => ['file' => 'admin_statistici.php', 'title' => 'Statistici site', 'roles' => ['admin']],

    // Rapoarte si exporturi (fara layout HTML — trimit fisiere)
    'raport-pdf'  => ['file' => 'raport_pdf.php', 'title' => 'Raport PDF', 'roles' => null, 'raw' => true],
    'diploma-pdf' => ['file' => 'diploma_pdf.php', 'title' => 'Diplomă PDF', 'roles' => ['sportiv', 'organizator', 'admin'], 'raw' => true],
    'export'      => ['file' => 'export.php', 'title' => 'Export date', 'roles' => ['organizator', 'admin'], 'raw' => true],
    'sitemap'     => ['file' => 'sitemap.php', 'title' => 'Sitemap', 'roles' => null, 'raw' => true],

    // Erori
    '404' => ['file' => '404.php', 'title' => 'Pagină inexistentă', 'roles' => null],
];
