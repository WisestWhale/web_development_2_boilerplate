<?php

namespace App\Repositories;

use App\Models\Monitor;
use App\Config\Database;
use App\Repositories\Interfaces\IMonitorRepository;

class MonitorRepository implements IMonitorRepository
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByUserId(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM monitors WHERE user_id = ? ORDER BY created_at DESC'
        );
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll();
        return array_map(fn($row) => new Monitor($row), $rows);
    }

    public function findByUserIdAndEmail(int $userId, string $email): ?Monitor
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM monitors WHERE user_id = ? AND email = ? LIMIT 1'
        );
        $stmt->execute([$userId, $email]);
        $data = $stmt->fetch();
        return $data ? new Monitor($data) : null;
    }

    public function create(Monitor $monitor): Monitor
    {
        $stmt = $this->db->prepare(
            'INSERT INTO monitors (user_id, email, is_active) VALUES (?, ?, ?)'
        );
        $stmt->execute([
            $monitor->user_id,
            $monitor->email,
            $monitor->is_active ? 1 : 0,
        ]);
        $monitor->id = (int) $this->db->lastInsertId();
        return $monitor;
    }

    public function deleteByIdAndUserId(int $id, int $userId): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM monitors WHERE id = ? AND user_id = ?'
        );
        $stmt->execute([$id, $userId]);
        return $stmt->rowCount() > 0;
    }

    public function getAllActive(): array
    {
        $stmt = $this->db->prepare('SELECT * FROM monitors WHERE is_active = 1');
        $stmt->execute();
        $rows = $stmt->fetchAll();
        return array_map(fn($row) => new Monitor($row), $rows);
    }

    public function updateLastChecked(int $id): void
    {
        $stmt = $this->db->prepare(
            'UPDATE monitors SET last_checked = NOW() WHERE id = ?'
        );
        $stmt->execute([$id]);
    }
}