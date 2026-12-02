<?php
require_once __DIR__ . '/includes/security.php';
$user = require_login();

$cats  = db()->query('SELECT id, nom, icone FROM categories ORDER BY nom')->fetchAll();
$quart = db()->query('SELECT id, nom FROM quartiers ORDER BY nom')->fetchAll();
$catIds   = array_column($cats, 'id');
$quartIds = array_column($quart, 'id');

$errors = [];
$old = ['titre' => '', 'description' => '', 'adresse' => '', 'categorie_id' => '', 'quartier_id' => '', 'latitude' => '', 'longitude' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach ($old as $k => $_) $old[$k] = trim((string)($_POST[$k] ?? ''));

    if (mb_strlen($old['titre']) < 5 || mb_strlen($old['titre']) > 150) $errors[] = 'Titre : 5 à 150 caractères.';
    if (mb_strlen($old['description']) < 10 || mb_strlen($old['description']) > 3000) $errors[] = 'Description : 10 à 3000 caractères.';
    if (mb_strlen($old['adresse']) > 255) $errors[] = 'Adresse trop longue.';
    if (!in_array((int)$old['categorie_id'], array_map('intval', $catIds), true)) $errors[] = 'Catégorie invalide.';
    if (!in_array((int)$old['quartier_id'], array_map('intval', $quartIds), true)) $errors[] = 'Quartier invalide.';

    [$lat, $lng, $gpsErr] = parse_gps($old['latitude'], $old['longitude']);
    if ($gpsErr) $errors[] = $gpsErr;
    elseif ($lat !== null) { $old['latitude'] = (string)$lat; $old['longitude'] = (string)$lng; }

    // Limite anti-spam : 10 signalements par heure
    $st = db()->prepare('SELECT COUNT(*) FROM signalements WHERE user_id = ? AND created_at > (NOW() - INTERVAL 1 HOUR)');
    $st->execute([$user['id']]);
    if ((int)$st->fetchColumn() >= 10) $errors[] = 'Limite atteinte : 10 signalements par heure.';

    $photo = null;
    if (!$errors) {
        try {
            $photo = save_image($_FILES['photo'] ?? ['error' => UPLOAD_ERR_NO_FILE]);
        } catch (RuntimeException $ex) {
            $errors[] = $ex->getMessage();
        }
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();
        $pdo->prepare(
            'INSERT INTO signalements (user_id, categorie_id, quartier_id, titre, description, adresse, latitude, longitude, photo)
             VALUES (?,?,?,?,?,?,?,?,?)'
        )->execute([$user['id'], (int)$old['categorie_id'], (int)$old['quartier_id'], $old['titre'],
                    $old['description'], $old['adresse'] ?: null, $lat, $lng, $photo]);
        $id = (int)$pdo->lastInsertId();
        $pdo->prepare('INSERT INTO historique_statuts (signalement_id, user_id, ancien_statut, nouveau_statut) VALUES (?,?,NULL,?)')
            ->execute([$id, $user['id'], 'nouveau']);
        $pdo->commit();
        flash('success', 'Signalement envoyé. Merci !');
        redirect('report_view.php?id=' . $id);
    }
}

$pageTitle = 'Nouveau signalement';
require __DIR__ . '/includes/header.php';
?>
<div class="report-page">
  <div class="report-hero">
    <div class="report-hero-icon">📢</div>
    <div>
      <h1>Nouveau signalement</h1>
      <p>Décrivez le problème, indiquez où il se trouve et ajoutez une photo. Les équipes de la ville le traiteront.</p>
    </div>
  </div>

  <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

  <form method="post" enctype="multipart/form-data" class="report-form">
    <?= csrf_field() ?>

    <section class="step step-1">
      <div class="step-head"><span class="step-num">1</span><div><h2>Quel est le problème ?</h2><p class="muted small">Un titre court et clair aide à traiter plus vite.</p></div></div>
      <label>✏️ Titre <input name="titre" value="<?= e($old['titre']) ?>" required maxlength="150" placeholder="Ex. : Lampadaire éteint devant l'école"></label>
      <div class="grid2">
        <label>🏷️ Catégorie
          <select name="categorie_id" required>
            <option value="">— Choisir —</option>
            <?php foreach ($cats as $c): ?>
              <option value="<?= (int)$c['id'] ?>" <?= (string)$c['id'] === $old['categorie_id'] ? 'selected' : '' ?>><?= e($c['icone'] . ' ' . $c['nom']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>🏘️ Quartier
          <select name="quartier_id" required>
            <option value="">— Choisir —</option>
            <?php foreach ($quart as $q): ?>
              <option value="<?= (int)$q['id'] ?>" <?= (string)$q['id'] === $old['quartier_id'] ? 'selected' : '' ?>><?= e($q['nom']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
      <label>📝 Description <textarea name="description" rows="5" required maxlength="3000" placeholder="Depuis quand ? Est-ce dangereux ? Donnez tous les détails utiles."><?= e($old['description']) ?></textarea></label>
    </section>

    <section class="step step-2">
      <div class="step-head"><span class="step-num">2</span><div><h2>Où se trouve-t-il ?</h2><p class="muted small">Une adresse ou un point de repère, et si possible votre position GPS.</p></div></div>
      <label>📍 Adresse / point de repère <input name="adresse" value="<?= e($old['adresse']) ?>" maxlength="255" placeholder="Ex. : près de la mosquée, rue 12"></label>
      <div class="grid2">
        <label>🧭 Latitude <input id="lat" name="latitude" value="<?= e($old['latitude']) ?>" inputmode="decimal" placeholder="11.5721"></label>
        <label>🧭 Longitude <input id="lng" name="longitude" value="<?= e($old['longitude']) ?>" inputmode="decimal" placeholder="43.1456"></label>
      </div>
      <button type="button" class="btn btn-gps" id="gps-btn">📍 Utiliser ma position GPS</button>
      <p id="gps-msg" class="muted small"></p>
    </section>

    <section class="step step-3">
      <div class="step-head"><span class="step-num">3</span><div><h2>Ajoutez une photo</h2><p class="muted small">Facultatif, mais très utile. JPG, PNG ou WEBP, 3 Mo maximum.</p></div></div>
      <label class="drop" for="photo-input">
        <span class="drop-icon">📸</span>
        <span class="drop-text"><strong>Touchez pour choisir une photo</strong><small id="photo-name">Aucune photo choisie</small></span>
        <input id="photo-input" type="file" name="photo" accept="image/jpeg,image/png,image/webp">
      </label>
      <img id="photo-preview" class="photo-preview" alt="Aperçu de la photo" hidden>
    </section>

    <button class="btn btn-block" type="submit">🚀 Envoyer le signalement</button>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
