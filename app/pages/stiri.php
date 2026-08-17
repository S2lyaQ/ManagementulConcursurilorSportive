<?php
// Stiri sportive agregate din RSS extern — continut parsat si remodelat
// server-side (cerinta de integrare a informatiilor externe).
$stiri = stiri_sportive(12);
?>
<h1>Știri din sport</h1>
<p class="muted">Titluri agregate automat din fluxul RSS DigiSport, actualizate la maximum 30 de minute.</p>
<?php if (!$stiri): ?>
    <p class="muted">Sursa de știri nu este disponibilă momentan. Încearcă mai târziu.</p>
<?php endif; ?>
<div class="grid">
    <?php foreach ($stiri as $stire): ?>
        <article class="card">
            <h3><a href="<?= e($stire['link']) ?>" rel="noopener nofollow" target="_blank"><?= e($stire['titlu']) ?></a></h3>
            <p class="meta"><?= e($stire['data']) ?></p>
            <p><?= e($stire['descriere']) ?>…</p>
        </article>
    <?php endforeach; ?>
</div>
