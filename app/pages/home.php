<?php
// Pagina principala: hero, statistici publice si competitiile active.
$competitiiActive = db_query(
    "SELECT c.*, s.nume AS sport_nume FROM competitii c
     JOIN sporturi s ON s.id = c.sport_id
     WHERE c.status IN ('deschisa', 'in_desfasurare')
     ORDER BY c.data_start LIMIT 6"
);
$nrCompetitii = db_count('competitii');
$nrSportivi = db_count('users', ['rol' => 'sportiv']);
$nrInscrieri = db_count('inscrieri');
?>
<section class="hero">
    <h1>Concursuri sportive, organizate simplu.</h1>
    <p>Arena este platforma unde organizatorii publică competiții, sportivii se înscriu online,
       iar rezultatele și clasamentele sunt disponibile pentru toată lumea.</p>
    <?php if (!is_logged_in()): ?>
        <a class="btn" href="<?= e(url('register')) ?>">Creează-ți cont de sportiv</a>
    <?php else: ?>
        <a class="btn" href="<?= e(url('competitii')) ?>">Vezi competițiile</a>
    <?php endif; ?>
</section>

<div class="stat-row">
    <div class="stat"><div class="value"><?= $nrCompetitii ?></div><div class="label">competiții găzduite</div></div>
    <div class="stat"><div class="value"><?= $nrSportivi ?></div><div class="label">sportivi înregistrați</div></div>
    <div class="stat"><div class="value"><?= $nrInscrieri ?></div><div class="label">înscrieri procesate</div></div>
</div>

<h2>Competiții în curs</h2>
<?php if (!$competitiiActive): ?>
    <p class="muted">Momentan nu există competiții active. Revino curând!</p>
<?php endif; ?>
<div class="grid">
    <?php foreach ($competitiiActive as $c): ?>
        <article class="card">
            <h3><a href="<?= e(url('competitie', ['id' => $c['id']])) ?>"><?= e($c['nume']) ?></a></h3>
            <p class="meta"><?= e($c['sport_nume']) ?> · <?= e($c['locatie']) ?> ·
                <?= e(format_date($c['data_start'])) ?>–<?= e(format_date($c['data_sfarsit'])) ?></p>
            <span class="status status-<?= e($c['status']) ?>"><?= e(status_label($c['status'])) ?></span>
        </article>
    <?php endforeach; ?>
</div>

<h2>Prezentare video</h2>
<div class="video-wrap">
    <!-- Element multimedia cerut de proiect: video servit local, fara iframe extern. -->
    <video controls preload="metadata" poster="assets/img/poster.svg">
        <source src="assets/media/prezentare.mp4" type="video/mp4">
        Browserul tău nu suportă redarea video.
    </video>
</div>
