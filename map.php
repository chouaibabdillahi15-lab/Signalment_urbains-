<?php
define('MAP_PAGE', true);   // autorise Leaflet + tuiles OpenStreetMap dans la politique de sécurité
require_once __DIR__ . '/includes/security.php';

$rows = db()->query(
    'SELECT s.id, s.titre, s.statut, s.created_at, s.latitude, s.longitude, c.nom categorie, q.nom quartier
     FROM signalements s
     JOIN categories c ON c.id = s.categorie_id
     JOIN quartiers q ON q.id = s.quartier_id
     WHERE s.latitude IS NOT NULL AND s.longitude IS NOT NULL
     ORDER BY s.created_at DESC LIMIT 100'
)->fetchAll();

$pageTitle = 'Carte des signalements';
$extraCss = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.css'];
$extraJs  = ['https://unpkg.com/leaflet@1.9.4/dist/leaflet.js', url('assets/js/map.js')];
require __DIR__ . '/includes/header.php';
?>
<h1>Carte des signalements</h1>
<p class="muted">Seuls les signalements avec une position GPS apparaissent sur la carte.</p>

<div class="map-filters">
  <?php foreach (STATUTS as $k => $v): ?>
    <label class="map-filter"><input type="checkbox" class="map-filter-input" value="<?= e($k) ?>" checked>
      <span class="dot dot-<?= e($k) ?>"></span> <?= e($v) ?></label>
  <?php endforeach; ?>
</div>
<div id="map" data-url="<?= e(url('map_data.php')) ?>"></div>
<p id="map-msg" class="muted small"></p>

<h2>Liste des signalements localisés</h2>
<?php if (!$rows): ?>
  <p class="muted">Aucun signalement n'a encore de position GPS.</p>
<?php else: ?>
<div class="table-wrap">
<table>
  <thead><tr><th>Titre</th><th>Catégorie</th><th>Quartier</th><th>Statut</th><th>Date</th><th>Carte</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e($r['titre']) ?></td>
      <td><?= e($r['categorie']) ?></td>
      <td><?= e($r['quartier']) ?></td>
      <td><?= badge($r['statut']) ?></td>
      <td><?= e(date('d/m/Y', strtotime($r['created_at']))) ?></td>
      <td><a target="_blank" rel="noopener" href="https://www.google.com/maps?q=<?= urlencode((string)$r['latitude']) ?>,<?= urlencode((string)$r['longitude']) ?>">Google Maps</a></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
