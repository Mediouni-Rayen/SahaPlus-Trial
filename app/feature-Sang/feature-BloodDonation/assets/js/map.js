const F = window.FACILITIES || [];
const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const map = L.map('map').setView([36.82, 10.17], 11);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom: 19, attribution: '© OpenStreetMap'}).addTo(map);
const color = f => f.needs.some(n => n.urgencyLevel === 'critical') ? '#c9475a' : f.needs.length ? '#e8a05a' : '#5fa97f';
const pin = c => L.divIcon({className: '', html: `<span class="pin" style="background:${c}"></span>`, iconSize: [22, 22], iconAnchor: [11, 22], popupAnchor: [0, -22]});
const route = f => `https://www.openstreetmap.org/directions?to=${f.lat}%2C${f.lng}`;
let markers = [], me = null;

function draw() {
  markers.forEach(m => m.remove()); markers = [];
  const only = document.getElementById('onlyAcc').checked;
  F.filter(f => !only || f.accessible).forEach(f => {
    const needs = f.needs.map(n => `<span class="tag ${n.urgencyLevel}">${esc(n.bloodType)}</span>`).join(' ') || 'Aucun besoin urgent';
    markers.push(L.marker([f.lat, f.lng], {icon: pin(color(f))}).addTo(map).bindPopup(
      `<b>${esc(f.name)}</b><br>${esc(f.city)}<br>${f.accessible ? '♿ Accès PMR' : 'Accès PMR non confirmé'}<br>Besoins : ${needs}<br>
       <a href="index.php?r=book&facility=${f.id}">Prendre rendez-vous</a> · <a target="_blank" rel="noopener" href="${route(f)}">Itinéraire</a>`));
  });
  if (markers.length) map.fitBounds(L.featureGroup(markers).getBounds().pad(0.2));
}

const km = (a, b, c, d) => { const r = x => x * Math.PI / 180, h = Math.sin(r(c - a) / 2) ** 2 + Math.cos(r(a)) * Math.cos(r(c)) * Math.sin(r(d - b) / 2) ** 2; return 12742 * Math.asin(Math.sqrt(h)); };

document.getElementById('onlyAcc').onchange = draw;
document.getElementById('near').onclick = () => {
  if (!navigator.geolocation) return alert('Géolocalisation non disponible.');
  navigator.geolocation.getCurrentPosition(p => {
    const {latitude: la, longitude: lo} = p.coords, only = document.getElementById('onlyAcc').checked;
    if (me) me.remove();
    me = L.circleMarker([la, lo], {radius: 9, color: '#1f3a2e', fillColor: '#8fcba6', fillOpacity: 1}).addTo(map).bindPopup('Vous êtes ici');
    const top = F.filter(f => !only || f.accessible).map(f => ({...f, d: km(la, lo, f.lat, f.lng)})).sort((a, b) => a.d - b.d).slice(0, 3);
    document.getElementById('nearest').innerHTML = top.map(f => `<div class="card"><span><b>${esc(f.name)}</b> – ${f.d.toFixed(1)} km ${f.accessible ? '♿' : ''}</span>
      <a class="btn" href="${route(f)}" target="_blank" rel="noopener">Itinéraire</a></div>`).join('');
    if (top.length) map.fitBounds(L.latLngBounds([[la, lo], ...top.map(f => [f.lat, f.lng])]).pad(0.2));
  }, () => alert('Position refusée ou indisponible.'));
};
draw();
