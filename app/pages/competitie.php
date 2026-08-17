<?php
// Pagina de detaliu a unei competitii: probe, program, clasamente si
// actiunea de inscriere pentru sportivii autentificati.
$id = (int)($_GET['id'] ?? 0);
$competitie = $id ? competitie_detalii($id) : null;
if (!$competitie || ($competitie['status'] === 'draft' && !poate_administra_competitia($competitie))) {
    http_response_code(404);
    echo '<h1>Competiție inexistentă</h1><p>Competiția cerută nu există sau nu este publică.</p>';
    return;
}

// Inscrierea la o proba (doar sportivi, doar cat timp inscrierile sunt deschise).
if (is_post_action('inscriere')) {
    if (!has_role('sportiv')) {
        set_flash('error', 'Doar sportivii autentificați se pot înscrie la probe.');
        redirect('login');
    }
    $probaId = (int)($_POST['proba_id'] ?? 0);
    $proba = db_select_one('probe', ['id' => $probaId, 'competitie_id' => $id]);
    if (!$proba) {
        set_flash('error', 'Proba selectată nu aparține acestei competiții.');
    } elseif ($competitie['status'] !== 'deschisa' || strtotime($competitie['deadline_inscriere']) < strtotime('today')) {
        set_flash('error', 'Perioada de înscriere pentru această competiție s-a încheiat.');
    } elseif (db_select_one('inscrieri', ['proba_id' => $probaId, 'sportiv_id' => current_user()['id']])) {
        set_flash('error', 'Ești deja înscris(ă) la această probă.');
    } elseif (db_count('inscrieri', ['proba_id' => $probaId, 'status' => ['in_asteptare', 'aprobata']]) >= (int)$proba['capacitate_max']) {
        set_flash('error', 'Proba a atins capacitatea maximă de participanți.');
    } else {
        db_insert('inscrieri', ['proba_id' => $probaId, 'sportiv_id' => current_user()['id']]);
        trimite_email_inscriere(current_user(), $proba, $competitie);
        set_flash('success', 'Te-ai înscris la proba „' . $proba['nume'] . '”. Vei primi un email când organizatorul aprobă înscrierea.');
    }
    redirect('competitie', ['id' => $id]);
}

$probe = probe_cu_statistici($id);
$GLOBALS['page_title'] = $competitie['nume'];
?>
<h1><?= e($competitie['nume']) ?></h1>
<p class="meta">
    <span class="status status-<?= e($competitie['status']) ?>"><?= e(status_label($competitie['status'])) ?></span>
    · <?= e($competitie['sport_nume']) ?> · <?= e($competitie['locatie']) ?>
    · <?= e(format_date($competitie['data_start'])) ?>–<?= e(format_date($competitie['data_sfarsit'])) ?>
    · Organizator: <?= e($competitie['organizator_nume']) ?>
</p>
<?php if ($competitie['descriere']): ?>
    <p><?= nl2br(e($competitie['descriere'])) ?></p>
<?php endif; ?>
<?php if ($competitie['status'] === 'deschisa'): ?>
    <p><strong>Termen de înscriere: <?= e(format_date($competitie['deadline_inscriere'])) ?></strong></p>
<?php endif; ?>
<?php if ($competitie['status'] === 'incheiata'): ?>
    <p><a class="btn btn-outline" href="<?= e(url('raport-pdf', ['id' => $id])) ?>">Descarcă clasamentul (PDF)</a></p>
<?php endif; ?>

<h2>Probe și program</h2>
<?php foreach ($probe as $proba): ?>
    <div class="card" style="margin-bottom:1rem">
        <h3><?= e($proba['nume']) ?> <?= $proba['categorie'] ? '<span class="badge">' . e($proba['categorie']) . '</span>' : '' ?></h3>
        <p class="meta"><?= e(format_date($proba['data_ora'], true)) ?> ·
            <?= (int)$proba['nr_inscrisi'] ?>/<?= (int)$proba['capacitate_max'] ?> locuri ocupate</p>

        <?php if ($competitie['status'] === 'deschisa'): ?>
            <?php if (has_role('sportiv')): ?>
                <form method="post" action="<?= e(url('competitie', ['id' => $id])) ?>" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="inscriere">
                    <input type="hidden" name="proba_id" value="<?= (int)$proba['id'] ?>">
                    <button type="submit" class="btn btn-small btn-primary">Înscrie-te</button>
                </form>
            <?php elseif (!is_logged_in()): ?>
                <p class="muted"><a href="<?= e(url('login')) ?>">Autentifică-te</a> ca sportiv pentru a te înscrie.</p>
            <?php endif; ?>
        <?php endif; ?>

        <?php $clasament = clasament_proba((int)$proba['id']); ?>
        <?php if ($clasament): ?>
            <h4>Clasament</h4>
            <?php render_table($clasament, [
                'loc'        => 'Loc',
                'sportiv'    => 'Sportiv',
                'club'       => 'Club',
                'punctaj'    => 'Punctaj',
                'valoare'    => 'Rezultat',
                'observatii' => 'Observații',
            ]); ?>
        <?php endif; ?>
    </div>
<?php endforeach; ?>

<?php if (!$probe): ?>
    <p class="muted">Programul probelor va fi anunțat în curând.</p>
<?php endif; ?>

<?php // Integrare de informatii externe: prognoza meteo pentru locatia si data competitiei. ?>
<?php $meteo = meteo_pentru_competitie($competitie); ?>
<?php if ($meteo): ?>
    <h2>Prognoza meteo la <?= e($competitie['locatie']) ?></h2>
    <div class="stat-row">
        <?php foreach ($meteo as $zi): ?>
            <div class="stat">
                <div class="value"><?= e(round($zi['temp_max'])) ?>°</div>
                <div class="label"><?= e($zi['zi']) ?> · min <?= e(round($zi['temp_min'])) ?>° · <?= e($zi['descriere']) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
    <p class="muted">Sursa: Open-Meteo, date preluate și interpretate de server (nu embed).</p>
<?php endif; ?>
