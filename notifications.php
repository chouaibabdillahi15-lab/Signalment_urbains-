<?php
require_once __DIR__ . '/includes/security.php';
$user = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        db()->prepare('DELETE FROM notifications WHERE user_id = ?')->execute([$user['id']]);
        flash('success', 'Notifications effacées.');
    } catch (Throwable $e) {
        flash('error', 'Table des notifications absente : exécutez database/migration_v2.sql.');
    }
    redirect('notifications.php');
}

$rows = [];
$missing = false;
try {
    $st = db()->prepare('SELECT id, signalement_id, message, lu, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 50');
    $st->execute([$user['id']]);
    $rows = $st->fetchAll();
    // Tout est marqué comme lu à l'ouverture de la page (après lecture de la liste)
    db()->prepare('UPDATE notifications SET lu = 1 WHERE user_id = ? AND lu = 0')->execute([$user['id']]);
} catch (Throwable $e) {
    $missing = true;
}

$pageTitle = 'Notifications';
require __DIR__ . '/includes/header.php';
?>
<h1>🔔 Notifications</h1>
<?php if ($missing): ?>
  <div class="alert alert-error">La table des notifications n'existe pas encore. Importez <strong>database/migration_v2.sql</strong> dans phpMyAdmin.</div>
<?php elseif (!$rows): ?>
  <p class="muted">Aucune notification. Vous serez prévenu ici quand le statut de l'un de vos signalements change.</p>
<?php else: ?>
  <div class="notif-list">
  <?php foreach ($rows as $n): ?>
    <div class="notif <?= $n['lu'] ? '' : 'notif-new' ?>">
      <div>
        <?php if ($n['signalement_id']): ?>
          <a href="<?= url('report_view.php?id=' . (int)$n['signalement_id']) ?>"><?= e($n['message']) ?></a>
        <?php else: ?>
          <?= e($n['message']) ?>
        <?php endif; ?>
        <div class="muted small"><?= e(date('d/m/Y H:i', strtotime($n['created_at']))) ?></div>
      </div>
      <?php if (!$n['lu']): ?><span class="tag">Nouveau</span><?php endif; ?>
    </div>
  <?php endforeach; ?>
  </div>
  <form method="post" data-confirm="Effacer toutes vos notifications ?">
    <?= csrf_field() ?>
    <button class="btn btn-small btn-outline" type="submit">Tout effacer</button>
  </form>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
