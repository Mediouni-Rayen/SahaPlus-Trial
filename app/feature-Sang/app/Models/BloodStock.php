<?php
declare(strict_types=1);

final class BloodStock
{
    public const TYPES = ['O-','O+','A-','A+','B-','B+','AB-','AB+'];
    public const MAX_QUANTITY = 1000;
    private int $id; private int $facilityId; private string $bloodType; private int $quantity; private string $urgencyLevel;
    public function __construct(int $id,int $facilityId,string $bloodType,int $quantity,?string $urgencyLevel=null) {
        $this->id=$id; $this->facilityId=$facilityId; $this->bloodType=$bloodType; $this->quantity=$quantity; $this->urgencyLevel=$urgencyLevel??self::level($quantity);
    }
    public function getId(): int{return $this->id;}
    public function getFacilityId(): int{return $this->facilityId;}
    public function getBloodType(): string{return $this->bloodType;}
    public function getQuantity(): int{return $this->quantity;}
    public function getUrgencyLevel(): string{return $this->urgencyLevel;}
    public function isCritical(): bool{return $this->urgencyLevel==='critical';}
    public static function fromRow(array $row): self { return new self((int)$row['id'],(int)$row['facility_id'],(string)$row['bloodType'],(int)$row['quantity'],(string)$row['urgencyLevel']); }
    public static function level(int $q): string { return $q < 5 ? 'critical' : ($q < 15 ? 'low' : 'normal'); }
    public static function all(): array { return Database::q('SELECT s.*,f.name facility FROM blood_stocks s JOIN facilities f ON f.id=s.facility_id ORDER BY f.name,s.bloodType')->fetchAll(); }
    public static function urgent(): array { return Database::q("SELECT s.*,f.name facility FROM blood_stocks s JOIN facilities f ON f.id=s.facility_id WHERE urgencyLevel<>'normal' ORDER BY urgencyLevel='critical' DESC,quantity")->fetchAll(); }
    public static function upsert(int $f,string $t,int $q,?string $u=null): void {
        if(!Facility::exists($f)||!in_array($t,self::TYPES,true)||$q<0||$q>self::MAX_QUANTITY) throw new DomainException('Les données du stock sont invalides.');
        $u=self::level($q);
        Database::q('INSERT INTO blood_stocks(facility_id,bloodType,quantity,urgencyLevel) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE quantity=VALUES(quantity),urgencyLevel=VALUES(urgencyLevel)',[$f,$t,$q,$u]);
    }
    public static function addOne(int $facilityId,string $type): void {
        Database::q("INSERT INTO blood_stocks(facility_id,bloodType,quantity,urgencyLevel) VALUES(?,?,1,'critical') ON DUPLICATE KEY UPDATE quantity=quantity+1,urgencyLevel=CASE WHEN quantity+1<5 THEN 'critical' WHEN quantity+1<15 THEN 'low' ELSE 'normal' END",[$facilityId,$type]);
    }
    public static function delete(int $id): void { Database::q('DELETE FROM blood_stocks WHERE id=?',[$id]); }
}
