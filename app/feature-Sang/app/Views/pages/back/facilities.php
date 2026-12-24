<?php
declare(strict_types=1); $title='Gestion des centres';$role='admin'; ?>
<header class="page-heading admin-heading"><div><span class="eyebrow">ADMINISTRATION</span><h1>Gestion des <em>centres.</em></h1><p>Ajouter, modifier ou supprimer les centres de collecte.</p></div></header>
<section class="section-block"><form method="post" action="<?=url('admin/facilities/save')?>" class="panel stock-add" id="facilityForm" data-validate="facility"><?=csrf_field()?>
<input type="hidden" name="id" id="facility-id">
<label>Nom du centre <input name="name" id="facility-name" maxlength="150" value="<?=e($facilityOld['name']??'')?>" required><small class="field-error"><?=e($facilityErrors['name']??'')?></small></label>
<label>Ville <input name="city" id="facility-city" maxlength="80" value="<?=e($facilityOld['city']??'')?>" required><small class="field-error"><?=e($facilityErrors['city']??'')?></small></label>
<label>Latitude <input type="number" name="lat" id="facility-lat" step="0.000001" min="30" max="38" value="<?=e($facilityOld['lat']??'')?>" required><small class="field-error"><?=e($facilityErrors['lat']??'')?></small></label>
<label>Longitude <input type="number" name="lng" id="facility-lng" step="0.000001" min="7" max="12" value="<?=e($facilityOld['lng']??'')?>" required><small class="field-error"><?=e($facilityErrors['lng']??'')?></small></label>
<label class="checkline"><input type="checkbox" name="accessible" id="facility-accessible" checked> Accessible PMR</label>
<button class="btn-primary" type="submit">Enregistrer le centre</button><button class="btn-outline" type="reset" onclick="document.getElementById('facility-id').value=''">Nouveau</button></form>
<div class="table-scroll"><table class="data-table"><thead><tr><th>Centre</th><th>Ville</th><th>Coordonnées</th><th>PMR</th><th>Actions</th></tr></thead><tbody>
<?php foreach($facilities as $f):$facilityEntity=$facilityEntities[(int)$f['id']];?><tr><td><?=e($facilityEntity->getName())?></td><td><?=e($facilityEntity->getCity())?></td><td><?=e($facilityEntity->getLat())?>, <?=e($facilityEntity->getLng())?></td><td><?=$facilityEntity->isAccessible()?'Oui':'Non'?></td><td><button type="button" class="small-action" onclick='editFacility(<?=json_encode($f,JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT)?>)'>Modifier</button><form method="post" action="<?=url('admin/facilities/delete')?>" class="inline-form" data-confirm="Supprimer ce centre ?"><?=csrf_field()?><input type="hidden" name="id" value="<?=(int)$f['id']?>"><button class="text-danger">Supprimer</button></form></td></tr><?php endforeach;?>
<?php if(!$facilities):?><tr><td colspan="5">Aucun centre.</td></tr><?php endif;?></tbody></table></div></section>
<script>
function editFacility(f){document.getElementById('facility-id').value=f.id;document.getElementById('facility-name').value=f.name;document.getElementById('facility-city').value=f.city;document.getElementById('facility-lat').value=f.lat;document.getElementById('facility-lng').value=f.lng;document.getElementById('facility-accessible').checked=!!Number(f.accessible);document.getElementById('facilityForm').scrollIntoView({behavior:'smooth'});}
</script>
