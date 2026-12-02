<?php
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

$perPage = 15;
$page = page_number();

$st = db()->prepare("SELECT COUNT(*) FROM signalements s WHERE $w");
$st->execute($params);
$total = (int)$st->fetchColumn();

$st = db()->prepare(
    "SELECT s.id, s.titre, s.statut, s.priorite, s.created_at, c.nom categorie, qu.nom quartier, u.nom auteur
     FROM signalements s
     JOIN categories c ON c.id = s.categorie_id
     JOIN quartiers qu ON qu.id = s.quartier_id
     JOIN users u ON u.id = s.user_id
     WHERE $w
     ORDER BY FIELD(s.priorite,'haute','moyenne','basse'), s.created_at DESC
     LIMIT $perPage OFFSET " . (($page - 1) * $perPage)
);
$st->execute($params);
$rows = $st->fetchAll();

$exportQuery = http_build_query(array_filter(['statut' => $statut, 'q' => $q], fn($v) => $v !== ''));

$pageTitle = 'Signalements';
require __DIR__ . '/../includes/header.php';
?>
<h1>Signalements</h1>
<form method="get" class="filters">
  <input name="q" placeholder="Rechercher…" value="<?= e($q) ?>" maxlength="100">
  <select name="statut">
    <option value="">Tous les statuts</option>
    <?php foreach (STATUTS as $k => $v): ?>
      <option value="<?= e($k) ?>" <?= $k === $statut ? 'selected' : '' ?>><?= e($v) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-small" type="submit">Filtrer</button>
  <a class="btn btn-small btn-outline" href="<?= url('admin/export.php' . ($exportQuery ? '?' . $exportQuery : '')) ?>">⬇ Export Excel (CSV)</a>
  <a class="btn btn-small btn-outline" href="<?= url('admin/print.php' . ($exportQuery ? '?' . $exportQuery : '')) ?>">🖨 Rapport PDF</a>
</form>

<div class="table-wrap">
<table>
  <thead><tr><th>#</th><th>Titre</th><th>Catégorie</th><th>Quartier</th><th>Auteur</th><th>Priorité</th><th>Statut</th><th>Date</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= (int)$r['id'] ?></td>
      <td><a href="<?= url('admin/report_edit.php?id=' . (int)$r['id']) ?>"><?= e($r['titre']) ?></a></td>
      <td><?= e($r['categorie']) ?></td>
      <td><?= e($r['quartier']) ?></td>
      <td><?= e($r['auteur']) ?></td>
      <td><?= e(PRIORITES[$r['priorite']]) ?></td>
      <td><?= badge($r['statut']) ?></td>
      <td><?= e(date('d/m/Y', strtotime($r['created_at']))) ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="8" class="muted">Aucun résultat.</td></tr><?php endif; ?>
  </tbody>
</table>
</div>
<?= pager($total, $perPage, $page) ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
