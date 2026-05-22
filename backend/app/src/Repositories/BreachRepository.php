<?php

namespace App\Repositories;

use App\Models\Breach;
use App\Config\Database;
use App\Repositories\Interfaces\IBreachRepository;

class BreachRepository implements IBreachRepository
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByName(string $name): ?Breach
    {
        try {
            $stmt = $this->db->prepare('SELECT * FROM breaches WHERE breach_name = ?');
            $stmt->execute([$name]);
            $data = $stmt->fetch();

            if (!$data) {
                return null;
            }

            return new Breach($data);
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to find breach: ' . $e->getMessage());
        }
    }

    public function create(Breach $breach): Breach
    {
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO breaches 
                (breach_name, domain, breach_date, pwn_count, severity, data_classes, is_verified, is_critical) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $breach->breach_name,
                $breach->domain,
                $breach->breach_date,
                $breach->pwn_count,
                $breach->severity,
                $breach->data_classes,
                $breach->is_verified,
                $breach->is_critical
            ]);

            $breach->id = (int)$this->db->lastInsertId();
            return $breach;
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to create breach: ' . $e->getMessage());
        }
    }

    public function getAll(): array
    {
        try {
            $stmt = $this->db->prepare('SELECT * FROM breaches');
            $stmt->execute();
            $rows = $stmt->fetchAll();

            return array_map(fn($row) => new Breach($row), $rows);
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to get breaches: ' . $e->getMessage());
        }
    }

    public function findByUserId(int $userId): array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT b.*, ub.email, ub.checked_at 
                FROM breaches b 
                JOIN user_breaches ub ON b.id = ub.breach_id 
                WHERE ub.user_id = ?
                ORDER BY ub.checked_at DESC'
            );
            $stmt->execute([$userId]);
            $rows = $stmt->fetchAll();

            return array_map(fn($row) => new Breach($row), $rows);
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to get user breaches: ' . $e->getMessage());
        }
    }

    public function saveUserBreach(int $userId, string $email, int $breachId): void
    {
        try {
            // Check if already exists to avoid duplicates
            $stmt = $this->db->prepare(
                'SELECT id FROM user_breaches 
                WHERE user_id = ? AND email = ? AND breach_id = ?'
            );
            $stmt->execute([$userId, $email, $breachId]);

            if (!$stmt->fetch()) {
                $stmt = $this->db->prepare(
                    'INSERT INTO user_breaches (user_id, email, breach_id) VALUES (?, ?, ?)'
                );
                $stmt->execute([$userId, $email, $breachId]);
            }
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to save user breach: ' . $e->getMessage());
        }
    }

    public function getRiskScore(int $userId): ?array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT * FROM risk_scores WHERE user_id = ? ORDER BY calculated_at DESC LIMIT 1'
            );
            $stmt->execute([$userId]);
            return $stmt->fetch() ?: null;
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to get risk score: ' . $e->getMessage());
        }
    }

    public function saveRiskScore(int $userId, int $score, string $riskLevel): void
    {
        try {
            // Delete old score and insert new one
            $stmt = $this->db->prepare('DELETE FROM risk_scores WHERE user_id = ?');
            $stmt->execute([$userId]);

            $stmt = $this->db->prepare(
                'INSERT INTO risk_scores (user_id, score, risk_level) VALUES (?, ?, ?)'
            );
            $stmt->execute([$userId, $score, $riskLevel]);
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to save risk score: ' . $e->getMessage());
        }
    }

    public function findByUserIdPaginated(int $userId, int $limit, int $offset): array
    {
        $stmt = $this->db->prepare(
        'SELECT b.*, ub.email, ub.checked_at
         FROM breaches b
         JOIN user_breaches ub ON b.id = ub.breach_id
         WHERE ub.user_id = ?
         ORDER BY ub.checked_at DESC
         LIMIT ? OFFSET ?'
         );
        $stmt->execute([$userId, $limit, $offset]);
        $rows = $stmt->fetchAll();
        return array_map(fn($row) => new Breach($row), $rows);
    }

    public function countByUserId(int $userId): int
    {
     $stmt = $this->db->prepare(
        'SELECT COUNT(*) FROM user_breaches WHERE user_id = ?'
        );
        $stmt->execute([$userId]);
        return (int) $stmt->fetchColumn();
    }

    public function findById(int $id): ?Breach
    {
        try {
            $stmt = $this->db->prepare('SELECT * FROM breaches WHERE id = ?');
            $stmt->execute([$id]);
            $data = $stmt->fetch();
            if (!$data) return null;
            return new Breach($data);
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to find breach: ' . $e->getMessage());
        }
    }

}