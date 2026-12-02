<?php
// Gestion des catégories et des quartiers (admin uniquement)
require_once __DIR__ . '/../includes/security.php';
require_role(['admin']);

/** Définition des deux listes gérées ici. Les noms de table/colonne sont des constantes (jamais issus de l'utilisateur). */
const LISTS = [
    'cat' => ['table' => 'categories', 'col' => 'categorie_id', 'label' => 'catégorie', 'icon' => true],
    'q'   => ['table' => 'quartiers',  'col' => 'quartier_id',  'label' => 'quartier',  'icon' => false],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $type   = (string)($_POST['type'] ?? '');
    $action = (string)($_POST['action'] ?? '');
    $id     = (int)($_POST['id'] ?? 0);
    $nom    = trim((string)($_POST['nom'] ?? ''));
    $icone  = trim((string)($_POST['icone'] ?? ''));

    if (!isset(LISTS[$type])) {
        flash('error', 'Requête invalide.');
        redirect('admin/settings.php');
    }
    $L = LISTS[$type];

    try {
        if ($action === 'add' || $action === 'edit') {
            if (mb_strlen($nom) < 2 || mb_strlen($nom) > 100) {
                throw new RuntimeException('Nom : 2 à 100 caractères.');
            }
            if ($L['icon'] && (mb_strlen($icone) < 1 || mb_strlen($icone) > 8)) {
                $icone = '📍';
            }
            if ($action === 'add') {
                if ($L['icon']) {
                    db()->prepare("INSERT INTO {$L['table']} (nom, icone) VALUES (?, ?)")->execute([$nom, $icone]);
                } else {
                    db()->prepare("INSERT INTO {$L['table']} (nom) VALUES (?)")->execute([$nom]);
                }
                flash('success', ucfirst($L['label']) . ' ajouté(e).');
            } else {
                if ($L['icon']) {
                    db()->prepare("UPDATE {$L['table']} SET nom = ?, icone = ? WHERE id = ?")->execute([$nom, $icone, $id]);
                } else {
                    db()->prepare("UPDATE {$L['table']} SET nom = ? WHERE id = ?")->execute([$nom, $id]);
                }
                flash('success', ucfirst($L['label']) . ' modifié(e).');
            }
        } elseif ($action === 'delete') {
            $st = db()->prepare("SELECT COUNT(*) FROM signalements WHERE {$L['col']} = ?");
            $st->execute([$id]);
            $n = (int)$st->fetchColumn();
            if ($n > 0) {
                throw new RuntimeException("Suppression impossible : $n signalement(s) utilisent cette {$L['label']}.");
            }
            db()->prepare("DELETE FROM {$L['table']} WHERE id = ?")->execute([$id]);
            flash('success', ucfirst($L['label']) . ' supprimé(e).');
        } else {
            throw new RuntimeException('Action inconnue.');
        }
    } catch (PDOException $ex) {
        flash('error', $ex->getCode() === '23000' ? 'Ce nom existe déjà.' : 'Erreur de base de données.');
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('admin/settings.php');
}

$cats = db()->query(
    'SELECT c.id, c.nom, c.icone, COUNT(s.id) n FROM categories c LEFT JOIN signalements s ON s.categorie_id = c.id GROUP BY c.id ORDER BY c.nom'
)->fetchAll();
$quarts = db()->query(
    'SELECT q.id, q.nom, COUNT(s.id) n FROM quartiers q LEFT JOIN signalements s ON s.quartier_id = q.id GROUP BY q.id ORDER BY q.nom'
)->fetchAll();

$pageTitle = 'Catégories et quartiers';
require __DIR__ . '/../includes/header.php';
?>
<h1>Catégories et quartiers</h1>

<div class="grid2">
  <section>
    <h2>Catégories</h2>
    <form method="post" class="filters">
      <?= csrf_field() ?><input type="hidden" name="type" value="cat"><input type="hidden" name="action" value="add">
      <input name="icone" placeholder="📍" maxlength="8" class="w-icon">
      <input name="nom" placeholder="Nouvelle catégorie" required maxlength="100">
      <button class="btn btn-small" type="submit">Ajouter</button>
    </form>
    <div class="table-wrap"><table>
      <thead><tr><th>Icône</th><th>Nom</th><th>Utilisée</th><th></th><th></th></tr></thead>
      <tbody>
      <?php foreach ($cats as $c): ?>
        <?php $f = 'ec' . (int)$c['id']; $d = 'dc' . (int)$c['id']; ?>
        <tr>
          <td><input name="icone" form="<?= $f ?>" value="<?= e($c['icone']) ?>" maxlength="8" class="w-icon"></td>
          <td><input name="nom" form="<?= $f ?>" value="<?= e($c['nom']) ?>" required maxlength="100"></td>
          <td><?= (int)$c['n'] ?></td>
          <td>
            <form method="post" id="<?= $f ?>" class="inline"><?= csrf_field() ?>
              <input type="hidden" name="type" value="cat"><input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
              <button class="btn btn-small" type="submit">OK</button></form>
          </td>
          <td>
            <form method="post" id="<?= $d ?>" class="inline" data-confirm="Supprimer cette catégorie ?"><?= csrf_field() ?>
              <input type="hidden" name="type" value="cat"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
              <button class="btn btn-small btn-danger" type="submit" title="Supprimer">🗑</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </section>

  <section>
    <h2>Quartiers</h2>
    <form method="post" class="filters">
      <?= csrf_field() ?><input type="hidden" name="type" value="q"><input type="hidden" name="action" value="add">
      <input name="nom" placeholder="Nouveau quartier" required maxlength="100">
      <button class="btn btn-small" type="submit">Ajouter</button>
    </form>
    <div class="table-wrap"><table>
      <thead><tr><th>Nom</th><th>Utilisé</th><th></th><th></th></tr></thead>
      <tbody>
      <?php foreach ($quarts as $q): ?>
        <?php $f = 'eq' . (int)$q['id']; $d = 'dq' . (int)$q['id']; ?>
        <tr>
          <td><input name="nom" form="<?= $f ?>" value="<?= e($q['nom']) ?>" required maxlength="100"></td>
          <td><?= (int)$q['n'] ?></td>
          <td>
            <form method="post" id="<?= $f ?>" class="inline"><?= csrf_field() ?>
              <input type="hidden" name="type" value="q"><input type="hidden" name="action" value="edit"><input type="hidden" name="id" value="<?= (int)$q['id'] ?>">
              <button class="btn btn-small" type="submit">OK</button></form>
          </td>
          <td>
            <form method="post" id="<?= $d ?>" class="inline" data-confirm="Supprimer ce quartier ?"><?= csrf_field() ?>
              <input type="hidden" name="type" value="q"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$q['id'] ?>">
              <button class="btn btn-small btn-danger" type="submit" title="Supprimer">🗑</button></form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
  </section>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
