<?php
require_once __DIR__ . '/includes/security.php';
$pageTitle = 'Accueil';
$bodyClass = 'home';

$stats = db()->query(
    "SELECT COUNT(*) total,
            SUM(statut='resolu') resolus,
            SUM(statut='en_cours') en_cours,
            SUM(statut='nouveau') nouveaux
     FROM signalements"
)->fetch();

$recent = db()->query(
    "SELECT s.id, s.titre, s.statut, s.created_at, c.nom categorie, c.icone, q.nom quartier
     FROM signalements s
     JOIN categories c ON c.id = s.categorie_id
     JOIN quartiers q ON q.id = s.quartier_id
     ORDER BY s.created_at DESC LIMIT 6"
)->fetchAll();

$cats = db()->query('SELECT id, nom, icone FROM categories ORDER BY id')->fetchAll();
$palette = ['#FF4F6D', '#FFC400', '#12B5FF', '#00D9B8', '#17C964', '#8B5CF6', '#FF8A3D', '#1F3BFF'];
$progress = ['nouveau' => 18, 'en_cours' => 62, 'resolu' => 100, 'rejete' => 100];
$demo = $recent[0] ?? ['titre' => 'Nid-de-poule, avenue 13', 'quartier' => 'Héron', 'statut' => 'en_cours', 'icone' => '🚧'];
$pct = $progress[$demo['statut']] ?? 18;

require __DIR__ . '/includes/header.php';
?>
<!-- ============ PARTIE 1 : HAUT DE PAGE ============ -->
<section class="hm-hero">
  <div class="hm-sun"></div><div class="hm-ring"></div>
  <div class="hm-in">
    <div class="hm-text">
      <h1>Un problème dans votre quartier ? Signalez-le en une minute.</h1>
      <p>Nid-de-poule, lampadaire éteint, fuite d’eau : prenez une photo, placez le repère sur la carte et suivez la réparation jusqu’au bout.</p>
      <div class="hm-actions">
        <a class="hm-btn hm-sunbtn" href="<?= url('report_new.php') ?>"><svg viewBox="0 0 24 24"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg>Faire un signalement</a>
        <a class="hm-btn hm-ghost" href="<?= url('map.php') ?>">Voir la carte</a>
      </div>
      <div class="hm-checks">
        <span><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg>Gratuit</span>
        <span><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg>Depuis votre téléphone</span>
        <span><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg>Suivi en temps réel</span>
      </div>
    </div>

    <div class="hm-phonewrap" aria-hidden="true">
      <div class="hm-phone"><div class="hm-screen">
        <svg viewBox="0 0 320 420" preserveAspectRatio="xMidYMid slice"><rect width="320" height="420" fill="#E6F0FF"/><path d="M0 300C60 270 90 330 150 310S260 260 320 290V420H0Z" fill="#9ADBFF"/><g fill="#fff"><rect x="-10" y="60" width="340" height="16" transform="rotate(-8 160 68)"/><rect x="-10" y="170" width="340" height="14" transform="rotate(6 160 177)"/><rect x="70" y="-10" width="14" height="330" transform="rotate(-5 77 150)"/><rect x="200" y="-10" width="16" height="330" transform="rotate(8 208 150)"/></g><g fill="#CFF5E4"><rect x="95" y="90" width="90" height="62" rx="12"/><rect x="225" y="190" width="70" height="60" rx="12"/><rect x="18" y="195" width="46" height="70" rx="12"/></g>
          <g transform="translate(90 150)"><path d="M0 0C-16-18-18-30-8-38a16 16 0 0 1 16 0C18-30 16-18 0 0Z" fill="#FF4F6D"/><circle cx="0" cy="-27" r="6" fill="#fff"/></g>
          <g transform="translate(210 230)"><path d="M0 0C-16-18-18-30-8-38a16 16 0 0 1 16 0C18-30 16-18 0 0Z" fill="#FFC400"/><circle cx="0" cy="-27" r="6" fill="#fff"/></g>
          <g transform="translate(150 330)"><path d="M0 0C-16-18-18-30-8-38a16 16 0 0 1 16 0C18-30 16-18 0 0Z" fill="#17C964"/><circle cx="0" cy="-27" r="6" fill="#fff"/></g>
          <g transform="translate(240 110)"><path d="M0 0C-16-18-18-30-8-38a16 16 0 0 1 16 0C18-30 16-18 0 0Z" fill="#12B5FF"/><circle cx="0" cy="-27" r="6" fill="#fff"/></g></svg>
        <div class="hm-search"><svg viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>Djibouti-Ville</div>
        <div class="hm-sheet">
          <div class="t"><div class="ic"><?= e($demo['icone']) ?></div><div><b><?= e(mb_strimwidth($demo['titre'], 0, 26, '…')) ?></b><small><?= e($demo['quartier']) ?></small></div><?= badge($demo['statut']) ?></div>
          <div class="hm-bar"><i style="width:<?= (int)$pct ?>%"></i></div>
          <div class="hm-steps3"><span>Reçu</span><span>Équipe envoyée</span><span>Résolu</span></div>
          <span class="go">Suivre ce signalement</span>
        </div>
      </div></div>
      <div class="hm-float f1"><span class="d" style="background:#17C964"><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg></span><div>Problème réparé<small>Notification reçue</small></div></div>
      <div class="hm-float f2"><span class="d" style="background:#FF4F6D"><svg viewBox="0 0 24 24"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg></span><div>Votre signalement avance<small>Une équipe est en route</small></div></div>
    </div>
  </div>
  <svg class="hm-wave" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true"><path d="M0 50C240 90 480 0 720 30S1200 90 1440 40V90H0Z" fill="#F4F7FF"/></svg>
</section>

<!-- ============ PARTIE 2 : ÉTAPES ET CHIFFRES ============ -->
<section class="hm-sec">
  <div class="hm-in">
    <h2>Comment ça marche</h2>
    <p class="hm-sub">Trois étapes pour transformer ce que vous voyez dans la rue en réparation suivie.</p>
    <div class="hm-g3">
      <article class="hm-st" style="--c:#FF4F6D"><div class="n">1</div><div class="tl"><svg viewBox="0 0 24 24"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg></div><h3>Signalez</h3><p>Décrivez le problème, ajoutez une photo et indiquez où il se trouve sur la carte.</p></article>
      <article class="hm-st" style="--c:#12B5FF"><div class="n">2</div><div class="tl"><svg viewBox="0 0 24 24"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg></div><h3>Suivez</h3><p>Recevez une notification à chaque changement : reçu, en cours, résolu.</p></article>
      <article class="hm-st" style="--c:#17C964"><div class="n">3</div><div class="tl"><svg viewBox="0 0 24 24"><path d="M20 6 9 17l-5-5"/></svg></div><h3>Constatez</h3><p>Les équipes interviennent et le problème réparé reste visible dans l’historique.</p></article>
    </div>
  </div>
</section>
<section class="hm-bandw">
  <div class="hm-in"><div class="hm-band">
    <div><strong style="color:#12B5FF"><?= (int)$stats['total'] ?></strong><span>signalements reçus</span></div>
    <div><strong style="color:#FFC400"><?= (int)$stats['nouveaux'] ?></strong><span>nouveaux à traiter</span></div>
    <div><strong style="color:#FF4F6D"><?= (int)$stats['en_cours'] ?></strong><span>en cours de réparation</span></div>
    <div><strong style="color:#17C964"><?= (int)$stats['resolus'] ?></strong><span>problèmes résolus</span></div>
  </div></div>
</section>

<!-- ============ PARTIE 3 : CATÉGORIES ET DERNIERS SIGNALEMENTS ============ -->
<section class="hm-sec" style="padding-top:10px;padding-bottom:90px">
  <div class="hm-in">
    <h2>Que voulez-vous signaler ?</h2>
    <p class="hm-sub">Choisissez une catégorie pour démarrer.</p>
    <div class="hm-cats">
      <?php foreach ($cats as $i => $c): ?>
        <a class="hm-cat" style="--c:<?= $palette[$i % count($palette)] ?>" href="<?= url('report_new.php') ?>"><i><?= e($c['icone']) ?></i><?= e($c['nom']) ?></a>
      <?php endforeach; ?>
    </div>

    <div class="hm-rh">
      <h2>Derniers signalements</h2>
      <a href="<?= url('liste.php') ?>">Tout voir <svg viewBox="0 0 24 24"><path d="M5 12h14M12 5l7 7-7 7"/></svg></a>
    </div>
    <?php if (!$recent): ?>
      <div class="hm-empty">Aucun signalement pour le moment. Soyez le premier à signaler un problème.</div>
    <?php else: ?>
      <div class="hm-g3">
      <?php foreach ($recent as $r): ?>
        <article class="hm-rc s-<?= e($r['statut']) ?>">
          <div class="top"><i><?= e($r['icone']) ?></i><?= badge($r['statut']) ?></div>
          <h3><?= e($r['titre']) ?></h3>
          <p><?= e($r['categorie']) ?> · <?= e($r['quartier']) ?></p>
          <div class="dt"><?= e(date('d/m/Y H:i', strtotime($r['created_at']))) ?></div>
        </article>
      <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- ============ PARTIE 4 : APPEL À L'ACTION ============ -->
<section class="hm-cta">
  <div class="hm-in">
    <div><h2>Vous avez vu un problème ? Signalez-le maintenant.</h2><p>Un compte gratuit suffit. Votre signalement part directement aux équipes de la ville.</p></div>
    <a class="hm-btn hm-whitebtn" href="<?= url('report_new.php') ?>"><svg viewBox="0 0 24 24"><path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3z"/><circle cx="12" cy="13" r="3"/></svg>Faire un signalement</a>
  </div>
</section>
<?php require __DIR__ . '/includes/footer.php'; ?>
