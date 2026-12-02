<?php
require_once __DIR__ . '/includes/security.php';
$user = require_login();

$perPage = 10;
$page = page_number();

$st = db()->prepare('SELECT COUNT(*) FROM signalements WHERE user_id = ?');
$st->execute([$user['id']]);
$total = (int)$st->fetchColumn();

$st = db()->prepare(
    'SELECT s.id, s.titre, s.statut, s.created_at, c.nom categorie, q.nom quartier
     FROM signalements s
     JOIN categories c ON c.id = s.categorie_id
     JOIN quartiers q ON q.id = s.quartier_id
     WHERE s.user_id = ? ORDER BY s.created_at DESC, s.id DESC
     LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage)
);
$st->execute([$user['id']]);
$rows = $st->fetchAll();

$pageTitle = 'Mes signalements';
require __DIR__ . '/includes/header.php';
?>
<h1>Mes signalements</h1>
<?php if (!$rows): ?>
  <p class="muted">Vous n'avez encore rien signalé. <a href="<?= url('report_new.php') ?>">Faire un signalement</a></p>
<?php else: ?>
<div class="table-wrap">
<table>
  <thead><tr><th>#</th><th>Titre</th><th>Catégorie</th><th>Quartier</th><th>Statut</th><th>Date</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= (int)$r['id'] ?></td>
      <td><a href="<?= url('report_view.php?id=' . (int)$r['id']) ?>"><?= e($r['titre']) ?></a></td>
      <td><?= e($r['categorie']) ?></td>
      <td><?= e($r['quartier']) ?></td>
      <td><?= badge($r['statut']) ?></td>
      <td><?= e(date('d/m/Y', strtotime($r['created_at']))) ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?= pager($total, $perPage, $page) ?>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
