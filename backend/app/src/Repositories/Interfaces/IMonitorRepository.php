<?php

namespace App\Repositories\Interfaces;

use App\Models\Monitor;

interface IMonitorRepository
{
    public function findByUserId(int $userId): array;
    public function findByUserIdAndEmail(int $userId, string $email): ?Monitor;
    public function create(Monitor $monitor): Monitor;
    public function deleteByIdAndUserId(int $id, int $userId): bool;
    public function getAllActive(): array;
    public function updateLastChecked(int $id): void;
}