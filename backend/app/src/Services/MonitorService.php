<?php

namespace App\Services;

use App\Models\Monitor;
use App\Repositories\MonitorRepository;
use App\Repositories\Interfaces\IMonitorRepository;
use App\Services\Interfaces\IMonitorService;

class MonitorService implements IMonitorService
{
    private IMonitorRepository $repository;

    public function __construct()
    {
        $this->repository = new MonitorRepository();
    }

    public function getUserMonitors(int $userId): array
    {
        $monitors = $this->repository->findByUserId($userId);

        return array_map(fn(Monitor $m) => [
            'id'           => $m->id,
            'email'        => $m->email,
            'is_active'    => $m->is_active,
            'last_checked' => $m->last_checked,
            'created_at'   => $m->created_at,
        ], $monitors);
    }

    public function addMonitor(int $userId, string $email): Monitor
    {
        $existing = $this->repository->findByUserIdAndEmail($userId, $email);

        if ($existing) {
            throw new \InvalidArgumentException(
                "You are already monitoring {$email}"
            );
        }

        $monitor = new Monitor([
            'user_id'   => $userId,
            'email'     => $email,
            'is_active' => true,
        ]);

        return $this->repository->create($monitor);
    }

    public function removeMonitor(int $monitorId, int $userId): void
    {
        $deleted = $this->repository->deleteByIdAndUserId($monitorId, $userId);

        if (!$deleted) {
            throw new \RuntimeException('Monitor not found or access denied');
        }
    }
}