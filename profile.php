<?php
require_once __DIR__ . '/includes/security.php';
$user = require_login();

$errors = [];
$st = db()->prepare('SELECT nom, email, telephone, role, created_at FROM users WHERE id = ?');
$st->execute([$user['id']]);
$me = $st->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'info') {
        $nom = trim((string)($_POST['nom'] ?? ''));
        $tel = trim((string)($_POST['telephone'] ?? ''));
        if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) $errors[] = 'Nom invalide (2 à 100 caractères).';
        if ($tel !== '' && !preg_match('/^[0-9 +().-]{6,30}$/', $tel)) $errors[] = 'Téléphone invalide.';
        if (!$errors) {
            db()->prepare('UPDATE users SET nom = ?, telephone = ? WHERE id = ?')->execute([$nom, $tel ?: null, $user['id']]);
            flash('success', 'Profil mis à jour.');
            redirect('profile.php');
        }
        $me['nom'] = $nom;
        $me['telephone'] = $tel;
    }

    if ($action === 'password') {
        $cur  = (string)($_POST['current'] ?? '');
        $new  = (string)($_POST['password'] ?? '');
        $new2 = (string)($_POST['password2'] ?? '');
        $st = db()->prepare('SELECT mot_de_passe FROM users WHERE id = ?');
        $st->execute([$user['id']]);
        $hash = (string)$st->fetchColumn();
        if (!password_verify($cur, $hash)) $errors[] = 'Mot de passe actuel incorrect.';
        if (!password_ok($new)) $errors[] = 'Nouveau mot de passe : 8 caractères minimum, avec au moins une lettre et un chiffre.';
        if ($new !== $new2) $errors[] = 'Les nouveaux mots de passe ne correspondent pas.';
        if (!$errors) {
            db()->prepare('UPDATE users SET mot_de_passe = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true);
            flash('success', 'Mot de passe modifié.');
            redirect('profile.php');
        }
    }
}

$pageTitle = 'Mon profil';
require __DIR__ . '/includes/header.php';
?>
<?php $roleLabel = ['admin' => 'Administrateur', 'agent' => 'Agent', 'citoyen' => 'Citoyen'][$me['role']] ?? ucfirst($me['role']); ?>
<div class="profile-banner">
  <div class="profile-avatar"><?= e(mb_strtoupper(mb_substr($me['nom'], 0, 1))) ?></div>
  <div class="profile-id">
    <h1><?= e($me['nom']) ?></h1>
    <div class="profile-meta">
      <span class="chip-1">🎖️ <?= e($roleLabel) ?></span>
      <span class="chip-2">✉️ <?= e($me['email']) ?></span>
      <span class="chip-3">📅 Inscrit le <?= e(date('d/m/Y', strtotime($me['created_at']))) ?></span>
    </div>
  </div>
</div>
<?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

<div class="grid2">
  <form method="post" class="form-box wide">
    <?= csrf_field() ?><input type="hidden" name="action" value="info">
    <h2>👤 Mes informations</h2>
    <label>👤 Nom complet <input name="nom" value="<?= e($me['nom']) ?>" required maxlength="100"></label>
    <label>✉️ E-mail <input value="<?= e($me['email']) ?>" disabled></label>
    <label>📞 Téléphone <input name="telephone" value="<?= e($me['telephone']) ?>" maxlength="30"></label>
        <button class="btn" type="submit">Enregistrer</button>
  </form>

  <form method="post" class="form-box wide" autocomplete="off">
    <?= csrf_field() ?><input type="hidden" name="action" value="password">
    <h2>🔒 Changer le mot de passe</h2>
    <label>🔑 Mot de passe actuel <input type="password" name="current" required autocomplete="current-password"></label>
    <label>🔒 Nouveau mot de passe <input type="password" name="password" required minlength="8" autocomplete="new-password"></label>
    <label>🔐 Confirmer le nouveau mot de passe <input type="password" name="password2" required minlength="8" autocomplete="new-password"></label>
    <button class="btn" type="submit">Changer le mot de passe</button>
  </form>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
