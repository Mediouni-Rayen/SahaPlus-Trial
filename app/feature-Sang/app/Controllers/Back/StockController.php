<?php
declare(strict_types=1);
class StockController
{
    public function login():void {if(!empty($_SESSION['admin']))redirect('admin');view('back/login');}
    public function doLogin():void {
        if (!server_rate_limit('admin-login', 5, 900)) {
            flash('Trop de tentatives de connexion depuis cette adresse. Réessayez dans 15 minutes.', 'err');
            redirect('login');
        }
        if (password_verify((string)($_POST['password']??''),$GLOBALS['config']['admin_password_hash'])) {
            server_rate_limit_clear('admin-login');
            session_regenerate_id(true); $_SESSION['admin']=1; $_SESSION['admin_last_activity']=time();
            flash('Connexion réussie.'); redirect('admin');
        }
        usleep(350000); flash('Mot de passe incorrect.','err'); redirect('login');
    }
    public function logout():void {require_admin();unset($_SESSION['admin']);session_regenerate_id(true);flash('Vous êtes déconnecté.');redirect('home');}
    public function index():void {
        require_admin();
        $errors=$_SESSION['stock_errors']??[];unset($_SESSION['stock_errors']);
        $stockRows = BloodStock::all();
        $stockEntities = [];
        foreach ($stockRows as $row) { $stockEntities[(int) $row['id']] = BloodStock::fromRow($row); }
        view('back/stocks',['stocks'=>$stockRows,'stockEntities'=>$stockEntities,'facilities'=>Facility::all(),'appts'=>DonationAppointment::all(),'stats'=>DonationAppointment::stats(),'stockErrors'=>$errors],'layout');
    }
    public function save():void {
        require_admin();$q=input_int($_POST['quantity']??null);$facilityId=input_int($_POST['facility_id']??null);$quantityRaw=$_POST['quantity']??null;$quantityText=is_scalar($quantityRaw)?(string)$quantityRaw:'';$errors=[];
        if($facilityId===null||!Facility::exists($facilityId))$errors['facility_id']='Sélectionnez un centre valide.';
        if(!in_array($_POST['bloodType']??'',BloodStock::TYPES,true))$errors['bloodType']='Sélectionnez un groupe sanguin valide.';
        if($q===null||!preg_match('/^\d+$/',$quantityText)||$q<0||$q>BloodStock::MAX_QUANTITY)$errors['quantity']='La quantité doit être comprise entre 0 et '.BloodStock::MAX_QUANTITY.'.';
        if($errors){$_SESSION['stock_errors']=$errors;flash('Veuillez corriger les champs du stock.','err');}
        else {try{BloodStock::upsert((int)$facilityId,(string)$_POST['bloodType'],$q,$_POST['urgencyLevel']??null);flash('Stock mis à jour.');}catch(DomainException $e){flash($e->getMessage(),'err');}}
        redirect('admin');
    }
    public function delete():void {require_admin();$id=input_int($_POST['id']??null);if($id===null||$id<1){flash('Ligne de stock invalide.','err');redirect('admin');}BloodStock::delete($id);flash('Ligne de stock supprimée.');redirect('admin');}
}
