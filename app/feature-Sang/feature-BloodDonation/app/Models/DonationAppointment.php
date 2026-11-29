<?php
class DonationAppointment {
 const STATUS=['pending','confirmed','done','cancelled'];
 static function create(array $d): string {$code='DON-'.strtoupper(bin2hex(random_bytes(4)));Database::q('INSERT INTO donation_appointments(user_id,facility_id,bloodType,`date`,time_slot,is_anonymous,name,contact,tracking_code) VALUES(?,?,?,?,?,?,?,?,?)',[...$d,$code]);return $code;}
 private static function sel(): string{return 'SELECT a.*,f.name facility,f.city FROM donation_appointments a JOIN facilities f ON f.id=a.facility_id ';}
 static function mine(string $uid): array{return Database::q(self::sel().'WHERE a.user_id=? ORDER BY a.`date` DESC,a.time_slot DESC',[$uid])->fetchAll();}
 static function all(): array{return Database::q(self::sel().'ORDER BY a.`date` DESC,a.time_slot DESC')->fetchAll();}
 static function findTracking(string $code): ?array{$x=Database::q(self::sel().'WHERE a.tracking_code=? LIMIT 1',[strtoupper(trim($code))])->fetch();return $x?:null;}
 static function slotTaken(int $f,string $d,string $slot): bool{return (bool)Database::q("SELECT 1 FROM donation_appointments WHERE facility_id=? AND `date`=? AND time_slot=? AND status IN('pending','confirmed') LIMIT 1",[$f,$d,$slot])->fetchColumn();}
 static function setStatus(int $id,string $s): void{Database::q('UPDATE donation_appointments SET status=? WHERE id=?',[$s,$id]);}
 static function cancel(int $id,string $uid): void{Database::q("UPDATE donation_appointments SET status='cancelled' WHERE id=? AND user_id=? AND status IN('pending','confirmed')",[$id,$uid]);}
 static function stats(): array{$total=(int)Database::q('SELECT COUNT(*) FROM donation_appointments')->fetchColumn();$byStatus=Database::q('SELECT status,COUNT(*) total FROM donation_appointments GROUP BY status')->fetchAll();$byMonth=Database::q("SELECT DATE_FORMAT(`date`,'%Y-%m') month,COUNT(*) total FROM donation_appointments WHERE `date`>=DATE_SUB(CURDATE(),INTERVAL 5 MONTH) GROUP BY month ORDER BY month")->fetchAll();return ['total'=>$total,'status'=>$byStatus,'months'=>$byMonth];}
}
