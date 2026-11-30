<?php
declare(strict_types=1);
class BookingController
{
    private const SLOTS=['08:00-09:00','09:00-10:00','10:00-11:00','11:00-12:00','13:00-14:00','14:00-15:00'];
    public function index():void { view('front/book',['facilities'=>Facility::all(),'mine'=>DonationAppointment::mine(uid()),'sel'=>(int)($_GET['facility']??0),'old'=>$_SESSION['old']??[],'errors'=>$_SESSION['errors']??[]]);unset($_SESSION['old'],$_SESSION['errors']); }
    public function book():void {
        $anon=!empty($_POST['anonymous']);$name=trim((string)($_POST['name']??''));$contact=trim((string)($_POST['contact']??''));
        $v=(new Validator())->oneOf('bloodType',$_POST['bloodType']??'',BloodStock::TYPES,'Groupe sanguin')
          ->required('facility_id',(string)($_POST['facility_id']??''),'Centre')
          ->dateNotPast('date',$_POST['date']??'')
          ->oneOf('time_slot',$_POST['time_slot']??'',self::SLOTS,'Créneau');
        if(!Facility::exists((int)($_POST['facility_id']??0)))$v->required('facility_id','','Centre valide');
        if(!$anon){$v->name('name',$name)->contact('contact',$contact);}
        if(!$v->valid())$this->fail($v->errors());
        try {
            $code=DonationAppointment::create([uid(),(int)$_POST['facility_id'],(string)$_POST['bloodType'],(string)$_POST['date'],(string)$_POST['time_slot'],(int)$anon,$anon?null:$name,$anon?null:$contact]);
            flash('Votre demande est enregistrée. Code de suivi : '.$code);redirect('book');
        }catch(DomainException $e){$this->fail(['general'=>$e->getMessage()]);}
    }
    private function fail(array $errors):never { $_SESSION['old']=$_POST;$_SESSION['errors']=$errors;flash(implode(' ',$errors),'err');redirect('book'); }
    public function cancel():void { $ok=DonationAppointment::cancelDonor((int)($_POST['id']??0),uid());flash($ok?'Rendez-vous annulé.':'Annulation impossible pour ce rendez-vous.',$ok?'ok':'err');redirect('book'); }
    public function edit():void {
        $id=(int)($_GET['id']??0);$a=DonationAppointment::find($id);
        if(!$a||$a['user_id']!==uid()||$a['status']!=='pending'){flash('Ce rendez-vous ne peut pas être modifié.','err');redirect('book');}
        view('front/edit_booking',['appointment'=>$a,'facilities'=>Facility::all(),'slots'=>self::SLOTS]);
    }
    public function update():void {
        $id=(int)($_POST['id']??0);$name=trim((string)($_POST['name']??''));$contact=trim((string)($_POST['contact']??''));$anon=!empty($_POST['anonymous']);
        $v=(new Validator())->oneOf('bloodType',$_POST['bloodType']??'',BloodStock::TYPES,'Groupe sanguin')->dateNotPast('date',$_POST['date']??'')->oneOf('time_slot',$_POST['time_slot']??'',self::SLOTS,'Créneau');
        if(!Facility::exists((int)($_POST['facility_id']??0)))$v->required('facility_id','','Centre valide');
        if(!$anon)$v->name('name',$name)->contact('contact',$contact);
        if(!$v->valid()){$this->fail($v->errors());}
        try{DonationAppointment::updateDetails($id,uid(),['facility_id'=>(int)$_POST['facility_id'],'bloodType'=>$_POST['bloodType'],'date'=>$_POST['date'],'time_slot'=>$_POST['time_slot'],'is_anonymous'=>(int)$anon,'name'=>$anon?null:$name,'contact'=>$anon?null:$contact]);flash('Rendez-vous modifié.');redirect('book');}
        catch(DomainException $e){flash($e->getMessage(),'err');redirect('book');}
    }
    public function delete():void {$ok=DonationAppointment::delete((int)($_POST['id']??0),uid());flash($ok?'Rendez-vous supprimé.':'Suppression impossible.','err');redirect('book');}
    public function track():void{view('front/track',['appointment'=>null,'searched'=>false]);}
    public function trackResult():void{$code=trim((string)($_POST['tracking_code']??''));$a=$code!==''?DonationAppointment::findTracking($code):null;view('front/track',['appointment'=>$a,'searched'=>true]);}
}
