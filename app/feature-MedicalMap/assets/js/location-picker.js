/*
 * Medical Map – "click to place" map of the facility forms (Back Office and Front Office).
 * A click on the map fills the latitude and longitude fields; typing coordinates moves the marker.
 * Only points inside Tunisia are accepted (PHP checks it again: Governorate::isInsideTunisia()).
 */
(function () {
  'use strict';

  var pickerElement = document.getElementById('locationPicker');
  if (!pickerElement || typeof L === 'undefined') { return; }

  var config = JSON.parse(pickerElement.dataset.config);
  var latitudeInput = document.getElementById('latitude');
  var longitudeInput = document.getElementById('longitude');
  var governorateSelect = document.getElementById('governorate');
  var tunisia = L.latLngBounds(config.bounds);

  var map = L.map(pickerElement, { maxBounds: tunisia.pad(0.12), maxBoundsViscosity: 1, minZoom: 5 });
  map.fitBounds(tunisia);
  L.tileLayer(config.provider.url, { attribution: config.provider.attribution, maxZoom: config.provider.maxZoom }).addTo(map);
  L.rectangle(tunisia, { color: '#143a8c', weight: 1, fill: false, dashArray: '6 4', interactive: false }).addTo(map);

  var marker = null;

  // Puts the marker on the map (only when the point is inside Tunisia).
  function placeMarker(latitude, longitude, zoomIn) {
    var point = L.latLng(latitude, longitude);
    if (!tunisia.contains(point)) { return false; }
    if (marker === null) { marker = L.marker(point).addTo(map); } else { marker.setLatLng(point); }
    if (zoomIn) { map.setView(point, Math.max(map.getZoom(), 12)); }
    return true;
  }

  // Reads the two text fields ("36,8" is accepted like "36.8").
  function readInputs() {
    var latitude = parseFloat(latitudeInput.value.replace(',', '.'));
    var longitude = parseFloat(longitudeInput.value.replace(',', '.'));
    return isNaN(latitude) || isNaN(longitude) ? null : [latitude, longitude];
  }

  // Click on the map -> fill the fields (and tell the validation script the fields changed).
  map.on('click', function (event) {
    if (!placeMarker(event.latlng.lat, event.latlng.lng, false)) { return; }
    latitudeInput.value = event.latlng.lat.toFixed(6);
    longitudeInput.value = event.latlng.lng.toFixed(6);
    [latitudeInput, longitudeInput].forEach(function (input) { input.dispatchEvent(new Event('change')); });
  });

  // Typing in the fields -> move the marker.
  [latitudeInput, longitudeInput].forEach(function (input) {
    input.addEventListener('change', function () {
      var point = readInputs();
      if (point) { placeMarker(point[0], point[1], true); }
    });
  });

  // Choosing a governorate -> show that region (the marker is not moved).
  governorateSelect.addEventListener('change', function () {
    var center = config.centers[governorateSelect.value];
    if (center) { map.setView(center, 10); }
  });

  // Editing an existing facility: show its current position.
  var initial = readInputs();
  if (initial) { placeMarker(initial[0], initial[1], true); }
})();
