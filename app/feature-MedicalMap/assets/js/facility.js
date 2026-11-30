/* Medical Map – small map of the facility page (one marker). */
(function () {
  'use strict';
  var element = document.getElementById('facilityMap');
  if (!element || typeof L === 'undefined') { return; }
  var config = JSON.parse(element.dataset.config);
  var map = L.map(element, { scrollWheelZoom: false }).setView([config.lat, config.lng], 14);
  L.tileLayer(config.tile.url, { attribution: config.tile.attribution, maxZoom: config.tile.maxZoom }).addTo(map);
  L.marker([config.lat, config.lng], { title: config.name }).addTo(map);
})();
