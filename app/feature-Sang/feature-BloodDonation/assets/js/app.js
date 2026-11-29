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
})();
