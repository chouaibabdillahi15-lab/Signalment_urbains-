</main>

<!-- Assistant citoyen DjiBot : IA connectée via assistant.php (clé API côté serveur) -->
<section class="ai-assistant" id="ai-assistant" aria-label="Assistant citoyen" data-endpoint="<?= e(url('assistant.php')) ?>" data-csrf="<?= e(csrf_token()) ?>">
  <button class="ai-launcher" id="ai-launcher" type="button" aria-expanded="false" aria-controls="ai-panel">
    <span class="ai-orbit">✦</span>
    <span class="ai-launcher-text"><strong>DjiBot</strong><small>Assistant citoyen</small></span>
    <span class="ai-pulse"></span>
  </button>

  <div class="ai-panel" id="ai-panel" hidden>
    <div class="ai-head">
      <div class="ai-avatar">✦</div>
      <div>
        <strong>DjiBot</strong>
        <span>Assistant du site</span>
      </div>
      <button id="ai-reset" type="button" aria-label="Nouvelle conversation" title="Nouvelle conversation">↻</button>
      <button id="ai-close" type="button" aria-label="Fermer l'assistant">×</button>
    </div>

    <div class="ai-messages" id="ai-messages">
      <div class="ai-message ai-bot">
        <span class="ai-message-avatar">✦</span>
        <div>Bonjour 👋 Je peux vous expliquer la plateforme. Par exemple : <strong>comment signaler un problème</strong>, utiliser le <strong>GPS</strong>, suivre un signalement ou comprendre son statut.</div>
      </div>
    </div>

    <div class="ai-suggestions" id="ai-suggestions">
      <button type="button" data-ai-question="Comment faire un signalement ?">Faire un signalement</button>
      <button type="button" data-ai-question="Comment utiliser le GPS ?">Utiliser le GPS</button>
      <button type="button" data-ai-question="Comment suivre mon signalement ?">Suivre mon signalement</button>
    </div>

    <form class="ai-form" id="ai-form">
      <input id="ai-input" type="text" maxlength="300" placeholder="Écrivez votre question…" autocomplete="off">
      <button type="submit" aria-label="Envoyer">➤</button>
    </form>
    <p class="ai-note" id="ai-note">DjiBot est une IA : vérifiez les informations importantes.</p>
  </div>
</section>

<footer class="footer">
  <div class="container">© <?= date('Y') ?> Signalement de problèmes urbains — Plateforme citoyenne, Djibouti-Ville</div>
</footer>
<?php foreach (($extraJs ?? []) as $js): ?>
<script src="<?= e($js) ?>"></script>
<?php endforeach; ?>
<script src="<?= url('assets/js/app.js') ?>?v=<?= (int)@filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
</body>
</html>
