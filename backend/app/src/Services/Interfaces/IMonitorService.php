<?php

namespace App\Services\Interfaces;

use App\Models\Monitor;

interface IMonitorService
{
    public function getUserMonitors(int $userId): array;
    public function addMonitor(int $userId, string $email): Monitor;
    public function removeMonitor(int $monitorId, int $userId): void;
}