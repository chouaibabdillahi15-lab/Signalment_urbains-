<?php
// Rapport imprimable : « Imprimer » puis « Enregistrer au format PDF ».
require_once __DIR__ . '/../includes/security.php';
$user = require_role(['agent', 'admin']);

$statut = (string)($_GET['statut'] ?? '');
$q      = trim((string)($_GET['q'] ?? ''));

$where = ['1=1'];
$params = [];
if (isset(STATUTS[$statut])) { $where[] = 's.statut = ?'; $params[] = $statut; }
if ($q !== '') {
    $like = '%' . addcslashes($q, '\\%_') . '%';
    $where[] = '(s.titre LIKE ? OR s.description LIKE ?)';
    array_push($params, $like, $like);
}
$w = implode(' AND ', $where);

$st = db()->prepare(
    "SELECT s.id, s.titre, s.statut, s.priorite, s.created_at, c.nom categorie, qu.nom quartier, u.nom auteur, a.nom agent
     FROM signalements s
     JOIN categories c ON c.id = s.categorie_id
     JOIN quartiers qu ON qu.id = s.quartier_id
     JOIN users u ON u.id = s.user_id
     LEFT JOIN users a ON a.id = s.agent_id
     WHERE $w ORDER BY s.created_at DESC LIMIT 1000"
);
$st->execute($params);
$rows = $st->fetchAll();

$count = array_fill_keys(array_keys(STATUTS), 0);
foreach ($rows as $r) { $count[$r['statut']]++; }

$pageTitle = 'Rapport des signalements';
require __DIR__ . '/../includes/header.php';
?>
<div class="no-print actions">
  <button class="btn" type="button" data-print>🖨 Imprimer / Enregistrer en PDF</button>
  <a class="btn btn-outline" href="<?= url('admin/reports.php') ?>">← Retour</a>
</div>

<h1>Rapport des signalements — Signalement de problèmes urbains</h1>
<p class="muted">Généré le <?= e(date('d/m/Y à H:i')) ?> par <?= e($user['nom']) ?>
  <?= isset(STATUTS[$statut]) ? ' · Filtre statut : ' . e(STATUTS[$statut]) : '' ?>
  <?= $q !== '' ? ' · Recherche : « ' . e($q) . ' »' : '' ?></p>

<section class="stats">
  <div class="stat"><strong><?= count($rows) ?></strong><span>Total</span></div>
  <?php foreach (STATUTS as $k => $v): ?>
    <div class="stat"><strong><?= (int)$count[$k] ?></strong><span><?= e($v) ?></span></div>
  <?php endforeach; ?>
</section>

<div class="table-wrap">
<table class="print-table">
  <thead><tr><th>#</th><th>Titre</th><th>Catégorie</th><th>Quartier</th><th>Auteur</th><th>Agent</th><th>Priorité</th><th>Statut</th><th>Date</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= (int)$r['id'] ?></td>
      <td><?= e($r['titre']) ?></td>
      <td><?= e($r['categorie']) ?></td>
      <td><?= e($r['quartier']) ?></td>
      <td><?= e($r['auteur']) ?></td>
      <td><?= e($r['agent']) ?></td>
      <td><?= e(PRIORITES[$r['priorite']]) ?></td>
      <td><?= e(STATUTS[$r['statut']]) ?></td>
      <td><?= e(date('d/m/Y', strtotime($r['created_at']))) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="9" class="muted">Aucun signalement.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
