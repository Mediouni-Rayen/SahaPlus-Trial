<?php
class StockController {
 function login(){if(!empty($_SESSION['admin']))redirect('admin');view('back/login');}
 function doLogin(){
  $now=time();$attempt=$_SESSION['login_attempts']??['count'=>0,'start'=>$now];
  if($now-(int)$attempt['start']>900)$attempt=['count'=>0,'start'=>$now];
  if((int)$attempt['count']>=5){flash('Trop de tentatives. Réessayez dans 15 minutes.','err');redirect('login');}
  $hash=$GLOBALS['config']['admin_password_hash'];
  if(password_verify((string)($_POST['password']??''),$hash)){session_regenerate_id(true);$_SESSION['admin']=1;unset($_SESSION['login_attempts']);flash('Connexion réussie.');redirect('admin');}
  $attempt['count']++;$_SESSION['login_attempts']=$attempt;usleep(350000);flash('Identifiants incorrects.','err');redirect('login');
 }
 function logout(){require_admin();unset($_SESSION['admin']);session_regenerate_id(true);flash('Vous êtes déconnecté.');redirect('home');}
 function index(){require_admin();view('back/stocks',['stocks'=>BloodStock::all(),'facilities'=>Facility::all(),'appts'=>DonationAppointment::all(),'stats'=>DonationAppointment::stats()],'layout');}
 function save(){require_admin();$t=$_POST['bloodType']??'';$f=(int)($_POST['facility_id']??0);$q=filter_var($_POST['quantity']??null,FILTER_VALIDATE_INT);if(in_array($t,BloodStock::TYPES,true)&&$f>0&&Facility::exists($f)&&$q!==false&&$q!==null&&$q>=0){BloodStock::upsert($f,$t,$q,$_POST['urgencyLevel']??null);flash('Stock mis à jour.');}else flash('Données de stock invalides.','err');redirect('admin');}
 function delete(){require_admin();BloodStock::delete((int)($_POST['id']??0));flash('Ligne de stock supprimée.');redirect('admin');}
}
