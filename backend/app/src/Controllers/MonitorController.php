<?php

namespace App\Controllers;

use App\Framework\Controller;
use App\Services\MonitorService;
use App\Services\Interfaces\IMonitorService;

class MonitorController extends Controller
{
    private IMonitorService $monitorService;

    public function __construct()
    {
        $this->monitorService = new MonitorService();
    }

    public function list(): void
    {
        try {
            $authUser = $this->getAuthUser();
            $monitors = $this->monitorService->getUserMonitors((int) $authUser->sub);

            $this->sendSuccessResponse([
                'monitors' => $monitors,
                'total'    => count($monitors),
            ]);

        } catch (\Exception $e) {
            $this->sendErrorResponse('Failed to get monitors: ' . $e->getMessage(), 500);
        }
    }

    public function add(): void
    {
        try {
            $authUser = $this->getAuthUser();
            $data     = $this->mapPostDataToClass(\stdClass::class);

            if (empty($data->email)) {
                $this->sendErrorResponse('Email is required', 400);
                return;
            }

            if (!filter_var($data->email, FILTER_VALIDATE_EMAIL)) {
                $this->sendErrorResponse('Invalid email format', 400);
                return;
            }

            $monitor = $this->monitorService->addMonitor(
                (int) $authUser->sub,
                $data->email
            );

            $this->sendSuccessResponse([
                'message' => 'Now monitoring ' . $monitor->email,
                'monitor' => [
                    'id'        => $monitor->id,
                    'email'     => $monitor->email,
                    'is_active' => $monitor->is_active,
                ]
            ], 201);

        } catch (\InvalidArgumentException $e) {
            $this->sendErrorResponse($e->getMessage(), 409);
        } catch (\Exception $e) {
            $this->sendErrorResponse('Failed to add monitor: ' . $e->getMessage(), 500);
        }
    }

    public function remove(array $vars): void
    {
        try {
            $authUser  = $this->getAuthUser();
            $monitorId = (int) ($vars['id'] ?? 0);

            if ($monitorId <= 0) {
                $this->sendErrorResponse('Invalid monitor ID', 400);
                return;
            }

            $this->monitorService->removeMonitor($monitorId, (int) $authUser->sub);

            $this->sendSuccessResponse([
                'message' => 'Monitor removed successfully'
            ]);

        } catch (\RuntimeException $e) {
            $this->sendErrorResponse($e->getMessage(), 404);
        } catch (\Exception $e) {
            $this->sendErrorResponse('Failed to remove monitor: ' . $e->getMessage(), 500);
        }
    }
}