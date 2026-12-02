// Carte des signalements (Leaflet + OpenStreetMap)
(function () {
  var el = document.getElementById('map');
  if (!el) return;
  var msg = document.getElementById('map-msg');

  if (typeof L === 'undefined') {
    msg.textContent = "La carte n'a pas pu se charger (connexion internet requise). Utilisez la liste ci-dessous.";
    return;
  }

  var map = L.map(el).setView([11.5721, 43.1456], 12);   // Djibouti-Ville
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap'
  }).addTo(map);

  var colors = { nouveau: '#2f80ed', en_cours: '#e9962b', resolu: '#27ae60', rejete: '#d64545' };
  var groups = {};
  Object.keys(colors).forEach(function (k) { groups[k] = L.layerGroup().addTo(map); });

  function line(parent, text, bold) {
    var d = document.createElement(bold ? 'strong' : 'div');
    d.textContent = text;
    parent.appendChild(d);
    if (bold) parent.appendChild(document.createElement('br'));
  }

  fetch(el.getAttribute('data-url'), { credentials: 'same-origin' })
    .then(function (r) { return r.json(); })
    .then(function (list) {
      var pts = [];
      list.forEach(function (s) {
        var pop = document.createElement('div');
        line(pop, s.titre, true);                       // textContent : pas d'injection HTML
        line(pop, s.categorie);
        line(pop, s.quartier + ' · ' + s.date);
        line(pop, 'Statut : ' + s.statut_lb);
        var a = document.createElement('a');
        a.href = 'https://www.google.com/maps?q=' + s.lat + ',' + s.lng;
        a.target = '_blank';
        a.rel = 'noopener';
        a.textContent = 'Ouvrir dans Google Maps';
        pop.appendChild(a);

        var m = L.circleMarker([s.lat, s.lng], {
          radius: 9, weight: 2, color: '#ffffff', fillColor: colors[s.statut] || '#666', fillOpacity: 0.95
        }).bindPopup(pop);
        (groups[s.statut] || groups.nouveau).addLayer(m);
        pts.push([s.lat, s.lng]);
      });
      if (pts.length) map.fitBounds(pts, { padding: [40, 40], maxZoom: 15 });
      else msg.textContent = "Aucun signalement n'a de position GPS pour le moment.";
    })
    .catch(function () { msg.textContent = 'Impossible de charger les signalements.'; });

  // Filtres par statut
  document.querySelectorAll('.map-filter-input').forEach(function (cb) {
    cb.addEventListener('change', function () {
      var g = groups[cb.value];
      if (!g) return;
      if (cb.checked) map.addLayer(g); else map.removeLayer(g);
    });
  });
})();
