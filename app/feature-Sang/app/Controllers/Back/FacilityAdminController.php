<?php
declare(strict_types=1);
class FacilityAdminController
{
    public function index():void { require_admin(); view('back/facilities',['facilities'=>Facility::all()],'layout'); }
    public function save():void {
        require_admin();$id=(int)($_POST['id']??0);
        $d=$this->validated();
        try { if($id)Facility::update($id,$d);else Facility::create($d);flash($id?'Centre modifié.':'Centre ajouté.'); }
        catch(Throwable $e){flash($e->getMessage(),'err');}
        redirect('admin/facilities');
    }
    private function validated():array {
        $name=trim((string)($_POST['name']??''));$city=trim((string)($_POST['city']??''));
        $lat=filter_var($_POST['lat']??null,FILTER_VALIDATE_FLOAT);$lng=filter_var($_POST['lng']??null,FILTER_VALIDATE_FLOAT);
        if(mb_strlen($name)<2||mb_strlen($name)>150||mb_strlen($city)>80||$city===''||$lat===false||$lng===false||$lat < -90||$lat>90||$lng < -180||$lng>180)throw new DomainException('Vérifiez le nom, la ville et les coordonnées géographiques.');
        return ['name'=>$name,'city'=>$city,'lat'=>$lat,'lng'=>$lng,'accessible'=>isset($_POST['accessible'])?1:0];
    }
    public function delete():void {require_admin();try{Facility::delete((int)($_POST['id']??0));flash('Centre supprimé.');}catch(Throwable $e){flash($e->getMessage(),'err');}redirect('admin/facilities');}
}
