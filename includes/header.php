<?php
require_once __DIR__ . '/security.php';
$user  = current_user();
$flash = get_flash();
$pageTitle = $pageTitle ?? 'Signalement de problèmes urbains';
$cur = basename($_SERVER['SCRIPT_NAME'] ?? '');
$act = fn(string ...$f): string => in_array($cur, $f, true) ? ' class="active"' : '';
$unread = $user ? unread_count((int)$user['id']) : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($pageTitle) ?> — Signalement de problèmes urbains</title>
  <link rel="manifest" href="<?= url('manifest.json') ?>">
  <meta name="theme-color" content="#1F3BFF">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-title" content="Signalement de problèmes urbains">
  <link rel="apple-touch-icon" href="<?= url('assets/icons/icon-192.png') ?>">
  <link rel="icon" type="image/png" href="<?= url('assets/icons/icon-192.png') ?>">
  <link rel="stylesheet" href="<?= url('assets/css/style.css') ?>?v=<?= (int)@filemtime(__DIR__ . '/../assets/css/style.css') ?>">
  <link rel="stylesheet" href="<?= url('assets/css/redesign.css') ?>?v=<?= (int)@filemtime(__DIR__ . '/../assets/css/redesign.css') ?>">
<?php foreach (($extraCss ?? []) as $css): ?>
  <link rel="stylesheet" href="<?= e($css) ?>">
<?php endforeach; ?>
</head>
<body<?= !empty($bodyClass) ? ' class="' . e($bodyClass) . '"' : '' ?>>
<header class="topbar">
  <div class="container nav">
    <a class="brand" href="<?= url('index.php') ?>"><span class="brand-logo"><svg viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg></span>Signalement de problèmes urbains</a>
    <button class="burger" id="burger" aria-label="Menu" aria-expanded="false">☰</button>
    <div class="menu-overlay" id="menu-overlay"></div>
    <nav id="menu">
      <div class="menu-head">
        <span class="menu-brand"><span class="brand-logo"><svg viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg></span>Signalement de problèmes urbains</span>
        <button class="menu-close" id="menu-close" type="button" aria-label="Fermer le menu">✕</button>
      </div>
      <a<?= $act('index.php') ?> href="<?= url('index.php') ?>"><span class="ni c1">🏠</span>Accueil</a>
      <a<?= $act('liste.php', 'report_view.php') ?> href="<?= url('liste.php') ?>"><span class="ni c2">📋</span>Signalements</a>
      <a<?= $act('map.php') ?> href="<?= url('map.php') ?>"><span class="ni c3">🗺️</span>Carte</a>
      <?php if ($user): ?>
        <div class="menu-sep"></div>
        <div class="menu-title">Mon espace</div>
        <a<?= $act('report_new.php') ?> href="<?= url('report_new.php') ?>"><span class="ni c4">➕</span>Signaler</a>
        <a<?= $act('my_reports.php', 'my_edit.php') ?> href="<?= url('my_reports.php') ?>"><span class="ni c5">📝</span>Mes signalements</a>
        <a<?= $act('notifications.php') ?> href="<?= url('notifications.php') ?>"><span class="ni c6">🔔</span><span class="nl">Notifications</span><?php if ($unread > 0): ?><span class="notif-count"><?= $unread > 99 ? '99+' : $unread ?></span><?php endif; ?></a>
        <?php if (is_staff($user)): ?>
          <a<?= str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/') ? ' class="active"' : '' ?> href="<?= url('admin/index.php') ?>"><span class="ni c7">📊</span>Tableau de bord</a>
        <?php endif; ?>
        <div class="menu-foot">
          <a class="who" href="<?= url('profile.php') ?>" title="Mon profil"><span class="avatar"><?= e(mb_strtoupper(mb_substr($user['nom'], 0, 1))) ?></span><span class="who-txt"><?= e($user['nom']) ?><small><?= e(['admin' => 'Administrateur', 'agent' => 'Agent', 'citoyen' => 'Citoyen'][$user['role']] ?? '') ?></small></span></a>
          <form method="post" action="<?= url('logout.php') ?>" class="inline">
            <?= csrf_field() ?>
            <button class="btn btn-small btn-outline" type="submit">Déconnexion</button>
          </form>
        </div>
      <?php else: ?>
        <div class="menu-foot">
          <a href="<?= url('login.php') ?>"><span class="ni c7">🔑</span>Connexion</a>
          <a class="btn btn-small" href="<?= url('register.php') ?>">Inscription</a>
        </div>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="container">
<?php if ($flash): ?>
  <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
<?php endif; ?>
