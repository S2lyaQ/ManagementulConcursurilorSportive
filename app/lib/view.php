<?php
// Reutilizarea HTML-ului: layout unic (header + continut + footer), tabel
// generic pentru toate listarile si paginare care pastreaza parametrii GET.

// Randeaza o pagina in interiorul layout-ului comun.
function render_page(array $route): void
{
    $GLOBALS['page_title'] = $route['title'] ?? APP_NAME;
    $GLOBALS['page_description'] = $route['description'] ?? 'Platformă de management al concursurilor sportive: calendar, înscrieri, rezultate și clasamente.';
    include PARTIALS_DIR . '/header.php';
    include PAGES_DIR . '/' . $route['file'];
    include PARTIALS_DIR . '/footer.php';
}

// Tabel generic: $columns este array cheie => eticheta; o valoare callable
// primeste randul si intoarce HTML deja escapat (pentru link-uri/actiuni).
function render_table(array $rows, array $columns, string $emptyText = 'Nu există înregistrări.'): void
{
    if (!$rows) {
        echo '<p class="muted">' . e($emptyText) . '</p>';
        return;
    }
    ?>
    <div class="table-wrap"><table>
        <thead><tr>
            <?php foreach ($columns as $key => $col): ?>
                <th><?= e(is_array($col) ? $col['label'] : $col) ?></th>
            <?php endforeach; ?>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
            <?php foreach ($columns as $key => $col): ?>
                <td><?php
                    if (is_array($col) && isset($col['render'])) {
                        echo $col['render']($row); // HTML-ul e responsabilitatea functiei
                    } else {
                        echo e($row[$key] ?? '');
                    }
                ?></td>
            <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php
}

// Paginare generica: pastreaza toti parametrii GET curenti (filtre, cautare)
// si schimba doar parametrul "p" — persistenta parametrilor ceruta de curs.
function render_pagination(int $total, int $perPage, int $currentPage): void
{
    $pages = (int)ceil($total / $perPage);
    if ($pages <= 1) {
        return;
    }
    echo '<nav class="pagination">';
    for ($p = 1; $p <= $pages; $p++) {
        $params = $_GET;
        $params['p'] = $p;
        unset($params['page']);
        $link = url($_GET['page'] ?? 'home', $params);
        $class = $p === $currentPage ? 'page-link active' : 'page-link';
        echo '<a class="' . $class . '" href="' . e($link) . '">' . $p . '</a>';
    }
    echo '</nav>';
}

// Afiseaza mesajele flash (setate inainte de redirect).
function render_flashes(): void
{
    foreach (get_flashes() as $flash) {
        $class = $flash['type'] === 'error' ? 'alert alert-error' : 'alert alert-success';
        echo '<div class="' . $class . '">' . e($flash['text']) . '</div>';
    }
}

// Buton de actiune POST (stergere, aprobare etc.) — actiunile care modifica
// starea nu se fac niciodata prin link GET, ci prin formular POST cu CSRF.
function action_button(string $page, array $params, string $action, string $label, string $class = 'btn btn-small', ?string $confirm = null, array $hidden = []): string
{
    $onsubmit = $confirm ? ' onsubmit="return confirm(\'' . e($confirm) . '\')"' : '';
    $html = '<form method="post" action="' . e(url($page, $params)) . '" class="inline-form"' . $onsubmit . '>'
          . csrf_field()
          . '<input type="hidden" name="action" value="' . e($action) . '">';
    foreach ($hidden as $name => $value) {
        $html .= '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">';
    }
    return $html . '<button type="submit" class="' . e($class) . '">' . e($label) . '</button></form>';
}
