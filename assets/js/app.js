// Menu mobile
(function () {
  var burger = document.getElementById('burger');
  var menu = document.getElementById('menu');
  var overlay = document.getElementById('menu-overlay');
  var closeBtn = document.getElementById('menu-close');
  function setMenu(open) {
    if (!menu) return;
    menu.classList.toggle('open', open);
    if (overlay) overlay.classList.toggle('show', open);
    document.body.classList.toggle('menu-open', open);
    if (burger) burger.setAttribute('aria-expanded', open ? 'true' : 'false');
  }
  if (burger && menu) {
    burger.addEventListener('click', function () { setMenu(!menu.classList.contains('open')); });
    if (overlay) overlay.addEventListener('click', function () { setMenu(false); });
    if (closeBtn) closeBtn.addEventListener('click', function () { setMenu(false); });
    document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') setMenu(false); });
  }

  // Confirmation avant une action sensible : <form data-confirm="Message ?">
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
      if (!window.confirm(f.getAttribute('data-confirm'))) ev.preventDefault();
    });
  });

  // Bouton « Imprimer / PDF »
  document.querySelectorAll('[data-print]').forEach(function (b) {
    b.addEventListener('click', function () { window.print(); });
  });

  // Barres du tableau de bord (largeur appliquée en JS : compatible avec la CSP)
  document.querySelectorAll('.bar-fill[data-w]').forEach(function (el) {
    el.style.width = el.getAttribute('data-w') + '%';
  });

  // Aperçu de la photo choisie
  var photoIn = document.getElementById('photo-input');
  if (photoIn) {
    photoIn.addEventListener('change', function () {
      var f = photoIn.files && photoIn.files[0];
      var name = document.getElementById('photo-name');
      var prev = document.getElementById('photo-preview');
      if (!f) { name.textContent = 'Aucune photo choisie'; prev.hidden = true; return; }
      name.textContent = f.name + ' (' + Math.round(f.size / 1024) + ' Ko)';
      if (window.FileReader) {
        var r = new FileReader();
        r.onload = function (e) { prev.src = e.target.result; prev.hidden = false; };
        r.readAsDataURL(f);
      }
    });
  }

  // Géolocalisation du signalement
  var gpsBtn = document.getElementById('gps-btn');
  var latIn = document.getElementById('lat');
  var lngIn = document.getElementById('lng');
  if (latIn && lngIn) {
    // Nettoie la saisie : virgule -> point, et couple « lat, lng » collé dans un seul champ
    var cleanCoord = function (v) { return v.replace(/[\u2212\u2013]/g, '-').replace(/\s+/g, '').replace(',', '.'); };
    latIn.addEventListener('change', function () {
      var raw = latIn.value.trim();
      var m = raw.match(/^(-?\d+[.,]\d+)\s*[;,\s]\s*(-?\d+[.,]\d+)$/);
      if (m) { latIn.value = cleanCoord(m[1]); lngIn.value = cleanCoord(m[2]); return; }
      latIn.value = cleanCoord(raw);
    });
    lngIn.addEventListener('change', function () { lngIn.value = cleanCoord(lngIn.value.trim()); });
  }
  if (gpsBtn) {
    var msg = document.getElementById('gps-msg');
    var setMsg = function (t, ok) { msg.textContent = t; msg.className = 'small gps-msg ' + (ok === true ? 'gps-ok' : ok === false ? 'gps-ko' : 'muted'); };
    var askPosition = function (precise, done) {
      navigator.geolocation.getCurrentPosition(function (pos) { done(null, pos); }, function (err) { done(err); },
        { enableHighAccuracy: precise, timeout: precise ? 15000 : 20000, maximumAge: precise ? 0 : 60000 });
    };
    gpsBtn.addEventListener('click', function () {
      if (!navigator.geolocation) { setMsg('La géolocalisation n\'est pas supportée par ce navigateur : saisissez les coordonnées à la main.', false); return; }
      if (window.isSecureContext === false) {
        setMsg('Le navigateur bloque le GPS sur une adresse non sécurisée (http://). Ouvrez le site avec http://localhost/… ou en HTTPS, ou saisissez les coordonnées à la main.', false); return;
      }
      gpsBtn.disabled = true;
      setMsg('Recherche de votre position…');
      var apply = function (pos) {
        latIn.value = pos.coords.latitude.toFixed(7);
        lngIn.value = pos.coords.longitude.toFixed(7);
        gpsBtn.disabled = false;
        setMsg('Position enregistrée ✔ (précision ≈ ' + Math.round(pos.coords.accuracy) + ' m)', true);
      };
      // 1) position précise (GPS du téléphone), 2) sinon position approximative (Wi-Fi / réseau)
      askPosition(true, function (err, pos) {
        if (!err) return apply(pos);
        if (err.code === 1) return fail(err);
        setMsg('Position précise indisponible, essai avec la position approximative…');
        askPosition(false, function (err2, pos2) { if (err2) fail(err2); else apply(pos2); });
      });
      function fail(err) {
        gpsBtn.disabled = false;
        var reasons = {
          1: 'Autorisation refusée : autorisez la position pour ce site dans le navigateur (icône cadenas à côté de l\'adresse), puis réessayez.',
          2: 'Position indisponible : activez la localisation de l\'appareil, ou saisissez les coordonnées à la main (ex. 11.5721 et 43.1456).',
          3: 'Délai dépassé : réessayez, ou saisissez les coordonnées à la main.'
        };
        setMsg(reasons[err.code] || 'Impossible d\'obtenir la position.', false);
      }
    });
  }
})();

// PWA : enregistrement du service worker (HTTPS ou localhost uniquement)
if ('serviceWorker' in navigator) {
  window.addEventListener('load', function () {
    var base = document.querySelector('link[rel="manifest"]').getAttribute('href').replace('manifest.json', '');
    navigator.serviceWorker.register(base + 'sw.js', { scope: base }).catch(function () {});
  });
}


// ------------------------------------------------------------
// DjiBot — assistant citoyen connecté à l'IA (assistant.php)
// Sans clé API ou hors ligne : réponses de base locales (secours).
// ------------------------------------------------------------
(function () {
  var root = document.getElementById('ai-assistant');
  var launcher = document.getElementById('ai-launcher');
  var panel = document.getElementById('ai-panel');
  var close = document.getElementById('ai-close');
  var reset = document.getElementById('ai-reset');
  var form = document.getElementById('ai-form');
  var input = document.getElementById('ai-input');
  var messages = document.getElementById('ai-messages');
  var note = document.getElementById('ai-note');
  var sugg = document.getElementById('ai-suggestions');
  if (!root || !launcher || !panel || !messages) return;

  var endpoint = root.getAttribute('data-endpoint');
  var csrf = root.getAttribute('data-csrf');
  var history = [];
  var busy = false;
  var firstHtml = messages.innerHTML;

  var local = [
    { keys: ['signalement', 'signaler', 'probleme', 'declarer'], html: '<strong>Pour faire un signalement :</strong><br>1. Ouvrez « Signaler ».<br>2. Décrivez le problème et choisissez une catégorie.<br>3. Indiquez le quartier et, si possible, votre position GPS.<br>4. Ajoutez une photo si vous en avez une.<br>5. Envoyez.' },
    { keys: ['gps', 'position', 'localisation', 'coordonn'], html: '<strong>Pour le GPS :</strong><br>Dans le formulaire, appuyez sur « Utiliser ma position GPS » et autorisez la localisation. Vous pouvez aussi saisir les coordonnées à la main (ex. 11.5721 et 43.1456).' },
    { keys: ['photo', 'image'], html: '<strong>La photo est facultative</strong> mais aide beaucoup les équipes. Formats : JPG, PNG ou WEBP, 3 Mo maximum.' },
    { keys: ['suivre', 'suivi', 'mes signalements', 'etat', 'statut'], html: '<strong>Pour suivre un signalement :</strong><br>Ouvrez « Mes signalements » puis le signalement concerné : statut, historique et commentaires de l\'équipe.' },
    { keys: ['nouveau', 'en cours', 'resolu', 'rejete'], html: '<strong>Les statuts :</strong><br>• Nouveau : reçu.<br>• En cours : pris en charge.<br>• Résolu : traité.<br>• Rejeté : non retenu.' },
    { keys: ['compte', 'inscription', 'inscrire', 'connexion', 'connecter'], html: '<strong>Votre compte :</strong><br>Créez-le depuis « Inscription », puis connectez-vous avec votre e-mail et votre mot de passe.' },
    { keys: ['notification', 'alerte'], html: '<strong>Les notifications</strong> vous informent des mises à jour de vos signalements. Ouvrez « Notifications » dans le menu.' },
    { keys: ['bonjour', 'salut', 'hello', 'bonsoir'], html: 'Bonjour 👋 Je suis DjiBot. Essayez « Comment faire un signalement ? ».' },
    { keys: ['merci', 'thanks'], html: 'Avec plaisir 😊 Votre participation compte pour Djibouti-Ville.' }
  ];

  function clean(t) { return t.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); }
  function localAnswer(text) {
    var q = clean(text);
    for (var i = 0; i < local.length; i++)
      for (var k = 0; k < local[i].keys.length; k++)
        if (q.indexOf(local[i].keys[k]) !== -1) return local[i].html;
    return 'Je peux vous aider sur <strong>les signalements, le GPS, les photos, les statuts, le suivi, les notifications et votre compte</strong>.';
  }

  function esc(t) { return t.replace(/[&<>"]/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]; }); }
  // Mini-Markdown sûr : on échappe d'abord tout le HTML, puis **gras**, listes, retours à la ligne
  function md(text) {
    var lines = esc(text).split('\n'), out = [], list = null;
    function flush() { if (list) { out.push('</' + list + '>'); list = null; } }
    lines.forEach(function (ln) {
      var ul = ln.match(/^\s*[-*•]\s+(.*)$/), ol = ln.match(/^\s*\d+[.)]\s+(.*)$/);
      if (ul || ol) {
        var t = ul ? 'ul' : 'ol';
        if (list !== t) { flush(); out.push('<' + t + '>'); list = t; }
        out.push('<li>' + inline((ul || ol)[1]) + '</li>');
      } else { flush(); out.push(ln.trim() === '' ? '<br>' : '<p>' + inline(ln) + '</p>'); }
    });
    flush();
    return out.join('').replace(/(<br>){2,}/g, '<br>');
  }
  function inline(t) { return t.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>').replace(/(^|[^*])\*(?!\s)(.+?)\*(?!\*)/g, '$1<em>$2</em>').replace(/`([^`]+)`/g, '<code>$1</code>'); }

  function addMessage(html, type) {
    var row = document.createElement('div');
    row.className = 'ai-message ' + (type === 'user' ? 'ai-user' : 'ai-bot');
    if (type !== 'user') {
      var avatar = document.createElement('span');
      avatar.className = 'ai-message-avatar';
      avatar.textContent = '✦';
      row.appendChild(avatar);
    }
    var bubble = document.createElement('div');
    bubble.innerHTML = html;
    row.appendChild(bubble);
    messages.appendChild(row);
    messages.scrollTop = messages.scrollHeight;
    return row;
  }

  function setBusy(b) {
    busy = b;
    input.disabled = b;
    var btn = form.querySelector('button[type="submit"]');
    if (btn) btn.disabled = b;
    if (!b) input.focus();
  }

  var fallbackNotes = {
    no_key: 'Mode de base : la clé API de l\'IA n\'est pas encore configurée sur le serveur.',
    no_curl: 'Mode de base : l\'extension PHP cURL est désactivée sur le serveur.',
    ssl: 'Mode de base : erreur de certificat SSL du serveur (voir CURL_CAINFO dans config.php).',
    network: 'Mode de base : le serveur n\'a pas pu joindre l\'IA (pas d\'internet ?).',
    bad_key: 'Mode de base : la clé API est refusée (vérifiez-la dans config.php).',
    busy: 'L\'IA est très sollicitée, réessayez dans un instant.',
    api: 'Mode de base : l\'IA est momentanément indisponible.'
  };

  function send(text) {
    text = (text || '').trim();
    if (!text || busy) return;
    if (sugg) sugg.hidden = true;
    addMessage(esc(text), 'user');
    history.push({ role: 'user', content: text });
    input.value = '';
    setBusy(true);
    var typing = addMessage('<span class="ai-typing"><i></i><i></i><i></i></span>', 'bot');

    var ctrl = window.AbortController ? new AbortController() : null;
    var timer = window.setTimeout(function () { if (ctrl) ctrl.abort(); }, 40000);
    fetch(endpoint, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
      body: JSON.stringify({ messages: history }),
      signal: ctrl ? ctrl.signal : undefined
    }).then(function (r) { return r.json().catch(function () { return { ok: false, fallback: true, error: 'api' }; }); })
      .then(function (d) {
        typing.remove();
        if (d && d.ok && d.reply) {
          history.push({ role: 'assistant', content: d.reply });
          addMessage(md(d.reply), 'bot');
          if (note) note.textContent = 'DjiBot est une IA : vérifiez les informations importantes.';
        } else {
          var a = localAnswer(text);
          history.push({ role: 'assistant', content: a.replace(/<br>/g, '\n').replace(/<[^>]+>/g, '') });
          addMessage(a, 'bot');
          if (note) note.textContent = fallbackNotes[d && d.error] || 'Mode de base : réponses automatiques.';
        }
      })
      .catch(function () {
        typing.remove();
        var a = localAnswer(text);
        history.push({ role: 'assistant', content: a.replace(/<br>/g, '\n').replace(/<[^>]+>/g, '') });
        addMessage(a, 'bot');
        if (note) note.textContent = 'Mode de base : connexion impossible avec l\'assistant.';
      })
      .then(function () { window.clearTimeout(timer); setBusy(false); });
  }

  function toggle(force) {
    var open = typeof force === 'boolean' ? force : panel.hidden;
    panel.hidden = !open;
    launcher.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (open && input) window.setTimeout(function () { input.focus(); }, 80);
  }

  launcher.addEventListener('click', function () { toggle(); });
  if (close) close.addEventListener('click', function () { toggle(false); });
  if (reset) reset.addEventListener('click', function () {
    if (busy) return;
    history = []; messages.innerHTML = firstHtml; if (sugg) sugg.hidden = false;
    if (note) note.textContent = 'DjiBot est une IA : vérifiez les informations importantes.';
  });
  if (form) form.addEventListener('submit', function (e) { e.preventDefault(); send(input.value); });
  document.querySelectorAll('[data-ai-question]').forEach(function (button) {
    button.addEventListener('click', function () { toggle(true); send(button.getAttribute('data-ai-question')); });
  });
})();

// Afficher / masquer les mots de passe sur les écrans d'authentification
(function () {
  document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
    button.addEventListener('click', function () {
      var id = button.getAttribute('data-password-toggle');
      var field = document.getElementById(id);
      if (!field) return;
      var visible = field.type === 'text';
      field.type = visible ? 'password' : 'text';
      button.textContent = visible ? '◉' : '◌';
      button.setAttribute('aria-label', visible ? 'Afficher le mot de passe' : 'Masquer le mot de passe');
    });
  });
})();
