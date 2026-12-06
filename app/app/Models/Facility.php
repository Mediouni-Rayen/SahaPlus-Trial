<?php
declare(strict_types=1);

final class Facility
{
    private int $id;
    private string $name;
    private string $city;
    private float $lat;
    private float $lng;
    private bool $accessible;

    public function __construct(int $id, string $name, string $city, float $lat, float $lng, bool $accessible = true)
    {
        $this->id = $id; $this->name = $name; $this->city = $city;
        $this->lat = $lat; $this->lng = $lng; $this->accessible = $accessible;
    }
    public function getId(): int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getCity(): string { return $this->city; }
    public function getLat(): float { return $this->lat; }
    public function getLng(): float { return $this->lng; }
    public function isAccessible(): bool { return $this->accessible; }
    public static function fromRow(array $row): self { return new self((int)$row['id'],(string)$row['name'],(string)$row['city'],(float)$row['lat'],(float)$row['lng'],(bool)$row['accessible']); }

    public static function all(): array { return Database::q('SELECT * FROM facilities ORDER BY name')->fetchAll(); }
    public static function exists(int $id): bool { return (bool) Database::q('SELECT 1 FROM facilities WHERE id=?', [$id])->fetchColumn(); }
    public static function existsByNameCity(string $name, string $city, int $exceptId = 0): bool { return (bool) Database::q('SELECT 1 FROM facilities WHERE LOWER(name)=LOWER(?) AND LOWER(city)=LOWER(?) AND id<>? LIMIT 1', [$name, $city, $exceptId])->fetchColumn(); }
    public static function find(int $id): ?array { $r=Database::q('SELECT * FROM facilities WHERE id=?',[$id])->fetch(); return $r ?: null; }
    public static function create(array $d): void { Database::q('INSERT INTO facilities(name,city,lat,lng,`accessible`) VALUES(?,?,?,?,?)',[$d['name'],$d['city'],$d['lat'],$d['lng'],$d['accessible']]); }
    public static function update(int $id,array $d): void { Database::q('UPDATE facilities SET name=?,city=?,lat=?,lng=?,`accessible`=? WHERE id=?',[$d['name'],$d['city'],$d['lat'],$d['lng'],$d['accessible'],$id]); }
    public static function delete(int $id): void {
        $used=(int)Database::q('SELECT COUNT(*) FROM donation_appointments WHERE facility_id=?',[$id])->fetchColumn();
        if ($used) throw new DomainException('Impossible de supprimer ce centre : des rendez-vous y sont associés.');
        Database::q('DELETE FROM facilities WHERE id=?',[$id]);
    }
    public static function withNeeds(): array {
        $f=self::all(); $n=Database::q("SELECT facility_id,bloodType,urgencyLevel FROM blood_stocks WHERE urgencyLevel<>'normal'")->fetchAll();
        foreach($f as &$x){$x['lat']=(float)$x['lat'];$x['lng']=(float)$x['lng'];$x['accessible']=(bool)$x['accessible'];$x['needs']=array_values(array_filter($n,fn($r)=>$r['facility_id']==$x['id']));}
        return $f;
    }
}
