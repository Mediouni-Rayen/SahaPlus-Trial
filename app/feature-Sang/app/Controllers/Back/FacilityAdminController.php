<?php
declare(strict_types=1);
class FacilityAdminController
{
    public function index():void {
        require_admin();
        $rows = Facility::all();
        $entities = [];
        foreach ($rows as $row) { $entities[(int) $row['id']] = Facility::fromRow($row); }
        view('back/facilities', [
            'facilities' => $rows,
            'facilityEntities' => $entities,
            'facilityErrors' => $_SESSION['facility_errors'] ?? [],
            'facilityOld' => $_SESSION['facility_old'] ?? [],
        ], 'layout');
        unset($_SESSION['facility_errors'], $_SESSION['facility_old']);
    }
    public function save():void {
        require_admin();$id=input_int($_POST['id']??null)??0;
        try { $d=$this->validated(); if($id)Facility::update($id,$d);else Facility::create($d);flash($id?'Centre modifié.':'Centre ajouté.'); }
        catch(Throwable $e){flash($e->getMessage(),'err');}
        redirect('admin/facilities');
    }
    private function validated():array {
        $id = input_int($_POST['id'] ?? null) ?? 0;
        $name = Validator::normalize($_POST['name'] ?? '');
        $city = Validator::normalize($_POST['city'] ?? '');
        $latRaw = $_POST['lat'] ?? null;
        $lngRaw = $_POST['lng'] ?? null;
        $latText = is_scalar($latRaw) ? (string) $latRaw : '';
        $lngText = is_scalar($lngRaw) ? (string) $lngRaw : '';
        $lat = filter_var($latRaw, FILTER_VALIDATE_FLOAT);
        $lng = filter_var($lngRaw, FILTER_VALIDATE_FLOAT);
        $errors = [];
        $nameLength = preg_match_all('/./us', $name);
        $cityLength = preg_match_all('/./us', $city);
        if ($nameLength < 2 || $nameLength > 150 || !preg_match("/^[\p{L}\p{M}0-9 .’'’-]+$/u", $name)) $errors['name'] = 'Le nom doit contenir 2 à 150 caractères valides.';
        if ($cityLength < 2 || $cityLength > 80 || !preg_match("/^[\p{L}\p{M} .’'’-]+$/u", $city)) $errors['city'] = 'La ville doit contenir 2 à 80 lettres.';
        if ($lat === false || !preg_match('/^\d+(?:\.\d{1,6})?$/', $latText) || $lat < 30 || $lat > 38) $errors['lat'] = 'La latitude doit être comprise entre 30 et 38 pour la Tunisie.';
        if ($lng === false || !preg_match('/^\d+(?:\.\d{1,6})?$/', $lngText) || $lng < 7 || $lng > 12) $errors['lng'] = 'La longitude doit être comprise entre 7 et 12 pour la Tunisie.';
        if (!$errors && Facility::existsByNameCity($name, $city, $id)) $errors['name'] = 'Un centre portant ce nom existe déjà dans cette ville.';
        if ($errors) { $_SESSION['facility_errors'] = $errors; $_SESSION['facility_old'] = $_POST; throw new DomainException(implode(' ', $errors)); }
        return ['name'=>$name,'city'=>$city,'lat'=>$lat,'lng'=>$lng,'accessible'=>isset($_POST['accessible'])?1:0];
    }
    public function delete():void {require_admin();try{Facility::delete(input_int($_POST['id']??null)??0);flash('Centre supprimé.');}catch(Throwable $e){flash($e->getMessage(),'err');}redirect('admin/facilities');}
}
