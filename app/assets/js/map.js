(() => {
 'use strict';
 const mapEl=document.getElementById('map'),F=window.FACILITIES||[];
 if(!mapEl||!window.L)return;
 const esc=s=>String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const map=L.map(mapEl).setView([36.82,10.17],11);
 L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',{maxZoom:19,attribution:'© OpenStreetMap'}).addTo(map);
 const color=f=>f.needs.some(n=>n.urgencyLevel==='critical')?'#c9475a':f.needs.length?'#e8a05a':'#5fa97f';
 const pin=c=>L.divIcon({className:'',html:`<span class="pin" style="background:${c}"></span>`,iconSize:[22,22],iconAnchor:[11,22]});
 const route=f=>`https://www.openstreetmap.org/directions?to=${encodeURIComponent(f.lat+','+f.lng)}`;
 let markers=[],me=null;
 function draw(){markers.forEach(m=>m.remove());markers=[];const filter=document.getElementById('onlyAcc')?.checked;
  F.filter(f=>!filter||f.accessible).forEach(f=>{const needs=f.needs.map(n=>`<span class="tag">${esc(n.bloodType)} · ${esc(n.urgencyLevel==='critical'?'Critique':'Faible')}</span>`).join(' ')||'Aucun besoin urgent signalé';
   const popup=`<strong>${esc(f.name)}</strong><br>${esc(f.city)}<br>${f.accessible?'Accès PMR indiqué':'Accès PMR non confirmé'}<br>Besoins : ${needs}<br><a href="index.php?r=book&facility=${encodeURIComponent(f.id)}">Prendre rendez-vous</a> · <a target="_blank" rel="noopener noreferrer" href="${route(f)}">Itinéraire</a>`;
   markers.push(L.marker([f.lat,f.lng],{icon:pin(color(f))}).addTo(map).bindPopup(popup));
  });if(markers.length)map.fitBounds(L.featureGroup(markers).getBounds().pad(.2));
 }
 const km=(a,b,c,d)=>{const r=x=>x*Math.PI/180,h=Math.sin(r(c-a)/2)**2+Math.cos(r(a))*Math.cos(r(c))*Math.sin(r(d-b)/2)**2;return 12742*Math.asin(Math.sqrt(h));};
 document.getElementById('onlyAcc')?.addEventListener('change',draw);
 document.getElementById('near')?.addEventListener('click',()=>{
  if(!navigator.geolocation){window.spToast?.('La géolocalisation n’est pas disponible.', { variant: 'danger' });return;}
  navigator.geolocation.getCurrentPosition(p=>{const {latitude:la,longitude:lo}=p.coords,only=document.getElementById('onlyAcc')?.checked;if(me)me.remove();
   me=L.circleMarker([la,lo],{radius:9,color:'#1f3a2e',fillColor:'#8fcba6',fillOpacity:1}).addTo(map).bindPopup('Votre position');
   const top=F.filter(f=>!only||f.accessible).map(f=>({...f,d:km(la,lo,f.lat,f.lng)})).sort((a,b)=>a.d-b.d).slice(0,3);
   const container=document.getElementById('nearest');container.replaceChildren();
   top.forEach(f=>{const item=document.createElement('div');item.className='nearest-item';const label=document.createElement('span');label.textContent=`${f.name} — ${f.d.toFixed(1)} km`;const a=document.createElement('a');a.className='text-link';a.href=route(f);a.target='_blank';a.rel='noopener noreferrer';a.textContent='Itinéraire →';item.append(label,a);container.append(item);});
   if(top.length)map.fitBounds(L.latLngBounds([[la,lo],...top.map(f=>[f.lat,f.lng])]).pad(.2));
  },()=>window.spToast?.('Position refusée ou indisponible.', { variant: 'danger' }));
 });
 draw();
})();
