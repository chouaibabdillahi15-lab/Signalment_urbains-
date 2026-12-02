<?php
require_once __DIR__ . '/includes/security.php';
if (current_user()) redirect('index.php');

$errors = [];
$old = ['nom' => '', 'email' => '', 'telephone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old['nom']       = trim((string)($_POST['nom'] ?? ''));
    $old['email']     = strtolower(trim((string)($_POST['email'] ?? '')));
    $old['telephone'] = trim((string)($_POST['telephone'] ?? ''));
    $pass  = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['password2'] ?? '');

    if (mb_strlen($old['nom']) < 2 || mb_strlen($old['nom']) > 100) $errors[] = 'Nom invalide (2 à 100 caractères).';
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 150) $errors[] = 'Adresse e-mail invalide.';
    if ($old['telephone'] !== '' && !preg_match('/^[0-9 +().-]{6,30}$/', $old['telephone'])) $errors[] = 'Téléphone invalide.';
    if (!password_ok($pass)) $errors[] = 'Mot de passe : 8 caractères minimum, avec au moins une lettre et un chiffre.';
    if ($pass !== $pass2) $errors[] = 'Les mots de passe ne correspondent pas.';

    if (!$errors) {
        $st = db()->prepare('SELECT id FROM users WHERE email = ?');
        $st->execute([$old['email']]);
        if ($st->fetch()) {
            $errors[] = 'Un compte existe déjà avec cet e-mail.';
        } else {
            db()->prepare('INSERT INTO users (nom, email, telephone, mot_de_passe, role) VALUES (?,?,?,?,?)')
                ->execute([$old['nom'], $old['email'], $old['telephone'] ?: null, password_hash($pass, PASSWORD_DEFAULT), 'citoyen']);
            flash('success', 'Compte créé. Vous pouvez vous connecter.');
            redirect('login.php');
        }
    }
}

$pageTitle = 'Inscription';
$bodyClass = 'auth';
require __DIR__ . '/includes/header.php';
?>
<div class="auth-shell auth-shell-register">
  <section class="auth-showcase">
    <div class="auth-glow auth-glow-one"></div>
    <div class="auth-glow auth-glow-two"></div>
    <div class="auth-brand-mark">✦</div>
    <div class="auth-showcase-copy">
      <span class="eyebrow">REJOIGNEZ LA COMMUNAUTÉ</span>
      <h1>Votre ville.<br><span>Votre voix.</span></h1>
      <p>Créez votre espace citoyen et contribuez à rendre Djibouti-Ville plus agréable, plus sûre et plus réactive.</p>
    </div>
    <div class="auth-wave" aria-hidden="true"><span></span><span></span><span></span></div>
    <div class="auth-benefits">
      <div><strong>📸</strong><span>Ajoutez une photo</span></div>
      <div><strong>📍</strong><span>Partagez la position</span></div>
      <div><strong>🔔</strong><span>Recevez les notifications</span></div>
    </div>
  </section>

  <section class="auth-card-wrap">
    <div class="auth-card">
      <div class="auth-card-head">
        <div>
          <span class="auth-mini-label">NOUVEAU COMPTE</span>
          <h2>Créer un compte</h2>
          <p>Quelques informations suffisent pour commencer.</p>
        </div>
        <div class="auth-card-icon">✦</div>
      </div>

      <?php foreach ($errors as $err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endforeach; ?>

      <form method="post" class="auth-form" autocomplete="off">
        <?= csrf_field() ?>
        <label><span>Nom complet</span><div class="auth-input"><span>👤</span><input name="nom" value="<?= e($old['nom']) ?>" placeholder="Votre nom" required maxlength="100"></div></label>
        <label><span>Adresse e-mail</span><div class="auth-input"><span>✉</span><input type="email" name="email" value="<?= e($old['email']) ?>" placeholder="vous@exemple.com" required maxlength="150"></div></label>
        <label><span>Téléphone <small>(facultatif)</small></span><div class="auth-input"><span>📞</span><input name="telephone" value="<?= e($old['telephone']) ?>" placeholder="+253 ..." maxlength="30"></div></label>
        <label><span>Mot de passe</span><div class="auth-input"><span>🔒</span><input id="register-password" type="password" name="password" placeholder="8 caractères minimum" required minlength="8" autocomplete="new-password"><button type="button" class="password-toggle" data-password-toggle="register-password" aria-label="Afficher le mot de passe">◉</button></div></label>
        <label><span>Confirmer le mot de passe</span><div class="auth-input"><span>🔐</span><input id="register-password2" type="password" name="password2" placeholder="Retapez votre mot de passe" required minlength="8" autocomplete="new-password"><button type="button" class="password-toggle" data-password-toggle="register-password2" aria-label="Afficher le mot de passe">◉</button></div></label>
        <button class="auth-submit" type="submit"><span>Créer mon compte</span><b>→</b></button>
      </form>

      <div class="auth-divider"><span>déjà membre ?</span></div>
      <a class="auth-secondary" href="<?= url('login.php') ?>">Retour à la connexion <span>↗</span></a>
    </div>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
