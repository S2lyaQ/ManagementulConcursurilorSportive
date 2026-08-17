<?php
// Harta paginilor aplicatiei: cheia din ?page=... => fisier, titlu (SEO),
// descriere (SEO) si rolurile care au acces (null = pagina publica).
// Orice pagina care nu e in aceasta lista inseamna 404 — nu se includ
// niciodata fisiere pe baza input-ului utilizatorului.

return [
    // Pagini publice
    'home'       => ['file' => 'home.php', 'title' => 'Acasă', 'roles' => null,
                     'description' => 'Arena — platformă de management al concursurilor sportive: calendar competiții, înscrieri online, rezultate și clasamente.'],

    'despre'     => ['file' => 'despre.php', 'title' => 'Despre proiect', 'roles' => null,
                     'description' => 'Despre platforma Arena: arhitectură, roluri și funcționalități.'],

    // Sportiv (si celelalte roluri autentificate, unde are sens)

    // Organizator (adminul are acces peste tot)

    // Admin

    // Rapoarte si exporturi (fara layout HTML — trimit fisiere)

    // Erori
    '404' => ['file' => '404.php', 'title' => 'Pagină inexistentă', 'roles' => null],
];
