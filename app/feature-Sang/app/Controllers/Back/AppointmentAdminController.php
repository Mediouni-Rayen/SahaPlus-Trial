<?php
declare(strict_types=1);
class AppointmentAdminController
{
    public function index():void {require_admin();redirect('admin');}
    public function status():void {
        require_admin();
        try{DonationAppointment::setStatus((int)($_POST['id']??0),(string)($_POST['status']??''));flash('Statut mis à jour.');}
        catch(DomainException $e){flash($e->getMessage(),'err');}
        redirect('admin');
    }
    public function delete():void {
        require_admin();$id=(int)($_POST['id']??0);
        $a=DonationAppointment::find($id);
        if(!$a||in_array($a['status'],['done','cancelled'],true)){flash('Suppression impossible pour ce rendez-vous.','err');}
        else {Database::q('DELETE FROM donation_appointments WHERE id=?',[$id]);flash('Rendez-vous supprimé.');}
        redirect('admin');
    }
}
