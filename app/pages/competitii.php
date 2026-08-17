<?php
// Lista publica de competitii, cu cautare, filtrare si paginare.
// Parametrii GET (q, sport_id, status, p) persista intre cereri.
$sporturi = db_select('sporturi', [], ['order' => 'nume']);
$optiuniSport = array_column($sporturi, 'nume', 'id');

$filtre = [
    'q'        => trim($_GET['q'] ?? ''),
    'sport_id' => (int)($_GET['sport_id'] ?? 0),
    'status'   => in_array($_GET['status'] ?? '', ['deschisa', 'in_desfasurare', 'incheiata'], true) ? $_GET['status'] : '',
];
$perPage = 9;
$pagina = max(1, (int)($_GET['p'] ?? 1));
[$competitii, $total] = competitii_cauta($filtre, $perPage, $pagina);
?>
<h1>Competiții</h1>

<form method="get" action="index.php" class="filter-bar">
    <input type="hidden" name="page" value="competitii">
    <label class="form-field">Caută
        <input type="text" name="q" value="<?= e($filtre['q']) ?>" placeholder="nume sau locație"></label>
    <label class="form-field">Sport
        <select name="sport_id">
            <option value="">Toate</option>
            <?php foreach ($optiuniSport as $id => $nume): ?>
                <option value="<?= $id ?>" <?= $filtre['sport_id'] === (int)$id ? 'selected' : '' ?>><?= e($nume) ?></option>
            <?php endforeach; ?>
        </select></label>
    <label class="form-field">Status
        <select name="status">
            <option value="">Toate</option>
            <?php foreach (['deschisa', 'in_desfasurare', 'incheiata'] as $st): ?>
                <option value="<?= $st ?>" <?= $filtre['status'] === $st ? 'selected' : '' ?>><?= e(status_label($st)) ?></option>
            <?php endforeach; ?>
        </select></label>
    <button type="submit" class="btn btn-primary">Filtrează</button>
</form>

<p class="muted"><?= $total ?> competiții găsite.</p>
<div class="grid">
    <?php foreach ($competitii as $c): ?>
        <article class="card">
            <h3><a href="<?= e(url('competitie', ['id' => $c['id']])) ?>"><?= e($c['nume']) ?></a></h3>
            <p class="meta"><?= e($c['sport_nume']) ?> · <?= e($c['locatie']) ?><br>
                <?= e(format_date($c['data_start'])) ?>–<?= e(format_date($c['data_sfarsit'])) ?> ·
                <?= (int)$c['nr_probe'] ?> probe<br>
                Organizator: <?= e($c['organizator_nume']) ?></p>
            <span class="status status-<?= e($c['status']) ?>"><?= e(status_label($c['status'])) ?></span>
        </article>
    <?php endforeach; ?>
</div>
<?php render_pagination($total, $perPage, $pagina); ?>
