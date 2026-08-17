<?php
// Validarea inscrierilor si introducerea rezultatelor pentru o proba.
$probaId = (int)($_GET['proba_id'] ?? 0);
$proba = $probaId ? db_select_one('probe', ['id' => $probaId]) : null;
$competitie = $proba ? db_select_one('competitii', ['id' => $proba['competitie_id']]) : null;
if (!$proba || !$competitie || !poate_administra_competitia($competitie)) {
    set_flash('error', 'Proba nu există sau nu o poți administra.');
    redirect('org-competitii');
}

// Aprobarea/respingerea unei inscrieri (cu notificare email catre sportiv).
if (is_post_action('schimba_status')) {
    $iid = (int)($_POST['inscriere_id'] ?? 0);
    $nou = $_POST['status_nou'] ?? '';
    $inscriere = db_query_one(
        "SELECT i.*, u.nume AS sportiv, u.email, p.nume AS proba_nume, c.nume AS competitie_nume
         FROM inscrieri i JOIN users u ON u.id = i.sportiv_id
         JOIN probe p ON p.id = i.proba_id JOIN competitii c ON c.id = p.competitie_id
         WHERE i.id = :id AND i.proba_id = :pid", [':id' => $iid, ':pid' => $probaId]
    );
    if (!$inscriere || !in_array($nou, ['aprobata', 'respinsa'], true)) {
        set_flash('error', 'Înscriere sau status invalid.');
    } else {
        db_update('inscrieri', ['status' => $nou], ['id' => $iid]);
        trimite_email_status_inscriere($inscriere, $nou);
        set_flash('success', 'Înscrierea lui ' . $inscriere['sportiv'] . ' a fost ' . status_label($nou) . '. Sportivul a fost notificat pe email.');
    }
    redirect('org-inscrieri', ['proba_id' => $probaId]);
}

// Salvarea rezultatului pentru o inscriere aprobata.
if (is_post_action('salveaza_rezultat')) {
    $iid = (int)($_POST['inscriere_id'] ?? 0);
    $inscriere = db_select_one('inscrieri', ['id' => $iid, 'proba_id' => $probaId, 'status' => 'aprobata']);
    $errors = validate($_POST, ['loc' => 'required|numeric', 'punctaj' => 'numeric', 'valoare' => 'max:50', 'observatii' => 'max:255']);
    if (!$inscriere) {
        set_flash('error', 'Rezultatele se introduc doar pentru înscrieri aprobate la această probă.');
    } elseif ($errors) {
        set_flash('error', implode(' ', $errors));
    } else {
        $data = [
            'loc'        => (int)$_POST['loc'],
            'punctaj'    => $_POST['punctaj'] !== '' ? $_POST['punctaj'] : null,
            'valoare'    => trim($_POST['valoare']) ?: null,
            'observatii' => trim($_POST['observatii']) ?: null,
        ];
        $existent = db_select_one('rezultate', ['inscriere_id' => $iid]);
        if ($existent) {
            db_update('rezultate', $data, ['inscriere_id' => $iid]);
        } else {
            $data['inscriere_id'] = $iid;
            db_insert('rezultate', $data);
        }
        set_flash('success', 'Rezultatul a fost salvat.');
    }
    redirect('org-inscrieri', ['proba_id' => $probaId]);
}

$inscrieri = inscrierile_probei($probaId);
?>
<h1>Înscrieri și rezultate — <?= e($proba['nume']) ?></h1>
<p class="meta"><?= e($competitie['nume']) ?> · <?= e(format_date($proba['data_ora'], true)) ?></p>
<p><a href="<?= e(url('org-probe', ['competitie_id' => $competitie['id']])) ?>">← Înapoi la probe</a>
 · <a href="<?= e(url('export', ['tip' => 'rezultate', 'proba_id' => $probaId, 'format' => 'xlsx'])) ?>">Export rezultate (Excel)</a>
 · <a href="<?= e(url('export', ['tip' => 'rezultate', 'proba_id' => $probaId, 'format' => 'csv'])) ?>">Export CSV</a></p>

<?php foreach ($inscrieri as $i): ?>
    <div class="card" style="margin-bottom:0.9rem">
        <strong><?= e($i['sportiv']) ?></strong>
        <span class="muted">(<?= e($i['club'] ?: 'fără club') ?> · <?= e($i['email']) ?>)</span>
        <span class="status status-<?= e($i['status']) ?>"><?= e(status_label($i['status'])) ?></span>

        <?php if ($i['status'] === 'in_asteptare'): ?>
            <?= action_button('org-inscrieri', ['proba_id' => $probaId], 'schimba_status', 'Aprobă', 'btn btn-small btn-primary', null,
                ['inscriere_id' => (int)$i['id'], 'status_nou' => 'aprobata']) ?>
            <?= action_button('org-inscrieri', ['proba_id' => $probaId], 'schimba_status', 'Respinge', 'btn btn-small btn-danger', null,
                ['inscriere_id' => (int)$i['id'], 'status_nou' => 'respinsa']) ?>
        <?php endif; ?>

        <?php if ($i['status'] === 'aprobata'): ?>
            <form method="post" action="<?= e(url('org-inscrieri', ['proba_id' => $probaId])) ?>" class="filter-bar" style="margin:0.6rem 0 0">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="salveaza_rezultat">
                <input type="hidden" name="inscriere_id" value="<?= (int)$i['id'] ?>">
                <label class="form-field">Loc
                    <input type="number" name="loc" min="1" required value="<?= e($i['loc'] ?? '') ?>"></label>
                <label class="form-field">Punctaj
                    <input type="number" step="0.01" name="punctaj" value="<?= e($i['punctaj'] ?? '') ?>"></label>
                <label class="form-field">Rezultat (timp/distanță)
                    <input type="text" name="valoare" value="<?= e($i['valoare'] ?? '') ?>"></label>
                <label class="form-field">Observații
                    <input type="text" name="observatii" value=""></label>
                <button type="submit" class="btn btn-small btn-primary"><?= $i['rezultat_id'] ? 'Actualizează' : 'Salvează' ?> rezultatul</button>
            </form>
        <?php endif; ?>
    </div>
<?php endforeach; ?>

<?php if (!$inscrieri): ?>
    <p class="muted">Nu există înscrieri la această probă.</p>
<?php endif; ?>
