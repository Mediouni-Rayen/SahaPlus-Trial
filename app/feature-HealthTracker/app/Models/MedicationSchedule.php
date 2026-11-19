<?php

declare(strict_types=1);

final class MedicationSchedule
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function all(int $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT schedules.*, medications.name AS medication_name, medications.dosage '
            . 'FROM ht_medication_schedules AS schedules '
            . 'INNER JOIN ht_medications AS medications '
            . 'ON medications.id = schedules.medication_id '
            . 'WHERE schedules.user_id = ? ORDER BY schedules.time_of_day'
        );
        $statement->execute([$userId]);

        return $statement->fetchAll();
    }

    public function create(int $userId, array $data): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO ht_medication_schedules '
            . '(user_id, medication_id, time_of_day, frequency, days_of_week) '
            . 'SELECT ?, id, ?, ?, ? FROM ht_medications WHERE id = ? AND user_id = ?'
        );

        $statement->execute([
            $userId,
            $data['time_of_day'],
            $data['frequency'],
            $data['days_of_week'],
            $data['medication_id'],
            $userId,
        ]);
    }
}
