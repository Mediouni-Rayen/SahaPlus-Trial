(() => {
 'use strict';
 const anon=document.getElementById('anon');
 const syncAnon=()=>{if(!anon)return;['name','contact'].forEach(id=>{const field=document.getElementById(id);if(!field)return;field.disabled=anon.checked;field.required=!anon.checked;if(anon.checked)field.value='';});};
 if(anon){anon.addEventListener('change',syncAnon);syncAnon();}
 const eligibility=document.getElementById('elig');
 if(eligibility)eligibility.addEventListener('submit',event=>{
  event.preventDefault();const f=eligibility.elements,age=Number(f.age.value),weight=Number(f.weight.value),issues=[];
  if(age<18||age>65)issues.push('L’âge doit être compris entre 18 et 65 ans.');
  if(weight<50)issues.push('Le poids minimum indicatif est de 50 kg.');
  if(f.last.value){const days=(Date.now()-new Date(f.last.value+'T00:00:00').getTime())/86400000;if(days<56)issues.push('Un délai de 8 semaines est généralement nécessaire entre deux dons.');}
  if(!f.healthy.checked)issues.push('Veuillez confirmer que vous êtes en bonne santé aujourd’hui.');
  const result=document.getElementById('eligRes');result.className='flash '+(issues.length?'err':'');result.textContent=issues.length?'Vérification indicative : '+issues.join(' '):'Les critères indicatifs sont remplis. L’équipe médicale confirmera votre aptitude sur place.';
 });
 const booking=document.getElementById('bookingForm');
 if(booking)booking.addEventListener('submit',event=>{
  const errors=[];const anonChecked=document.getElementById('anon')?.checked;
  const name=document.getElementById('name'),contact=document.getElementById('contact');
  if(!anonChecked && name && !/^[\p{L}\p{M}][\p{L}\p{M}\s'’-]{1,118}$/u.test(name.value.trim()))errors.push('Vérifiez le nom (2 à 120 lettres).');
  if(!anonChecked && contact){const v=contact.value.trim();if(!( /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) || /^\+?[0-9\s().-]{8,20}$/.test(v)))errors.push('Saisissez un e-mail ou téléphone valide.');}
  const date=booking.elements.date?.value;if(date && date < new Date().toISOString().slice(0,10))errors.push('La date ne peut pas être dans le passé.');
  const target=booking.querySelector('.client-errors');if(target)target.remove();
  if(errors.length){event.preventDefault();const box=document.createElement('p');box.className='field-error client-errors';box.textContent=errors.join(' ');booking.prepend(box);}
 });
 document.querySelectorAll('form[action*="stock/save"]').forEach(form=>form.addEventListener('submit',event=>{
  const input=form.querySelector('[name="quantity"]');if(input){const n=Number(input.value);if(!Number.isInteger(n)||n<0||n>100000){event.preventDefault();alert('La quantité doit être comprise entre 0 et 100000.');input.focus();}}
 }));
})();
