<?php

namespace App\Repositories;

use App\Models\User;
use App\Config\Database;
use App\Repositories\Interfaces\IUserRepository;

class UserRepository implements IUserRepository
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByEmail(string $email): ?User
    {
        try {
            $stmt = $this->db->prepare('SELECT * FROM users WHERE email = ?');
            $stmt->execute([$email]);
            $data = $stmt->fetch();

            if (!$data) {
                return null;
            }

            return new User($data);
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to find user by email: ' . $e->getMessage());
        }
    }

    public function findById(int $id): ?User
    {
        try {
            $stmt = $this->db->prepare('SELECT * FROM users WHERE id = ?');
            $stmt->execute([$id]);
            $data = $stmt->fetch();

            if (!$data) {
                return null;
            }

            return new User($data);
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to find user by id: ' . $e->getMessage());
        }
    }

    public function create(User $user): User
    {
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO users (email, password, role) VALUES (?, ?, ?)'
            );
            $stmt->execute([
                $user->email,
                $user->password,
                $user->role
            ]);

            $user->id = (int)$this->db->lastInsertId();
            return $user;
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to create user: ' . $e->getMessage());
        }
    }

    public function getAll(): array
    {
        try {
            $stmt = $this->db->prepare('SELECT id, email, role, created_at FROM users');
            $stmt->execute();
            $rows = $stmt->fetchAll();

            return array_map(fn($row) => new User($row), $rows);
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to get all users: ' . $e->getMessage());
        }
    }
    public function updateRole(int $id, string $role): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET role = ? WHERE id = ?');
        $stmt->execute([$role, $id]);
        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->rowCount() > 0;
    }   

    public function updateProfile(int $id, string $email, ?string $hashedPassword): bool
    {
        if ($hashedPassword) {
            $stmt = $this->db->prepare('UPDATE users SET email = ?, password = ? WHERE id = ?');
            $stmt->execute([$email, $hashedPassword, $id]);
        } else {
            $stmt = $this->db->prepare('UPDATE users SET email = ? WHERE id = ?');
            $stmt->execute([$email, $id]);
        }
        return $stmt->rowCount() > 0;
    }

}