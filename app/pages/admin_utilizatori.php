<?php
// Administrarea utilizatorilor: schimbare rol si stergere cont.
$adminId = (int)current_user()['id'];

if (is_post_action('schimba_rol')) {
    $uid = (int)($_POST['user_id'] ?? 0);
    $rol = $_POST['rol'] ?? '';
    if (!in_array($rol, ['sportiv', 'organizator', 'admin'], true)) {
        set_flash('error', 'Rol invalid.');
    } elseif ($uid === $adminId) {
        set_flash('error', 'Nu îți poți schimba propriul rol.');
    } elseif (db_update('users', ['rol' => $rol], ['id' => $uid])) {
        set_flash('success', 'Rolul a fost actualizat.');
    } else {
        set_flash('error', 'Utilizatorul nu există.');
    }
    redirect('admin-utilizatori');
}

if (is_post_action('sterge_user')) {
    $uid = (int)($_POST['user_id'] ?? 0);
    if ($uid === $adminId) {
        set_flash('error', 'Nu îți poți șterge propriul cont.');
    } elseif (db_count('competitii', ['organizator_id' => $uid]) > 0) {
        set_flash('error', 'Utilizatorul organizează competiții — șterge-le sau transferă-le mai întâi.');
    } elseif (db_delete('users', ['id' => $uid])) {
        set_flash('success', 'Utilizatorul a fost șters.');
    } else {
        set_flash('error', 'Utilizatorul nu există.');
    }
    redirect('admin-utilizatori');
}

// Cautare + paginare cu persistenta parametrilor.
$q = trim($_GET['q'] ?? '');
$perPage = 15;
$pagina = max(1, (int)($_GET['p'] ?? 1));
$cond = [];
if ($q !== '') {
    $utilizatori = db_query(
        "SELECT * FROM users WHERE nume LIKE :q1 OR email LIKE :q2 ORDER BY created_at DESC LIMIT $perPage OFFSET " . (($pagina - 1) * $perPage),
        [':q1' => "%$q%", ':q2' => "%$q%"]
    );
    $total = (int)(db_query_one("SELECT COUNT(*) AS c FROM users WHERE nume LIKE :q1 OR email LIKE :q2", [':q1' => "%$q%", ':q2' => "%$q%"])['c'] ?? 0);
} else {
    $utilizatori = db_select('users', [], ['order' => 'created_at DESC', 'limit' => $perPage, 'offset' => ($pagina - 1) * $perPage]);
    $total = db_count('users');
}
?>
<h1>Utilizatori (<?= $total ?>)</h1>

<form method="get" action="index.php" class="filter-bar">
    <input type="hidden" name="page" value="admin-utilizatori">
    <label class="form-field">Caută <input type="text" name="q" value="<?= e($q) ?>" placeholder="nume sau email"></label>
    <button type="submit" class="btn btn-primary">Caută</button>
</form>

<?php render_table($utilizatori, [
    'nume'  => 'Nume',
    'email' => 'Email',
    'club'  => 'Club',
    'rol'   => ['label' => 'Rol', 'render' => fn($r) => '<span class="badge">' . e(role_label($r['rol'])) . '</span>'],
    'creat' => ['label' => 'Creat', 'render' => fn($r) => e(format_date($r['created_at']))],
    'actiuni' => ['label' => 'Acțiuni', 'render' => function ($r) use ($adminId) {
        if ((int)$r['id'] === $adminId) {
            return '<span class="muted">contul tău</span>';
        }
        $html = '<form method="post" action="' . e(url('admin-utilizatori')) . '" class="inline-form">'
              . csrf_field()
              . '<input type="hidden" name="action" value="schimba_rol">'
              . '<input type="hidden" name="user_id" value="' . (int)$r['id'] . '">'
              . '<select name="rol" onchange="this.form.submit()">';
        foreach (['sportiv', 'organizator', 'admin'] as $rol) {
            $sel = $r['rol'] === $rol ? ' selected' : '';
            $html .= '<option value="' . $rol . '"' . $sel . '>' . e(role_label($rol)) . '</option>';
        }
        $html .= '</select></form> ';
        $html .= action_button('admin-utilizatori', [], 'sterge_user', 'Șterge', 'btn btn-small btn-danger',
            'Ștergi definitiv acest utilizator?', ['user_id' => (int)$r['id']]);
        return $html;
    }],
]); ?>
<?php render_pagination($total, $perPage, $pagina); ?>
