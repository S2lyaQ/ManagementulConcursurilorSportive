<?php
// Statisticile site-ului (website analytics propriu) + participare sportiva.
$sumar = stats_summary();
$perPagina = stats_per_page();
$perZi = stats_per_day(14);
$participare = statistici_participare();
$maxAccesari = max(array_column($perZi, 'accesari') ?: [1]);
?>
<h1>Statistici site</h1>

<div class="stat-row">
    <div class="stat"><div class="value"><?= $sumar['accesari_azi'] ?></div><div class="label">accesări azi</div></div>
    <div class="stat"><div class="value"><?= $sumar['vizitatori_azi'] ?></div><div class="label">vizitatori unici azi</div></div>
    <div class="stat"><div class="value"><?= $sumar['total_accesari'] ?></div><div class="label">accesări în total</div></div>
    <div class="stat"><div class="value"><?= $sumar['vizitatori_total'] ?></div><div class="label">vizitatori unici (total)</div></div>
</div>

<h2>Accesări în ultimele 14 zile</h2>
<div class="chart-wrap">
    <div class="bar-chart">
        <?php foreach ($perZi as $zi): ?>
            <div class="bar" style="height:<?= (int)(100 * $zi['accesari'] / $maxAccesari) ?>%">
                <em><?= (int)$zi['accesari'] ?></em>
                <span><?= e(date('d.m', strtotime($zi['zi']))) ?></span>
            </div>
        <?php endforeach; ?>
        <?php if (!$perZi): ?><p class="muted">Încă nu există date de trafic.</p><?php endif; ?>
    </div>
</div>

<h2>Cele mai accesate pagini</h2>
<?php render_table($perPagina, [
    'pagina'     => 'Pagina',
    'accesari'   => 'Accesări',
    'vizitatori' => 'Vizitatori unici',
]); ?>

<h2>Participare pe sporturi</h2>
<?php render_table($participare, [
    'sport'      => 'Sport',
    'competitii' => 'Competiții',
    'inscrieri'  => 'Înscrieri',
]); ?>
<p><a class="btn btn-outline" href="<?= e(url('export', ['tip' => 'statistici', 'format' => 'xlsx'])) ?>">Export statistici (Excel)</a></p>
