<?php

declare(strict_types=1);

final class HealthGoal
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function all(int $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM ht_health_goals WHERE user_id = ? ORDER BY created_at DESC'
        );
        $statement->execute([$userId]);

        return $statement->fetchAll();
    }

    public function create(int $userId, array $data): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO ht_health_goals '
            . '(user_id, goal_type, target_value, unit, start_date, end_date, status) '
            . 'VALUES (?, ?, ?, ?, ?, ?, ?)'
        );

        $statement->execute([
            $userId,
            $data['goal_type'],
            $data['target_value'],
            $data['unit'],
            $data['start_date'],
            $data['end_date'],
            'active',
        ]);
    }
}
