<?php
// Interogarile complexe (JOIN-uri, agregari) ale aplicatiei. Tot SQL-ul brut
// traieste aici — paginile folosesc doar aceste functii sau CRUD-ul generic.

// Cautare/filtrare competitii cu paginare. Filtre: q (text), sport_id, status.
function competitii_cauta(array $filtre, int $perPage = 9, int $page = 1): array
{
    $where = ['c.status <> "draft"'];
    $params = [];
    if (!empty($filtre['q'])) {
        // Placeholder-ele nu pot fi refolosite cu prepared statements native.
        $where[] = '(c.nume LIKE :q1 OR c.locatie LIKE :q2)';
        $params[':q1'] = $params[':q2'] = '%' . $filtre['q'] . '%';
    }
    if (!empty($filtre['sport_id'])) {
        $where[] = 'c.sport_id = :sport';
        $params[':sport'] = (int)$filtre['sport_id'];
    }
    if (!empty($filtre['status'])) {
        $where[] = 'c.status = :status';
        $params[':status'] = $filtre['status'];
    }
    $whereSql = 'WHERE ' . implode(' AND ', $where);

    $total = (int)(db_query_one(
        "SELECT COUNT(*) AS c FROM competitii c $whereSql", $params
    )['c'] ?? 0);

    $offset = ($page - 1) * $perPage;
    $rows = db_query(
        "SELECT c.*, s.nume AS sport_nume, u.nume AS organizator_nume,
                (SELECT COUNT(*) FROM probe p WHERE p.competitie_id = c.id) AS nr_probe
         FROM competitii c
         JOIN sporturi s ON s.id = c.sport_id
         JOIN users u    ON u.id = c.organizator_id
         $whereSql
         ORDER BY c.data_start DESC
         LIMIT $perPage OFFSET $offset", $params
    );
    return [$rows, $total];
}

function competitie_detalii(int $id): ?array
{
    return db_query_one(
        "SELECT c.*, s.nume AS sport_nume, u.nume AS organizator_nume
         FROM competitii c
         JOIN sporturi s ON s.id = c.sport_id
         JOIN users u    ON u.id = c.organizator_id
         WHERE c.id = :id", [':id' => $id]
    );
}

function probe_cu_statistici(int $competitieId): array
{
    return db_query(
        "SELECT p.*,
                (SELECT COUNT(*) FROM inscrieri i WHERE i.proba_id = p.id AND i.status = 'aprobata') AS nr_inscrisi
         FROM probe p WHERE p.competitie_id = :cid ORDER BY p.data_ora", [':cid' => $competitieId]
    );
}

// Clasamentul unei probe: rezultatele aprobate, ordonate dupa loc.
function clasament_proba(int $probaId): array
{
    return db_query(
        "SELECT r.loc, r.punctaj, r.valoare, r.observatii, u.nume AS sportiv, u.club
         FROM rezultate r
         JOIN inscrieri i ON i.id = r.inscriere_id
         JOIN users u     ON u.id = i.sportiv_id
         WHERE i.proba_id = :pid
         ORDER BY r.loc", [':pid' => $probaId]
    );
}

// Inscrierile unui sportiv, cu detalii despre proba si competitie.
function inscrierile_sportivului(int $sportivId): array
{
    return db_query(
        "SELECT i.*, p.nume AS proba_nume, p.data_ora, c.id AS competitie_id,
                c.nume AS competitie_nume, r.loc, r.punctaj
         FROM inscrieri i
         JOIN probe p      ON p.id = i.proba_id
         JOIN competitii c ON c.id = p.competitie_id
         LEFT JOIN rezultate r ON r.inscriere_id = i.id
         WHERE i.sportiv_id = :sid
         ORDER BY p.data_ora DESC", [':sid' => $sportivId]
    );
}

// Inscrierile la o proba (pentru validare de catre organizator).
function inscrierile_probei(int $probaId): array
{
    return db_query(
        "SELECT i.*, u.nume AS sportiv, u.email, u.club, r.id AS rezultat_id, r.loc, r.punctaj, r.valoare
         FROM inscrieri i
         JOIN users u ON u.id = i.sportiv_id
         LEFT JOIN rezultate r ON r.inscriere_id = i.id
         WHERE i.proba_id = :pid
         ORDER BY i.data_inscriere", [':pid' => $probaId]
    );
}

// Verificarea proprietarului: organizatorul poate administra doar
// competitiile lui (adminul pe toate) — bariera anti-spoofing de URL/ID.
function poate_administra_competitia(array $competitie): bool
{
    return has_role('admin')
        || (has_role('organizator') && (int)$competitie['organizator_id'] === (int)current_user()['id']);
}

function competitiile_organizatorului(int $userId): array
{
    $cond = has_role('admin') ? [] : ['organizator_id' => $userId];
    $rows = db_select('competitii', $cond, ['order' => 'data_start DESC']);
    foreach ($rows as &$row) {
        $row['nr_probe'] = db_count('probe', ['competitie_id' => $row['id']]);
        $row['nr_inscrieri'] = (int)(db_query_one(
            "SELECT COUNT(*) AS c FROM inscrieri i JOIN probe p ON p.id = i.proba_id WHERE p.competitie_id = :cid",
            [':cid' => $row['id']]
        )['c'] ?? 0);
    }
    return $rows;
}

// Statistici de participare pentru rapoarte si grafice.
function statistici_participare(): array
{
    return db_query(
        "SELECT s.nume AS sport, COUNT(DISTINCT c.id) AS competitii,
                COUNT(DISTINCT i.id) AS inscrieri
         FROM sporturi s
         LEFT JOIN competitii c ON c.sport_id = s.id
         LEFT JOIN probe p      ON p.competitie_id = c.id
         LEFT JOIN inscrieri i  ON i.proba_id = p.id
         GROUP BY s.id, s.nume ORDER BY inscrieri DESC"
    );
}
