<?php
// Statistici proprii ale site-ului (website analytics): fiecare cerere de
// pagina este inregistrata in tabela `vizite`. IP-ul este anonimizat prin
// hashing cu un "salt" al zilei — suficient pentru a numara vizitatori unici
// pe zi, fara a stoca date personale in clar.

function log_visit(string $page): void
{
    // Rapoartele PDF/exporturile nu sunt pagini vizitate propriu-zis.
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        db_insert('vizite', [
            'pagina'     => mb_substr($page, 0, 100),
            'vizitator'  => substr(hash('sha256', $ip . '|' . ($_SERVER['HTTP_USER_AGENT'] ?? '') . '|' . date('Y-m-d')), 0, 32),
            'referer'    => mb_substr($_SERVER['HTTP_REFERER'] ?? '', 0, 255),
            'user_agent' => mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 255),
        ]);
    } catch (Throwable $e) {
        // Analytics-ul nu are voie sa strice pagina daca BD e indisponibila.
    }
}

function stats_summary(): array
{
    return [
        'total_accesari'   => db_count('vizite'),
        'vizitatori_azi'   => (int)(db_query_one(
            "SELECT COUNT(DISTINCT vizitator) AS c FROM vizite WHERE DATE(created_at) = CURDATE()"
        )['c'] ?? 0),
        'accesari_azi'     => (int)(db_query_one(
            "SELECT COUNT(*) AS c FROM vizite WHERE DATE(created_at) = CURDATE()"
        )['c'] ?? 0),
        'vizitatori_total' => (int)(db_query_one(
            "SELECT COUNT(DISTINCT vizitator) AS c FROM vizite"
        )['c'] ?? 0),
    ];
}

function stats_per_page(int $limit = 15): array
{
    return db_query(
        "SELECT pagina, COUNT(*) AS accesari, COUNT(DISTINCT vizitator) AS vizitatori
         FROM vizite GROUP BY pagina ORDER BY accesari DESC LIMIT " . (int)$limit
    );
}

function stats_per_day(int $days = 14): array
{
    return db_query(
        "SELECT DATE(created_at) AS zi, COUNT(*) AS accesari, COUNT(DISTINCT vizitator) AS vizitatori
         FROM vizite
         WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL :zile DAY)
         GROUP BY DATE(created_at) ORDER BY zi",
        [':zile' => $days]
    );
}
