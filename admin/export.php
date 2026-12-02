<?php
// Export CSV (s'ouvre directement dans Excel). Réservé à l'équipe.
require_once __DIR__ . '/../includes/security.php';
require_role(['agent', 'admin']);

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

$st = db()->prepare(
    'SELECT s.id, s.titre, s.description, c.nom categorie, qu.nom quartier, s.statut, s.priorite,
            u.nom auteur, a.nom agent, s.adresse, s.latitude, s.longitude, s.created_at, s.updated_at
     FROM signalements s
     JOIN categories c ON c.id = s.categorie_id
     JOIN quartiers qu ON qu.id = s.quartier_id
     JOIN users u ON u.id = s.user_id
     LEFT JOIN users a ON a.id = s.agent_id
     WHERE ' . implode(' AND ', $where) . ' ORDER BY s.created_at DESC'
);
$st->execute($params);

// Protection contre l'injection de formules Excel (=, +, -, @ en début de cellule)
function csv_safe($v): string
{
    $v = (string)$v;
    return ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) ? "'" . $v : $v;
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="signalements_' . date('Y-m-d_H-i') . '.csv"');
header('Cache-Control: no-store');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");   // BOM UTF-8 : accents corrects dans Excel
fputcsv($out, ['ID', 'Titre', 'Description', 'Catégorie', 'Quartier', 'Statut', 'Priorité', 'Auteur', 'Agent', 'Adresse', 'Latitude', 'Longitude', 'Créé le', 'Mis à jour le'], ';', '"', '\\');
while ($r = $st->fetch()) {
    fputcsv($out, [
        $r['id'], csv_safe($r['titre']), csv_safe($r['description']), csv_safe($r['categorie']), csv_safe($r['quartier']),
        STATUTS[$r['statut']] ?? $r['statut'], PRIORITES[$r['priorite']] ?? $r['priorite'],
        csv_safe($r['auteur']), csv_safe($r['agent']), csv_safe($r['adresse']),
        $r['latitude'], $r['longitude'], $r['created_at'], $r['updated_at'],
    ], ';', '"', '\\');
}
fclose($out);
