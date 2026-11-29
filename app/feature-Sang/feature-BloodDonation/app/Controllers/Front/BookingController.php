<?php
class BookingController {
 function index(){view('front/book',['facilities'=>Facility::all(),'mine'=>DonationAppointment::mine(uid()),'sel'=>(int)($_GET['facility']??0)]);}
 function book(){
  $anon=!empty($_POST['anonymous']);$t=$_POST['bloodType']??'';$f=(int)($_POST['facility_id']??0);$d=$_POST['date']??'';$slot=$_POST['time_slot']??'';
  $n=trim($_POST['name']??'');$c=trim($_POST['contact']??'');
  $validDate=is_string($d)&&preg_match('/^\d{4}-\d{2}-\d{2}$/',$d)&&$d>=date('Y-m-d')&&strtotime($d)!==false;
  if(!in_array($t,BloodStock::TYPES,true)||!$f||!$validDate||!in_array($slot,['08:00-09:00','09:00-10:00','10:00-11:00','11:00-12:00','13:00-14:00','14:00-15:00'],true)||(!$anon&&($n===''||$c===''))||!Facility::exists($f)){
   flash('Veuillez vérifier les informations du formulaire.','err');redirect('book');
  }
  if(DonationAppointment::slotTaken($f,$d,$slot)){flash('Ce créneau vient d’être réservé. Choisissez-en un autre.','err');redirect('book');}
  $code=DonationAppointment::create([uid(),$f,$t,$d,$slot,(int)$anon,$anon?null:$n,$anon?null:$c]);
  flash('Votre demande est enregistrée. Conservez votre code de suivi : '.$code);redirect('book');
 }
 function cancel(){DonationAppointment::cancel((int)($_POST['id']??0),uid());flash('Rendez-vous annulé.');redirect('book');}
 function track(){view('front/track',['appointment'=>null,'searched'=>false]);}
 function trackResult(){ $code=trim($_POST['tracking_code']??'');$a=$code!==''?DonationAppointment::findTracking($code):null;view('front/track',['appointment'=>$a,'searched'=>true]);}
}
