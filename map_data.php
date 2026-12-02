<?php
// Données de la carte (JSON) : uniquement les infos publiques, sans nom d'auteur.
require_once __DIR__ . '/includes/security.php';

$rows = db()->query(
    'SELECT s.id, s.titre, s.statut, s.created_at, s.latitude, s.longitude,
            c.nom categorie, c.icone, q.nom quartier
     FROM signalements s
     JOIN categories c ON c.id = s.categorie_id
     JOIN quartiers q ON q.id = s.quartier_id
     WHERE s.latitude IS NOT NULL AND s.longitude IS NOT NULL
     ORDER BY s.created_at DESC LIMIT 1000'
)->fetchAll();

$out = [];
foreach ($rows as $r) {
    $out[] = [
        'id'        => (int)$r['id'],
        'titre'     => $r['titre'],
        'statut'    => $r['statut'],
        'statut_lb' => STATUTS[$r['statut']] ?? $r['statut'],
        'categorie' => $r['icone'] . ' ' . $r['categorie'],
        'quartier'  => $r['quartier'],
        'date'      => date('d/m/Y', strtotime($r['created_at'])),
        'lat'       => (float)$r['latitude'],
        'lng'       => (float)$r['longitude'],
    ];
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
