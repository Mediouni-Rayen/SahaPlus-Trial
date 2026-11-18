const anon = document.getElementById('anon');
if (anon) anon.onchange = () => ['name', 'contact'].forEach(id => {
  const i = document.getElementById(id); i.disabled = anon.checked; i.required = !anon.checked; if (anon.checked) i.value = '';
});
const el = document.getElementById('elig');
if (el) el.onsubmit = e => {
  e.preventDefault();
  const f = el.elements, age = +f.age.value, w = +f.weight.value, r = [];
  if (age < 18 || age > 65) r.push('Âge requis : 18 à 65 ans.');
  if (w < 50) r.push('Poids minimum : 50 kg.');
  if (f.last.value && (Date.now() - new Date(f.last.value)) / 864e5 < 56) r.push('Dernier don trop récent (minimum 8 semaines).');
  if (!f.healthy.checked) r.push('Vous devez être en bonne santé aujourd’hui.');
  const b = document.getElementById('eligRes');
  b.className = 'flash' + (r.length ? ' err' : '');
  b.textContent = r.length ? '❌ Non éligible : ' + r.join(' ') : '✅ Vous êtes éligible, vous pouvez réserver.';
};
