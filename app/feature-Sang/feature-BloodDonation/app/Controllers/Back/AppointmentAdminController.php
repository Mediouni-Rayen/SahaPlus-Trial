<?php
class AppointmentAdminController {
 function index(){require_admin();redirect('admin');}
 function status(){require_admin();$s=$_POST['status']??'';if(in_array($s,DonationAppointment::STATUS,true))DonationAppointment::setStatus((int)($_POST['id']??0),$s);flash('Statut du rendez-vous mis à jour.');redirect('admin');}
}
