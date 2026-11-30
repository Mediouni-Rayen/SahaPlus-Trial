<?php $title='Modifier un rendez-vous';$role='patient'; ?>
<header class="page-heading"><span class="eyebrow">ESPACE PERSONNEL</span><h1>Modifier mon <em>rendez-vous.</em></h1><p>Les rendez-vous déjà confirmés ne peuvent plus être modifiés.</p></header>
<form class="panel booking-form" method="post" action="<?=url('booking/update')?>" id="bookingForm">
<?=csrf_field()?><input type="hidden" name="id" value="<?=(int)$appointment['id']?>">
<label class="checkline"><input type="checkbox" id="anon" name="anonymous" value="1" <?=$appointment['is_anonymous']?'checked':''?>> Je souhaite rester anonyme</label>
<div class="form-two"><label>Nom complet <input name="name" id="name" maxlength="120" value="<?=e($appointment['name']??'')?>"></label><label>Téléphone ou e-mail <input name="contact" id="contact" maxlength="120" value="<?=e($appointment['contact']??'')?>"></label></div>
<label>Centre <select name="facility_id" required><?php foreach($facilities as $f):?><option value="<?=(int)$f['id']?>" <?=$appointment['facility_id']==$f['id']?'selected':''?>><?=e($f['name'])?> — <?=e($f['city'])?></option><?php endforeach;?></select></label>
<div class="form-two"><label>Groupe sanguin <select name="bloodType"><?php foreach(BloodStock::TYPES as $t):?><option <?=$appointment['bloodType']===$t?'selected':''?>><?=e($t)?></option><?php endforeach;?></select></label><label>Date <input type="date" name="date" min="<?=date('Y-m-d')?>" value="<?=e($appointment['date'])?>" required></label></div>
<label>Créneau <select name="time_slot"><?php foreach($slots as $s):?><option value="<?=e($s)?>" <?=$appointment['time_slot']===$s?'selected':''?>><?=e(str_replace('-',' – ',$s))?></option><?php endforeach;?></select></label>
<button class="btn-primary" type="submit">Enregistrer les modifications</button> <a class="text-link" href="<?=url('book')?>">Retour</a>
</form>
