<?php
// Strat generic de acces la baza de date (PDO + prepared statements).
// Toate interogarile din aplicatie trec prin functiile de mai jos:
// paginile nu contin SQL brut si nicio valoare nu este concatenata in SQL,
// ceea ce elimina riscul de SQL Injection la nivel de arhitectura.

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

// Numele de tabele/coloane nu pot fi legate ca parametri intr-un prepared
// statement, asa ca sunt validate strict inainte de a ajunge in SQL.
function db_ident(string $name): string
{
    if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name)) {
        throw new InvalidArgumentException("Identificator SQL invalid: $name");
    }
    return "`$name`";
}

// Construieste clauza WHERE dintr-un array asociativ coloana => valoare.
// O valoare de tip array devine IN (...), null devine IS NULL.
function db_where(array $cond, array &$params): string
{
    if (!$cond) {
        return '';
    }
    $parts = [];
    $i = 0;
    foreach ($cond as $col => $val) {
        $ident = db_ident($col);
        if (is_array($val)) {
            $keys = [];
            foreach ($val as $v) {
                $k = ':w' . $i++;
                $keys[] = $k;
                $params[$k] = $v;
            }
            $parts[] = $ident . ' IN (' . implode(',', $keys) . ')';
        } elseif ($val === null) {
            $parts[] = $ident . ' IS NULL';
        } else {
            $k = ':w' . $i++;
            $params[$k] = $val;
            $parts[] = $ident . ' = ' . $k;
        }
    }
    return ' WHERE ' . implode(' AND ', $parts);
}

// Optiuni acceptate: columns (array), order ("col ASC, col2 DESC"), limit, offset.
function db_select(string $table, array $cond = [], array $opt = []): array
{
    $columns = '*';
    if (!empty($opt['columns'])) {
        $columns = implode(', ', array_map('db_ident', $opt['columns']));
    }
    $params = [];
    $sql = 'SELECT ' . $columns . ' FROM ' . db_ident($table) . db_where($cond, $params);
    if (!empty($opt['order'])) {
        if (!preg_match('/^[A-Za-z0-9_]+(\s+(ASC|DESC))?(\s*,\s*[A-Za-z0-9_]+(\s+(ASC|DESC))?)*$/i', $opt['order'])) {
            throw new InvalidArgumentException('Clauza ORDER invalida');
        }
        $sql .= ' ORDER BY ' . $opt['order'];
    }
    if (isset($opt['limit'])) {
        $sql .= ' LIMIT ' . (int)$opt['limit'];
        if (isset($opt['offset'])) {
            $sql .= ' OFFSET ' . (int)$opt['offset'];
        }
    }
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function db_select_one(string $table, array $cond, array $opt = []): ?array
{
    $opt['limit'] = 1;
    $rows = db_select($table, $cond, $opt);
    return $rows[0] ?? null;
}

function db_count(string $table, array $cond = []): int
{
    $params = [];
    $sql = 'SELECT COUNT(*) AS c FROM ' . db_ident($table) . db_where($cond, $params);
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int)$stmt->fetch()['c'];
}

function db_insert(string $table, array $data): int
{
    $cols = [];
    $keys = [];
    $params = [];
    $i = 0;
    foreach ($data as $col => $val) {
        $cols[] = db_ident($col);
        $k = ':i' . $i++;
        $keys[] = $k;
        $params[$k] = $val;
    }
    $sql = 'INSERT INTO ' . db_ident($table)
         . ' (' . implode(', ', $cols) . ') VALUES (' . implode(', ', $keys) . ')';
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return (int)db()->lastInsertId();
}

function db_update(string $table, array $data, array $cond): int
{
    $sets = [];
    $params = [];
    $i = 0;
    foreach ($data as $col => $val) {
        $k = ':s' . $i++;
        $sets[] = db_ident($col) . ' = ' . $k;
        $params[$k] = $val;
    }
    $sql = 'UPDATE ' . db_ident($table) . ' SET ' . implode(', ', $sets) . db_where($cond, $params);
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

function db_delete(string $table, array $cond): int
{
    if (!$cond) {
        throw new InvalidArgumentException('db_delete() fara conditii este interzis');
    }
    $params = [];
    $sql = 'DELETE FROM ' . db_ident($table) . db_where($cond, $params);
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->rowCount();
}

// Pentru interogari complexe (JOIN-uri, agregari) folosite de modele.
// SQL-ul este scris doar in app/lib/models.php, niciodata in pagini,
// si primeste valorile exclusiv prin parametri legati.
function db_query(string $sql, array $params = []): array
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function db_query_one(string $sql, array $params = []): ?array
{
    $rows = db_query($sql, $params);
    return $rows[0] ?? null;
}
