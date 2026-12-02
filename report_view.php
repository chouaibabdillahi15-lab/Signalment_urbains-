<?php
require_once __DIR__ . '/includes/security.php';
$user = require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { http_response_code(404); exit('Signalement introuvable.'); }

$st = db()->prepare(
    'SELECT s.*, c.nom categorie, c.icone, q.nom quartier, u.nom auteur, a.nom agent
     FROM signalements s
     JOIN categories c ON c.id = s.categorie_id
     JOIN quartiers q ON q.id = s.quartier_id
     JOIN users u ON u.id = s.user_id
     LEFT JOIN users a ON a.id = s.agent_id
     WHERE s.id = ?'
);
$st->execute([$id]);
$s = $st->fetch();

// Contrôle d'accès : le propriétaire ou le personnel uniquement
if (!$s || ((int)$s['user_id'] !== (int)$user['id'] && !is_staff($user))) {
    http_response_code(404);
    exit('Signalement introuvable.');
}

// Actions rapides (équipe) et ajout d'un commentaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? 'comment');

    if (in_array($action, ['take', 'resolve'], true)) {
        if (!is_staff($user)) { http_response_code(403); exit('Accès interdit.'); }
        if ($action === 'take') {
            change_statut($id, $s['statut'], 'en_cours', (int)$user['id'], (int)$user['id']);
            flash('success', 'Signalement pris en charge : statut « En cours ».');
        } else {
            change_statut($id, $s['statut'], 'resolu', (int)$user['id']);
            flash('success', 'Signalement marqué comme résolu.');
        }
        redirect('report_view.php?id=' . $id);
    }

    $txt = trim((string)($_POST['contenu'] ?? ''));
    if (mb_strlen($txt) >= 2 && mb_strlen($txt) <= 1000) {
        db()->prepare('INSERT INTO commentaires (signalement_id, user_id, contenu) VALUES (?,?,?)')
            ->execute([$id, $user['id'], $txt]);
        // Automatique : la 1re réponse de l'équipe passe un signalement « Nouveau » en « En cours »
        if (is_staff($user) && $s['statut'] === 'nouveau') {
            change_statut($id, 'nouveau', 'en_cours', (int)$user['id'], (int)$user['id']);
        }
        // Notification à l'auteur quand l'équipe répond
        if (is_staff($user)) {
            notify_owner($id, (int)$user['id'], 'L\'équipe a répondu sur votre signalement « %s ».');
        }
        flash('success', 'Commentaire ajouté.');
    } else {
        flash('error', 'Commentaire : 2 à 1000 caractères.');
    }
    redirect('report_view.php?id=' . $id);
}

$com = db()->prepare(
    'SELECT c.contenu, c.created_at, u.nom, u.role FROM commentaires c
     JOIN users u ON u.id = c.user_id WHERE c.signalement_id = ? ORDER BY c.created_at'
);
$com->execute([$id]);
$comments = $com->fetchAll();

$his = db()->prepare(
    'SELECT h.*, u.nom FROM historique_statuts h JOIN users u ON u.id = h.user_id
     WHERE h.signalement_id = ? ORDER BY h.created_at'
);
$his->execute([$id]);
$history = $his->fetchAll();

$pageTitle = $s['titre'];
require __DIR__ . '/includes/header.php';
?>
<article class="detail">
  <div class="card-top"><h1><?= e($s['icone'] . ' ' . $s['titre']) ?></h1><?= badge($s['statut']) ?></div>
  <p class="muted"><?= e($s['categorie']) ?> · <?= e($s['quartier']) ?> · Priorité <?= e(PRIORITES[$s['priorite']]) ?> · <?= e(date('d/m/Y H:i', strtotime($s['created_at']))) ?></p>
  <p><?= nl2br(e($s['description'])) ?></p>
  <?php if ($s['adresse']): ?><p><strong>Adresse :</strong> <?= e($s['adresse']) ?></p><?php endif; ?>
  <?php if ($s['latitude'] !== null): ?>
    <p><strong>GPS :</strong> <?= e((string)$s['latitude']) ?>, <?= e((string)$s['longitude']) ?>
      — <a target="_blank" rel="noopener" href="https://www.google.com/maps?q=<?= urlencode((string)$s['latitude']) ?>,<?= urlencode((string)$s['longitude']) ?>">📍 Voir sur Google Maps</a>
      · <a target="_blank" rel="noopener" href="https://www.openstreetmap.org/?mlat=<?= urlencode((string)$s['latitude']) ?>&amp;mlon=<?= urlencode((string)$s['longitude']) ?>#map=18/<?= urlencode((string)$s['latitude']) ?>/<?= urlencode((string)$s['longitude']) ?>">OpenStreetMap</a></p>
  <?php endif; ?>
  <?php if ($s['photo']): ?>
    <img class="photo" src="<?= url('uploads/' . rawurlencode($s['photo'])) ?>" alt="Photo du signalement">
  <?php endif; ?>
  <p class="muted small">Signalé par <?= e($s['auteur']) ?><?= $s['agent'] ? ' · Agent assigné : ' . e($s['agent']) : '' ?></p>
</article>

<?php if ((int)$s['user_id'] === (int)$user['id'] && $s['statut'] === 'nouveau'): ?>
  <div class="actions">
    <a class="btn btn-small btn-outline" href="<?= url('my_edit.php?id=' . (int)$s['id']) ?>">✏ Modifier</a>
    <form method="post" action="<?= url('my_edit.php?id=' . (int)$s['id']) ?>" class="inline" data-confirm="Supprimer définitivement ce signalement ?">
      <?= csrf_field() ?><input type="hidden" name="action" value="delete">
      <button class="btn btn-small btn-danger" type="submit">🗑 Supprimer</button>
    </form>
  </div>
<?php endif; ?>

<?php if (is_staff($user)): ?>
  <div class="actions">
    <?php if ($s['statut'] === 'nouveau'): ?>
      <form method="post" class="inline">
        <?= csrf_field() ?><input type="hidden" name="action" value="take">
        <button class="btn btn-small" type="submit">▶ Prendre en charge (En cours)</button>
      </form>
    <?php endif; ?>
    <?php if (in_array($s['statut'], ['nouveau', 'en_cours'], true)): ?>
      <form method="post" class="inline">
        <?= csrf_field() ?><input type="hidden" name="action" value="resolve">
        <button class="btn btn-small" type="submit">✔ Marquer comme résolu</button>
      </form>
    <?php endif; ?>
    <a class="btn btn-small btn-outline" href="<?= url('admin/report_edit.php?id=' . (int)$s['id']) ?>">Gérer / priorité</a>
  </div>
<?php endif; ?>

<h2>Historique</h2>
<ul class="timeline">
<?php foreach ($history as $h): ?>
  <li><?= e(date('d/m/Y H:i', strtotime($h['created_at']))) ?> — <?= badge($h['nouveau_statut']) ?> <span class="muted small">par <?= e($h['nom']) ?></span></li>
<?php endforeach; ?>
</ul>

<h2>Commentaires</h2>
<?php foreach ($comments as $c): ?>
  <div class="comment">
    <strong><?= e($c['nom']) ?></strong><?= $c['role'] !== 'citoyen' ? ' <span class="tag">Équipe</span>' : '' ?>
    <span class="muted small"> · <?= e(date('d/m/Y H:i', strtotime($c['created_at']))) ?></span>
    <p><?= nl2br(e($c['contenu'])) ?></p>
  </div>
<?php endforeach; ?>
<?php if (!$comments): ?><p class="muted">Aucun commentaire.</p><?php endif; ?>

<form method="post" class="form-box wide">
  <?= csrf_field() ?>
  <label>Ajouter un commentaire <textarea name="contenu" rows="3" required maxlength="1000"></textarea></label>
  <button class="btn btn-small" type="submit">Publier</button>
</form>
<?php require __DIR__ . '/includes/footer.php'; ?>
