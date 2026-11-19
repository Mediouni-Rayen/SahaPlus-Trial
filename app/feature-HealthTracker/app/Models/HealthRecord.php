<?php
declare(strict_types=1);
final class HealthRecord {
 private PDO $db; public function __construct(){ $this->db=Database::connection(); }
 public function all(int $uid): array {$s=$this->db->prepare('SELECT * FROM ht_health_records WHERE user_id=? ORDER BY recorded_at DESC,id DESC');$s->execute([$uid]);return $s->fetchAll();}
 public function latest(int $uid,int $limit=6): array {$s=$this->db->prepare('SELECT * FROM ht_health_records WHERE user_id=? ORDER BY recorded_at DESC,id DESC LIMIT '.max(1,min(50,$limit)));$s->execute([$uid]);return $s->fetchAll();}
 public function create(int $uid,array $d): void {$s=$this->db->prepare('INSERT INTO ht_health_records(user_id,record_type,value,unit,recorded_at,notes) VALUES(?,?,?,?,?,?)');$s->execute([$uid,$d['record_type'],$d['value'],$d['unit'],$d['recorded_at'],$d['notes']]);}
 public function find(int $id,int $uid): ?array {$s=$this->db->prepare('SELECT * FROM ht_health_records WHERE id=? AND user_id=?');$s->execute([$id,$uid]);return $s->fetch()?:null;}
 public function update(int $id,int $uid,array $d): void {$s=$this->db->prepare('UPDATE ht_health_records SET record_type=?,value=?,unit=?,recorded_at=?,notes=? WHERE id=? AND user_id=?');$s->execute([$d['record_type'],$d['value'],$d['unit'],$d['recorded_at'],$d['notes'],$id,$uid]);}
 public function delete(int $id,int $uid): void {$s=$this->db->prepare('DELETE FROM ht_health_records WHERE id=? AND user_id=?');$s->execute([$id,$uid]);}
 public function count(int $uid): int {$s=$this->db->prepare('SELECT COUNT(*) FROM ht_health_records WHERE user_id=?');$s->execute([$uid]);return (int)$s->fetchColumn();}
}
