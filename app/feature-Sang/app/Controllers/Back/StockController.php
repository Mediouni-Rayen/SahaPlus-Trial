<?php
declare(strict_types=1);
class StockController
{
    public function login():void {if(!empty($_SESSION['admin']))redirect('admin');view('back/login');}
    public function doLogin():void {
        $now=time();$attempt=$_SESSION['login_attempts']??['count'=>0,'start'=>$now];
        if($now-(int)$attempt['start']>900)$attempt=['count'=>0,'start'=>$now];
        if((int)$attempt['count']>=5){flash('Trop de tentatives. Réessayez dans 15 minutes.','err');redirect('login');}
        if(password_verify((string)($_POST['password']??''),$GLOBALS['config']['admin_password_hash'])){session_regenerate_id(true);$_SESSION['admin']=1;unset($_SESSION['login_attempts']);flash('Connexion réussie.');redirect('admin');}
        $attempt['count']++;$_SESSION['login_attempts']=$attempt;usleep(350000);flash('Identifiants incorrects.','err');redirect('login');
    }
    public function logout():void {require_admin();unset($_SESSION['admin']);session_regenerate_id(true);flash('Vous êtes déconnecté.');redirect('home');}
    public function index():void {
        require_admin();
        $errors=$_SESSION['stock_errors']??[];unset($_SESSION['stock_errors']);
        view('back/stocks',['stocks'=>BloodStock::all(),'facilities'=>Facility::all(),'appts'=>DonationAppointment::all(),'stats'=>DonationAppointment::stats(),'stockErrors'=>$errors],'layout');
    }
    public function save():void {
        require_admin();$q=filter_var($_POST['quantity']??null,FILTER_VALIDATE_INT);$errors=[];
        if(!Facility::exists((int)($_POST['facility_id']??0)))$errors['facility_id']='Sélectionnez un centre valide.';
        if(!in_array($_POST['bloodType']??'',BloodStock::TYPES,true))$errors['bloodType']='Sélectionnez un groupe sanguin valide.';
        if($q===false||$q===null||$q<0||$q>BloodStock::MAX_QUANTITY)$errors['quantity']='La quantité doit être comprise entre 0 et '.BloodStock::MAX_QUANTITY.'.';
        if($errors){$_SESSION['stock_errors']=$errors;flash('Veuillez corriger les champs du stock.','err');}
        else {try{BloodStock::upsert((int)$_POST['facility_id'],(string)$_POST['bloodType'],$q,$_POST['urgencyLevel']??null);flash('Stock mis à jour.');}catch(DomainException $e){flash($e->getMessage(),'err');}}
        redirect('admin');
    }
    public function delete():void {require_admin();BloodStock::delete((int)($_POST['id']??0));flash('Ligne de stock supprimée.');redirect('admin');}
}
