<?php

declare(strict_types=1);

final class IntakeLog
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function all(int $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT logs.*, medications.name AS medication_name '
            . 'FROM ht_intake_logs AS logs '
            . 'INNER JOIN ht_medications AS medications '
            . 'ON medications.id = logs.medication_id '
            . 'WHERE logs.user_id = ? '
            . 'ORDER BY logs.taken_at DESC LIMIT 100'
        );
        $statement->execute([$userId]);

        return $statement->fetchAll();
    }

    public function log(int $userId, int $medicationId, string $status, string $notes = ''): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO ht_intake_logs (user_id, medication_id, status, taken_at, notes) '
            . 'SELECT ?, id, ?, NOW(), ? FROM ht_medications WHERE id = ? AND user_id = ?'
        );

        $statement->execute([$userId, $status, $notes, $medicationId, $userId]);
    }
}
