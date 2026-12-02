<?php
require_once __DIR__ . '/../includes/security.php';
$user = require_role(['agent', 'admin']);

$stats = db()->query(
    "SELECT COUNT(*) total, SUM(statut='nouveau') nouveaux, SUM(statut='en_cours') en_cours,
            SUM(statut='resolu') resolus, SUM(statut='rejete') rejetes FROM signalements"
)->fetch();

$parCat = db()->query(
    'SELECT c.icone, c.nom, COUNT(s.id) n FROM categories c
     LEFT JOIN signalements s ON s.categorie_id = c.id GROUP BY c.id ORDER BY n DESC'
)->fetchAll();

$parQuartier = db()->query(
    'SELECT q.nom, COUNT(s.id) n FROM quartiers q
     JOIN signalements s ON s.quartier_id = q.id GROUP BY q.id ORDER BY n DESC LIMIT 8'
)->fetchAll();

$max = max(1, ...array_map('intval', array_column($parCat, 'n')));

$pageTitle = 'Tableau de bord';
require __DIR__ . '/../includes/header.php';
?>
<h1>Tableau de bord</h1>
<section class="stats">
  <a class="stat" href="<?= url('admin/reports.php') ?>"><strong><?= (int)$stats['total'] ?></strong><span>Total</span></a>
  <a class="stat" href="<?= url('admin/reports.php?statut=nouveau') ?>"><strong><?= (int)$stats['nouveaux'] ?></strong><span>Nouveaux</span></a>
  <a class="stat" href="<?= url('admin/reports.php?statut=en_cours') ?>"><strong><?= (int)$stats['en_cours'] ?></strong><span>En cours</span></a>
  <a class="stat" href="<?= url('admin/reports.php?statut=resolu') ?>"><strong><?= (int)$stats['resolus'] ?></strong><span>Résolus</span></a>
  <a class="stat" href="<?= url('admin/reports.php?statut=rejete') ?>"><strong><?= (int)$stats['rejetes'] ?></strong><span>Rejetés</span></a>
</section>

<p>
  <a class="btn btn-small" href="<?= url('admin/reports.php') ?>">Gérer les signalements</a>
  <a class="btn btn-small btn-outline" href="<?= url('admin/export.php') ?>">⬇ Export Excel (CSV)</a>
  <a class="btn btn-small btn-outline" href="<?= url('admin/print.php') ?>">🖨 Rapport PDF</a>
  <?php if ($user['role'] === 'admin'): ?>
    <a class="btn btn-small btn-outline" href="<?= url('admin/users.php') ?>">Gérer les utilisateurs</a>
    <a class="btn btn-small btn-outline" href="<?= url('admin/settings.php') ?>">Catégories et quartiers</a>
  <?php endif; ?>
</p>

<div class="grid2">
  <div>
    <h2>Par catégorie</h2>
    <?php foreach ($parCat as $c): ?>
      <div class="bar-row">
        <span class="bar-label"><?= e($c['icone'] . ' ' . $c['nom']) ?></span>
        <span class="bar"><span class="bar-fill" data-w="<?= (int)round($c['n'] / $max * 100) ?>"></span></span>
        <span class="bar-n"><?= (int)$c['n'] ?></span>
      </div>
    <?php endforeach; ?>
  </div>
  <div>
    <h2>Quartiers les plus touchés</h2>
    <?php if (!$parQuartier): ?><p class="muted">Pas encore de données.</p><?php endif; ?>
    <ol>
      <?php foreach ($parQuartier as $q): ?>
        <li><?= e($q['nom']) ?> — <strong><?= (int)$q['n'] ?></strong></li>
      <?php endforeach; ?>
    </ol>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
