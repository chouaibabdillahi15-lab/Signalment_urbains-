<?php
require_once __DIR__ . '/includes/security.php';
if (current_user()) redirect('index.php');

$error = null;
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $pass  = (string)($_POST['password'] ?? '');

    if (login_blocked($email)) {
        $error = 'Trop de tentatives. Réessayez dans ' . LOGIN_LOCK_MINUTES . ' minutes.';
    } else {
        $st = db()->prepare('SELECT id, mot_de_passe, actif FROM users WHERE email = ?');
        $st->execute([$email]);
        $u = $st->fetch();

        // Toujours vérifier un hash (même si l'utilisateur n'existe pas) pour éviter l'analyse du temps de réponse
        $hash = $u['mot_de_passe'] ?? '$2y$10$YxOuU2ykwCJOGIXfVAD5H.AJc3zZ0SM8su36tAuQtJVYdrWFCxa4y';
        $ok = password_verify($pass, $hash) && $u && (int)$u['actif'] === 1;

        if ($ok) {
            login_clear($email);
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$u['id'];
            if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE users SET mot_de_passe = ? WHERE id = ?')
                    ->execute([password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
            }
            flash('success', 'Bienvenue !');
            redirect('index.php');
        }
        login_fail($email);
        $error = 'E-mail ou mot de passe incorrect.';
    }
}

$pageTitle = 'Connexion';
$bodyClass = 'login-purple';
require __DIR__ . '/includes/header.php';
?>
<div class="lg-shell">
  <section class="lg-show">
    <div class="lg-c1"></div><div class="lg-c2"></div>
    <a class="lg-brand" href="<?= url('index.php') ?>"><b><svg viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg></b>Signalement de problèmes urbains</a>
    <h1>Bon retour dans votre ville.</h1>
    <p>Retrouvez vos signalements, leur avancement et les notifications des équipes.</p>
    <ul>
      <li><i><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg></i>Signaler en quelques étapes</li>
      <li><i><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg></i>Suivre le traitement en direct</li>
      <li><i><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg></i>Rester informé par notification</li>
    </ul>
    <div class="lg-float"><span class="d"><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg></span><div>Problèmes résolus<small>suivis sur la plateforme</small></div></div>
  </section>

  <section class="lg-side">
    <div>
      <div class="lg-card">
        <h2>Connexion</h2>
        <p class="lg-sub">Ravi de vous revoir. Entrez vos identifiants.</p>

        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>

        <form method="post" autocomplete="on">
          <?= csrf_field() ?>
          <label class="lg-fld"><span>Adresse e-mail</span>
            <div class="lg-in">
              <svg viewBox="0 0 24 24"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-10 5L2 7"/></svg>
              <input type="email" name="email" value="<?= e($email) ?>" placeholder="vous@exemple.com" required autocomplete="email">
            </div>
          </label>
          <label class="lg-fld"><span>Mot de passe</span>
            <div class="lg-in">
              <svg viewBox="0 0 24 24"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
              <input id="login-password" type="password" name="password" placeholder="Votre mot de passe" required autocomplete="current-password">
              <button type="button" class="lg-eye" data-password-toggle="login-password" aria-label="Afficher le mot de passe">◉</button>
            </div>
          </label>
          <button class="lg-submit" type="submit"><span>Se connecter</span><b>→</b></button>
        </form>

        <div class="lg-or">ou</div>
        <a class="lg-second" href="<?= url('register.php') ?>">Créer un compte citoyen</a>
        <p class="lg-help">Mot de passe oublié ? Demandez à un administrateur de générer un mot de passe provisoire, puis changez-le depuis « Mon profil ».</p>
      </div>
      <div class="lg-trust"><svg viewBox="0 0 24 24"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>Connexion sécurisée, vos données restent protégées</div>
    </div>
  </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
