<?php

namespace App\Controllers;

use App\Framework\Controller;
use App\Services\BreachService;
use App\Services\Interfaces\IBreachService;

class BreachController extends Controller
{
    private IBreachService $breachService;

    public function __construct()
    {
        $this->breachService = new BreachService();
    }

    public function check(): void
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

            $result = $this->breachService->checkEmail(
                $data->email,
                (int) $authUser->sub
            );

            $this->sendSuccessResponse($result);

        } catch (\InvalidArgumentException $e) {
            $this->sendErrorResponse($e->getMessage(), 400);
        } catch (\Exception $e) {
            $this->sendErrorResponse('Breach check failed: ' . $e->getMessage(), 500);
        }
    }

    public function myBreaches(): void
    {
        try {
            $authUser = $this->getAuthUser();

            $page   = max(1, (int) ($_GET['page']  ?? 1));
            $limit  = max(1, (int) ($_GET['limit'] ?? 10));
            $filter = $_GET['filter'] ?? null;

            $result = $this->breachService->getUserBreachesPaginated(
                (int) $authUser->sub,
                $page,
                $limit
            );

            if ($filter) {
                $result['breaches'] = array_values(array_filter(
                    $result['breaches'],
                    fn($b) => stripos($b->breach_name, $filter) !== false
                           || stripos($b->domain,      $filter) !== false
                ));
            }

            $this->sendSuccessResponse($result);

        } catch (\Exception $e) {
            $this->sendErrorResponse('Failed to get breaches: ' . $e->getMessage(), 500);
        }
    }

    public function myRiskScore(): void
    {
        try {
            $authUser  = $this->getAuthUser();
            $riskScore = $this->breachService->getUserRiskScore((int) $authUser->sub);

            $this->sendSuccessResponse($riskScore);

        } catch (\Exception $e) {
            $this->sendErrorResponse('Failed to get risk score: ' . $e->getMessage(), 500);
        }
    }

    public function getAllBreaches(): void
    {
        try {
            $this->requireAdmin();
            $breaches = $this->breachService->getAllBreaches();

            $this->sendSuccessResponse([
                'breaches' => $breaches,
                'total'    => count($breaches),
            ]);

        } catch (\Exception $e) {
            $this->sendErrorResponse('Failed to get breaches: ' . $e->getMessage(), 500);
        }
    }

    public function aiReport(): void
    {
        try {
            $authUser = $this->getAuthUser();
            $report   = $this->breachService->getAiReport((int) $authUser->sub);

            $this->sendSuccessResponse($report);

        } catch (\Exception $e) {
            $this->sendErrorResponse('Failed to generate report: ' . $e->getMessage(), 500);
        }
    }

    public function getById(array $vars): void
    {
        try {
            $this->getAuthUser();
            $id = (int) ($vars['id'] ?? 0);
            if ($id <= 0) { $this->sendErrorResponse('Invalid ID', 400); return; }
            $breach = $this->breachService->getById($id);
            if (!$breach) { $this->sendErrorResponse('Breach not found', 404); return; }
            $this->sendSuccessResponse(['breach' => $breach]);
        } catch (\Exception $e) {
            $this->sendErrorResponse('Failed to get breach: ' . $e->getMessage(), 500);
        }
    }

}