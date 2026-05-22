<?php

namespace App\Services\Interfaces;

interface IBreachService
{
    public function checkEmail(string $email, int $userId): array;
    public function getUserBreaches(int $userId): array;
    public function getUserRiskScore(int $userId): array;
    public function getAllBreaches(): array;
    public function getAiReport(int $userId): array;
    public function getUserBreachesPaginated(int $userId, int $page, int $limit): array;
}