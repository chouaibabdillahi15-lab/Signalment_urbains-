<?php
require_once __DIR__ . '/../includes/security.php';
$user = require_role(['agent', 'admin']);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { http_response_code(404); exit('Signalement introuvable.'); }

$st = db()->prepare('SELECT id, titre, statut, priorite, agent_id FROM signalements WHERE id = ?');
$st->execute([$id]);
$s = $st->fetch();
if (!$s) { http_response_code(404); exit('Signalement introuvable.'); }

$agents = db()->query("SELECT id, nom FROM users WHERE role IN ('agent','admin') AND actif = 1 ORDER BY nom")->fetchAll();
$agentIds = array_map('intval', array_column($agents, 'id'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $statut   = (string)($_POST['statut'] ?? '');
    $priorite = (string)($_POST['priorite'] ?? '');
    $agent    = (int)($_POST['agent_id'] ?? 0);

    if (!isset(STATUTS[$statut]) || !isset(PRIORITES[$priorite]) || ($agent !== 0 && !in_array($agent, $agentIds, true))) {
        flash('error', 'Données invalides.');
        redirect('admin/report_edit.php?id=' . $id);
    }

    // Automatique : un signalement « Nouveau » auquel on assigne un agent passe en « En cours »
    if ($statut === 'nouveau' && $agent !== 0) {
        $statut = 'en_cours';
    }

    $pdo = db();
    $pdo->beginTransaction();
    $pdo->prepare('UPDATE signalements SET statut = ?, priorite = ?, agent_id = ? WHERE id = ?')
        ->execute([$statut, $priorite, $agent ?: null, $id]);
    if ($statut !== $s['statut']) {
        $pdo->prepare('INSERT INTO historique_statuts (signalement_id, user_id, ancien_statut, nouveau_statut) VALUES (?,?,?,?)')
            ->execute([$id, $user['id'], $s['statut'], $statut]);
    }
    $pdo->commit();
    if ($statut !== $s['statut']) {
        notify_status($id, $statut, (int)$user['id']);
    }
    flash('success', 'Signalement mis à jour.');
    redirect('admin/reports.php');
}

$pageTitle = 'Gérer le signalement';
require __DIR__ . '/../includes/header.php';
?>
<div class="form-box">
  <h1>Signalement #<?= (int)$s['id'] ?></h1>
  <p><?= e($s['titre']) ?> — <a href="<?= url('report_view.php?id=' . (int)$s['id']) ?>">Voir le détail et commenter</a></p>
  <form method="post">
    <?= csrf_field() ?>
    <label>Statut
      <select name="statut">
        <?php foreach (STATUTS as $k => $v): ?>
          <option value="<?= e($k) ?>" <?= $k === $s['statut'] ? 'selected' : '' ?>><?= e($v) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Priorité
      <select name="priorite">
        <?php foreach (PRIORITES as $k => $v): ?>
          <option value="<?= e($k) ?>" <?= $k === $s['priorite'] ? 'selected' : '' ?>><?= e($v) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Agent assigné
      <select name="agent_id">
        <option value="0">— Non assigné —</option>
        <?php foreach ($agents as $a): ?>
          <option value="<?= (int)$a['id'] ?>" <?= (int)$a['id'] === (int)$s['agent_id'] ? 'selected' : '' ?>><?= e($a['nom']) ?></option>
        <?php endforeach; ?>
      </select>
    </label>
    <button class="btn" type="submit">Enregistrer</button>
  </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
