<?php

namespace App\Repositories\Interfaces;

use App\Models\Breach;

interface IBreachRepository
{
    public function findByName(string $name): ?Breach;
    public function create(Breach $breach): Breach;
    public function getAll(): array;
    public function findByUserId(int $userId): array;
    public function saveUserBreach(int $userId, string $email, int $breachId): void;
    public function getRiskScore(int $userId): ?array;
    public function saveRiskScore(int $userId, int $score, string $riskLevel): void;
    public function findByUserIdPaginated(int $userId, int $limit, int $offset): array;
    public function countByUserId(int $userId): int;
}