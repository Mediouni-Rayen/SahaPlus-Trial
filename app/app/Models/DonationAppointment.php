<?php
declare(strict_types=1);

final class DonationAppointment
{
    public const STATUS = ['pending','confirmed','done','cancelled'];
    public const SLOTS = ['08:00-09:00','09:00-10:00','10:00-11:00','11:00-12:00','13:00-14:00','14:00-15:00'];
    private int $id; private string $userId; private int $facilityId; private string $bloodType; private string $date; private string $timeSlot; private string $status;
    public function __construct(int $id,string $userId,int $facilityId,string $bloodType,string $date,string $timeSlot,string $status) {
        $this->id=$id;$this->userId=$userId;$this->facilityId=$facilityId;$this->bloodType=$bloodType;$this->date=$date;$this->timeSlot=$timeSlot;$this->status=$status;
    }
    public function getId():int{return $this->id;}
    public function getStatus():string{return $this->status;}
    public function canBeCancelled():bool{return in_array($this->status,['pending','confirmed'],true);}
    public function canBeEdited():bool{return $this->status==='pending';}
    public static function fromRow(array $row): self { return new self((int)$row['id'],(string)$row['user_id'],(int)$row['facility_id'],(string)$row['bloodType'],(string)$row['date'],(string)$row['time_slot'],(string)$row['status']); }

    private static function selectSql(): string { return 'SELECT a.*,f.name facility,f.city FROM donation_appointments a JOIN facilities f ON f.id=a.facility_id '; }
    public static function create(array $d): string {
        $pdo=Database::pdo(); $pdo->beginTransaction();
        try {
            self::assertDonorEligible((string)$d[0],(string)$d[3]);
            if(self::slotTaken((int)$d[1],(string)$d[3],(string)$d[4])) throw new DomainException('Ce créneau est déjà réservé.');
            $code='DON-'.strtoupper(bin2hex(random_bytes(4)));
            try {
                Database::q('INSERT INTO donation_appointments(user_id,facility_id,bloodType,`date`,time_slot,is_anonymous,name,contact,tracking_code) VALUES(?,?,?,?,?,?,?,?,?)',[...$d,$code]);
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') throw new DomainException('Ce créneau vient d’être réservé par une autre personne.');
                throw $e;
            }
            $pdo->commit(); return $code;
        } catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }
    private static function assertDonorEligible(string $uid,string $appointmentDate): void {
        $active=(int)Database::q("SELECT COUNT(*) FROM donation_appointments WHERE user_id=? AND status IN('pending','confirmed')",[$uid])->fetchColumn();
        if($active>0) throw new DomainException('Vous avez déjà un rendez-vous actif. Annulez-le avant d’en réserver un autre.');
        $last=Database::q("SELECT MAX(`date`) FROM donation_appointments WHERE user_id=? AND status='done'",[$uid])->fetchColumn();
        if($last && $appointmentDate < date('Y-m-d',strtotime($last.' +56 days'))) throw new DomainException('Un délai de 56 jours doit être respecté entre deux dons.');
    }
    public static function mine(string $uid):array{return Database::q(self::selectSql().'WHERE a.user_id=? ORDER BY a.`date` DESC,a.time_slot DESC',[$uid])->fetchAll();}
    public static function all():array{return Database::q(self::selectSql().'ORDER BY a.`date` DESC,a.time_slot DESC')->fetchAll();}
    public static function find(int $id):?array{$r=Database::q(self::selectSql().'WHERE a.id=?',[$id])->fetch();return $r?:null;}
    public static function findTracking(string $code):?array{$r=Database::q(self::selectSql().'WHERE a.tracking_code=? LIMIT 1',[strtoupper(trim($code))])->fetch();return $r?:null;}

    /**
     * Vérifie si un créneau est déjà occupé par un rendez-vous actif.
     * $exceptId permet d'ignorer le rendez-vous en cours lors d'une modification.
     */
    public static function slotTaken(int $facilityId, string $date, string $slot, int $exceptId = 0): bool
    {
        return (bool) Database::q(
            "SELECT 1
             FROM donation_appointments
             WHERE facility_id = ?
               AND `date` = ?
               AND time_slot = ?
               AND status IN ('pending', 'confirmed')
               AND id <> ?
             LIMIT 1",
            [$facilityId, $date, $slot, $exceptId]
        )->fetchColumn();
    }
    public static function slotAvailability(int $facilityId, string $date): array {
        $taken = Database::q("SELECT time_slot FROM donation_appointments WHERE facility_id=? AND `date`=? AND status IN ('pending','confirmed')", [$facilityId, $date])->fetchAll(PDO::FETCH_COLUMN);
        $result = [];
        foreach (self::SLOTS as $slot) {
            $past = $date < date('Y-m-d') || ($date === date('Y-m-d') && substr($slot, 0, 5) <= date('H:i'));
            $result[$slot] = $past ? 'passed' : (in_array($slot, $taken, true) ? 'full' : 'free');
        }
        return $result;
    }

    public static function updateDetails(int $id,string $uid,array $d):void {
        $pdo=Database::pdo();$pdo->beginTransaction();
        try{
            $a=Database::q("SELECT * FROM donation_appointments WHERE id=? AND user_id=? FOR UPDATE",[$id,$uid])->fetch();
            if(!$a||$a['status']!=='pending')throw new DomainException('Seuls les rendez-vous en attente peuvent être modifiés.');
            if(self::slotTaken((int)$d['facility_id'],$d['date'],$d['time_slot'],$id))throw new DomainException('Ce créneau est déjà réservé.');
            try {
                Database::q('UPDATE donation_appointments SET facility_id=?,bloodType=?,`date`=?,time_slot=?,is_anonymous=?,name=?,contact=? WHERE id=? AND user_id=?',[$d['facility_id'],$d['bloodType'],$d['date'],$d['time_slot'],$d['is_anonymous'],$d['name'],$d['contact'],$id,$uid]);
            } catch(PDOException $e) {
                if($e->getCode()==='23000')throw new DomainException('Ce créneau ou ce donneur possède déjà un rendez-vous actif.');
                throw $e;
            }
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }
    public static function delete(int $id,string $uid):bool {
        $r=Database::q("DELETE FROM donation_appointments WHERE id=? AND user_id=? AND status IN('pending','confirmed')",[$id,$uid]);
        return $r->rowCount()===1;
    }
    public static function setStatus(int $id,string $newStatus):void {
        if(!in_array($newStatus,self::STATUS,true))throw new DomainException('Statut invalide.');
        $pdo=Database::pdo();$pdo->beginTransaction();
        try{
            $a=Database::q('SELECT * FROM donation_appointments WHERE id=? FOR UPDATE',[$id])->fetch();
            if(!$a)throw new DomainException('Rendez-vous introuvable.');
            $allowed=['pending'=>['confirmed','cancelled'],'confirmed'=>['done','cancelled'],'done'=>[],'cancelled'=>[]];
            if(!in_array($newStatus,$allowed[$a['status']]??[],true))throw new DomainException('Cette transition de statut est interdite.');
            Database::q('UPDATE donation_appointments SET status=? WHERE id=?',[$newStatus,$id]);
            if($newStatus==='done')BloodStock::addOne((int)$a['facility_id'],(string)$a['bloodType']);
            $pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
    }
    public static function cancelDonor(int $id,string $uid):bool {
        $r=Database::q("UPDATE donation_appointments SET status='cancelled' WHERE id=? AND user_id=? AND status IN('pending','confirmed')",[$id,$uid]);
        return $r->rowCount()===1;
    }
    public static function stats():array {
        $total=(int)Database::q('SELECT COUNT(*) FROM donation_appointments')->fetchColumn();
        $byStatus=Database::q('SELECT status,COUNT(*) total FROM donation_appointments GROUP BY status')->fetchAll();
        $byMonth=Database::q("SELECT DATE_FORMAT(`date`,'%Y-%m') month,COUNT(*) total FROM donation_appointments WHERE `date`>=DATE_SUB(CURDATE(),INTERVAL 5 MONTH) GROUP BY month ORDER BY month")->fetchAll();
        return ['total'=>$total,'status'=>$byStatus,'months'=>$byMonth];
    }
}
