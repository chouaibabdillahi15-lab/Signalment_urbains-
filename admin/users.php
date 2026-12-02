<?php
require_once __DIR__ . '/../includes/security.php';
$admin = require_role(['admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $uid    = (int)($_POST['user_id'] ?? 0);
    $action = (string)($_POST['action'] ?? 'update');

    if ($uid <= 0) {
        flash('error', 'Données invalides.');
    } elseif ($uid === (int)$admin['id']) {
        flash('error', 'Vous ne pouvez pas modifier votre propre compte ici (utilisez « Mon profil »).');
    } elseif ($action === 'reset') {
        // Mot de passe oublié : l'admin génère un mot de passe provisoire à transmettre à la personne
        $st = db()->prepare('SELECT email, nom FROM users WHERE id = ?');
        $st->execute([$uid]);
        $target = $st->fetch();
        if ($target) {
            $tmp = substr(bin2hex(random_bytes(5)), 0, 8) . 'Aa1';
            db()->prepare('UPDATE users SET mot_de_passe = ? WHERE id = ?')->execute([password_hash($tmp, PASSWORD_DEFAULT), $uid]);
            db()->prepare('DELETE FROM login_attempts WHERE email = ?')->execute([$target['email']]);
            flash('success', 'Mot de passe provisoire de ' . $target['nom'] . ' : ' . $tmp . ' — à lui transmettre, il pourra le changer dans « Mon profil ».');
        } else {
            flash('error', 'Utilisateur introuvable.');
        }
    } else {
        $role  = (string)($_POST['role'] ?? '');
        $actif = isset($_POST['actif']) ? 1 : 0;
        if (!in_array($role, ['citoyen', 'agent', 'admin'], true)) {
            flash('error', 'Rôle invalide.');
        } else {
            db()->prepare('UPDATE users SET role = ?, actif = ? WHERE id = ?')->execute([$role, $actif, $uid]);
            flash('success', 'Utilisateur mis à jour.');
        }
    }
    redirect('admin/users.php');
}

$users = db()->query('SELECT id, nom, email, telephone, role, actif, created_at FROM users ORDER BY created_at DESC LIMIT 300')->fetchAll();

$pageTitle = 'Utilisateurs';
require __DIR__ . '/../includes/header.php';
?>
<h1>Utilisateurs</h1>
<p class="muted small">🔑 = générer un mot de passe provisoire (mot de passe oublié). Votre propre compte se modifie dans « Mon profil ».</p>
<div class="table-wrap">
<table>
  <thead><tr><th>Nom</th><th>E-mail</th><th>Téléphone</th><th>Rôle</th><th>Actif</th><th></th><th></th></tr></thead>
  <tbody>
  <?php foreach ($users as $u): ?>
    <?php $f = 'f' . (int)$u['id']; $r = 'r' . (int)$u['id']; ?>
    <tr>
      <td><?= e($u['nom']) ?></td>
      <td><?= e($u['email']) ?></td>
      <td><?= e($u['telephone']) ?></td>
      <td>
        <select name="role" form="<?= $f ?>">
          <?php foreach (['citoyen', 'agent', 'admin'] as $ro): ?>
            <option value="<?= e($ro) ?>" <?= $ro === $u['role'] ? 'selected' : '' ?>><?= e(ucfirst($ro)) ?></option>
          <?php endforeach; ?>
        </select>
      </td>
      <td><input type="checkbox" name="actif" form="<?= $f ?>" <?= $u['actif'] ? 'checked' : '' ?>></td>
      <td>
        <form method="post" id="<?= $f ?>" class="inline">
          <?= csrf_field() ?>
          <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
          <button class="btn btn-small" type="submit">OK</button>
        </form>
      </td>
      <td>
        <form method="post" id="<?= $r ?>" class="inline" data-confirm="Générer un nouveau mot de passe provisoire pour cet utilisateur ?">
          <?= csrf_field() ?>
          <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
          <input type="hidden" name="action" value="reset">
          <button class="btn btn-small btn-outline" type="submit" title="Réinitialiser le mot de passe">🔑</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
