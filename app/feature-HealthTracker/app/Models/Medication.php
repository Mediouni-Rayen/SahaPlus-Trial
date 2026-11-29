<?php

declare(strict_types=1);

final class Medication
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function all(int $userId): array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM ht_medications WHERE user_id = ? ORDER BY is_active DESC, name'
        );
        $statement->execute([$userId]);

        return $statement->fetchAll();
    }

    public function create(int $userId, array $data): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO ht_medications '
            . '(user_id, name, dosage, instructions, start_date, end_date, quantity_remaining, is_active) '
            . 'VALUES (?, ?, ?, ?, ?, ?, ?, 1)'
        );

        $statement->execute([
            $userId,
            $data['name'],
            $data['dosage'],
            $data['instructions'],
            $data['start_date'],
            $data['end_date'],
            $data['quantity_remaining'],
        ]);
    }

    public function find(int $id, int $userId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM ht_medications WHERE id = ? AND user_id = ?'
        );
        $statement->execute([$id, $userId]);

        return $statement->fetch() ?: null;
    }

    public function delete(int $id, int $userId): void
    {
        $statement = $this->db->prepare(
            'DELETE FROM ht_medications WHERE id = ? AND user_id = ?'
        );
        $statement->execute([$id, $userId]);
    }
}
