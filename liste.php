<?php
require_once __DIR__ . '/includes/security.php';

$q      = trim((string)($_GET['q'] ?? ''));
$cat    = (int)($_GET['categorie'] ?? 0);
$quart  = (int)($_GET['quartier'] ?? 0);
$statut = (string)($_GET['statut'] ?? '');

$where = ['1=1'];
$params = [];
if ($q !== '') {
    $like = '%' . addcslashes($q, '\\%_') . '%';
    $where[] = '(s.titre LIKE ? OR s.description LIKE ?)';
    array_push($params, $like, $like);
}
if ($cat > 0)   { $where[] = 's.categorie_id = ?'; $params[] = $cat; }
if ($quart > 0) { $where[] = 's.quartier_id = ?';  $params[] = $quart; }
if (isset(STATUTS[$statut])) { $where[] = 's.statut = ?'; $params[] = $statut; }
$w = implode(' AND ', $where);

$perPage = 12;
$page = page_number();

$st = db()->prepare("SELECT COUNT(*) FROM signalements s WHERE $w");
$st->execute($params);
$total = (int)$st->fetchColumn();

$st = db()->prepare(
    "SELECT s.id, s.titre, s.statut, s.created_at, c.nom categorie, c.icone, qu.nom quartier
     FROM signalements s
     JOIN categories c ON c.id = s.categorie_id
     JOIN quartiers qu ON qu.id = s.quartier_id
     WHERE $w ORDER BY s.created_at DESC, s.id DESC
     LIMIT $perPage OFFSET " . (($page - 1) * $perPage)
);
$st->execute($params);
$rows = $st->fetchAll();

$cats   = db()->query('SELECT id, nom, icone FROM categories ORDER BY nom')->fetchAll();
$quarts = db()->query('SELECT id, nom FROM quartiers ORDER BY nom')->fetchAll();

$pageTitle = 'Tous les signalements';
require __DIR__ . '/includes/header.php';
?>
<h1>Tous les signalements</h1>
<form method="get" class="filters">
  <input name="q" placeholder="Rechercher un mot…" value="<?= e($q) ?>" maxlength="100">
  <select name="categorie">
    <option value="0">Toutes les catégories</option>
    <?php foreach ($cats as $c): ?>
      <option value="<?= (int)$c['id'] ?>" <?= (int)$c['id'] === $cat ? 'selected' : '' ?>><?= e($c['icone'] . ' ' . $c['nom']) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="quartier">
    <option value="0">Tous les quartiers</option>
    <?php foreach ($quarts as $qu): ?>
      <option value="<?= (int)$qu['id'] ?>" <?= (int)$qu['id'] === $quart ? 'selected' : '' ?>><?= e($qu['nom']) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="statut">
    <option value="">Tous les statuts</option>
    <?php foreach (STATUTS as $k => $v): ?>
      <option value="<?= e($k) ?>" <?= $k === $statut ? 'selected' : '' ?>><?= e($v) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn btn-small" type="submit">Rechercher</button>
  <a class="btn btn-small btn-outline" href="<?= url('liste.php') ?>">Réinitialiser</a>
</form>

<?php if (!$rows): ?>
  <p class="muted">Aucun signalement ne correspond à votre recherche.</p>
<?php else: ?>
  <div class="cards">
  <?php foreach ($rows as $r): ?>
    <article class="card">
      <div class="card-top"><span class="icon"><?= e($r['icone']) ?></span><?= badge($r['statut']) ?></div>
      <h3><?= e($r['titre']) ?></h3>
      <p class="muted"><?= e($r['categorie']) ?> · <?= e($r['quartier']) ?></p>
      <p class="muted small"><?= e(date('d/m/Y H:i', strtotime($r['created_at']))) ?></p>
    </article>
  <?php endforeach; ?>
  </div>
  <?= pager($total, $perPage, $page) ?>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
