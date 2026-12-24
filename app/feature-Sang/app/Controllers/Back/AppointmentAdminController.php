<?php
declare(strict_types=1);
class AppointmentAdminController
{
    public function index():void {require_admin();redirect('admin');}
    public function status():void {
        require_admin();
        try{$status=is_string($_POST['status']??null)?$_POST['status']:'';DonationAppointment::setStatus((input_int($_POST['id']??null)??0),$status);flash('Statut mis à jour.');}
        catch(DomainException $e){flash($e->getMessage(),'err');}
        redirect('admin');
    }
    public function delete():void {
        require_admin();$id=(input_int($_POST['id']??null)??0);
        $a=DonationAppointment::find($id);
        if(!$a||in_array($a['status'],['done','cancelled'],true)){flash('Suppression impossible pour ce rendez-vous.','err');}
        else {Database::q('DELETE FROM donation_appointments WHERE id=?',[$id]);flash('Rendez-vous supprimé.');}
        redirect('admin');
    }
}
