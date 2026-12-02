<?php
require_once __DIR__ . '/includes/security.php';
$user = require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { http_response_code(404); exit('Signalement introuvable.'); }

$st = db()->prepare('SELECT * FROM signalements WHERE id = ?');
$st->execute([$id]);
$s = $st->fetch();

// Seul l'auteur peut modifier / supprimer, et seulement tant que le statut est « Nouveau »
if (!$s || (int)$s['user_id'] !== (int)$user['id']) {
    http_response_code(404);
    exit('Signalement introuvable.');
}
if ($s['statut'] !== 'nouveau') {
    flash('error', 'Ce signalement est déjà pris en charge : il ne peut plus être modifié.');
    redirect('report_view.php?id=' . $id);
}

function remove_photo(?string $name): void
{
    if ($name && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name)) {
        @unlink(UPLOAD_DIR . $name);
    }
}

$cats  = db()->query('SELECT id, nom, icone FROM categories ORDER BY nom')->fetchAll();
$quart = db()->query('SELECT id, nom FROM quartiers ORDER BY nom')->fetchAll();
$catIds   = array_map('intval', array_column($cats, 'id'));
$quartIds = array_map('intval', array_column($quart, 'id'));

$errors = [];
$old = [
    'titre' => $s['titre'], 'description' => $s['description'], 'adresse' => (string)$s['adresse'],
    'categorie_id' => (string)$s['categorie_id'], 'quartier_id' => (string)$s['quartier_id'],
    'latitude' => $s['latitude'] === null ? '' : (string)$s['latitude'],
    'longitude' => $s['longitude'] === null ? '' : (string)$s['longitude'],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? 'save');

    if ($action === 'delete') {
        db()->prepare('DELETE FROM signalements WHERE id = ? AND user_id = ? AND statut = ?')->execute([$id, $user['id'], 'nouveau']);
        remove_photo($s['photo']);
        flash('success', 'Signalement supprimé.');
        redirect('my_reports.php');
    }

    foreach ($old as $k => $_) $old[$k] = trim((string)($_POST[$k] ?? ''));

    if (mb_strlen($old['titre']) < 5 || mb_strlen($old['titre']) > 150) $errors[] = 'Titre : 5 à 150 caractères.';
    if (mb_strlen($old['description']) < 10 || mb_strlen($old['description']) > 3000) $errors[] = 'Description : 10 à 3000 caractères.';
    if (mb_strlen($old['adresse']) > 255) $errors[] = 'Adresse trop longue.';
    if (!in_array((int)$old['categorie_id'], $catIds, true)) $errors[] = 'Catégorie invalide.';
    if (!in_array((int)$old['quartier_id'], $quartIds, true)) $errors[] = 'Quartier invalide.';

    [$lat, $lng, $gpsErr] = parse_gps($old['latitude'], $old['longitude']);
    if ($gpsErr) $errors[] = $gpsErr;
    elseif ($lat !== null) { $old['latitude'] = (string)$lat; $old['longitude'] = (string)$lng; }

    $newPhoto = null;
    if (!$errors) {
        try {
            $newPhoto = save_image($_FILES['photo'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    }

    if (!$errors) {
        $photo = $newPhoto ?? $s['photo'];
        db()->prepare(
            'UPDATE signalements SET titre=?, description=?, adresse=?, categorie_id=?, quartier_id=?, latitude=?, longitude=?, photo=?
             WHERE id = ? AND user_id = ? AND statut = ?'
        )->execute([$old['titre'], $old['description'], $old['adresse'] ?: null, (int)$old['categorie_id'], (int)$old['quartier_id'],
                    $lat, $lng, $photo, $id, $user['id'], 'nouveau']);
        if ($newPhoto !== null) remove_photo($s['photo']);
        flash('success', 'Signalement modifié.');
        redirect('report_view.php?id=' . $id);
    }
}

$pageTitle = 'Modifier le signalement';
require __DIR__ . '/includes/header.php';
?>
<div class="form-box wide">
  <h1>Modifier le signalement #<?= (int)$s['id'] ?></h1>
  <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?><input type="hidden" name="action" value="save">
    <label>Titre <input name="titre" value="<?= e($old['titre']) ?>" required maxlength="150"></label>
    <div class="grid2">
      <label>Catégorie
        <select name="categorie_id" required>
          <?php foreach ($cats as $c): ?>
            <option value="<?= (int)$c['id'] ?>" <?= (string)$c['id'] === $old['categorie_id'] ? 'selected' : '' ?>><?= e($c['icone'] . ' ' . $c['nom']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Quartier
        <select name="quartier_id" required>
          <?php foreach ($quart as $q): ?>
            <option value="<?= (int)$q['id'] ?>" <?= (string)$q['id'] === $old['quartier_id'] ? 'selected' : '' ?>><?= e($q['nom']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>
    <label>Description <textarea name="description" rows="5" required maxlength="3000"><?= e($old['description']) ?></textarea></label>
    <label>Adresse / point de repère <input name="adresse" value="<?= e($old['adresse']) ?>" maxlength="255"></label>
    <div class="grid2">
      <label>Latitude <input id="lat" name="latitude" value="<?= e($old['latitude']) ?>" inputmode="decimal"></label>
      <label>Longitude <input id="lng" name="longitude" value="<?= e($old['longitude']) ?>" inputmode="decimal"></label>
    </div>
    <button type="button" class="btn btn-outline btn-small" id="gps-btn">📍 Utiliser ma position GPS</button>
    <p id="gps-msg" class="muted small"></p>
    <?php if ($s['photo']): ?>
      <p class="muted small">Photo actuelle :</p>
      <img class="photo" src="<?= url('uploads/' . rawurlencode($s['photo'])) ?>" alt="Photo actuelle">
    <?php endif; ?>
    <label>Nouvelle photo (facultatif — remplace l'actuelle) <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
    <button class="btn" type="submit">Enregistrer les modifications</button>
    <a class="btn btn-outline" href="<?= url('report_view.php?id=' . (int)$s['id']) ?>">Annuler</a>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
