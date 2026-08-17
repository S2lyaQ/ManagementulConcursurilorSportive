<?php
// Mesajele primite prin formularul de contact.
if (is_post_action('marcheaza_citit')) {
    db_update('mesaje_contact', ['citit' => 1], ['id' => (int)($_POST['mesaj_id'] ?? 0)]);
    redirect('admin-mesaje');
}
if (is_post_action('sterge_mesaj')) {
    db_delete('mesaje_contact', ['id' => (int)($_POST['mesaj_id'] ?? 0)]);
    set_flash('success', 'Mesajul a fost șters.');
    redirect('admin-mesaje');
}

$mesaje = db_select('mesaje_contact', [], ['order' => 'created_at DESC']);
$emailLog = db_select('email_log', [], ['order' => 'created_at DESC', 'limit' => 20]);
?>
<h1>Mesaje de contact</h1>
<?php foreach ($mesaje as $m): ?>
    <div class="card" style="margin-bottom:0.9rem;<?= $m['citit'] ? 'opacity:0.7' : '' ?>">
        <strong><?= e($m['subiect']) ?></strong>
        <?php if (!$m['citit']): ?><span class="badge">nou</span><?php endif; ?>
        <p class="meta"><?= e($m['nume']) ?> &lt;<?= e($m['email']) ?>&gt; · <?= e(format_date($m['created_at'], true)) ?></p>
        <p><?= nl2br(e($m['mesaj'])) ?></p>
        <a class="btn btn-small btn-outline" href="mailto:<?= e($m['email']) ?>?subject=Re: <?= e($m['subiect']) ?>">Răspunde pe email</a>
        <?php if (!$m['citit']): ?>
            <?= action_button('admin-mesaje', [], 'marcheaza_citit', 'Marchează citit', 'btn btn-small btn-outline', null, ['mesaj_id' => (int)$m['id']]) ?>
        <?php endif; ?>
        <?= action_button('admin-mesaje', [], 'sterge_mesaj', 'Șterge', 'btn btn-small btn-danger', 'Ștergi mesajul?', ['mesaj_id' => (int)$m['id']]) ?>
    </div>
<?php endforeach; ?>
<?php if (!$mesaje): ?><p class="muted">Nu există mesaje.</p><?php endif; ?>

<h2>Jurnal email-uri trimise de aplicație</h2>
<p class="muted">Fără SMTP configurat, email-urile rămân aici cu status „netrimis” (mod dezvoltare).</p>
<?php render_table($emailLog, [
    'destinatar' => 'Destinatar',
    'subiect'    => 'Subiect',
    'trimis'     => ['label' => 'Status', 'render' => fn($r) =>
        $r['trimis'] ? '<span class="status status-aprobata">trimis</span>' : '<span class="status status-in_asteptare">netrimis (dev)</span>'],
    'data'       => ['label' => 'Data', 'render' => fn($r) => e(format_date($r['created_at'], true))],
]); ?>
