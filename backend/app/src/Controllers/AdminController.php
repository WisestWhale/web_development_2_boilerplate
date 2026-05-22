<?php

namespace App\Controllers;

use App\Framework\Controller;
use App\Services\UserService;
use App\Services\BreachService;
use App\Services\Interfaces\IUserService;
use App\Services\Interfaces\IBreachService;

class AdminController extends Controller
{
    private IUserService   $userService;
    private IBreachService $breachService;

    public function __construct()
    {
        $this->userService   = new UserService();
        $this->breachService = new BreachService();
    }

    public function getUsers(): void
    {
        try {
            $this->requireAdmin();
            $users = $this->userService->getAll();

            $this->sendSuccessResponse([
                'users' => array_map(fn($u) => [
                    'id'         => $u->id,
                    'email'      => $u->email,
                    'role'       => $u->role,
                    'created_at' => $u->created_at,
                ], $users),
                'total' => count($users),
            ]);

        } catch (\Exception $e) {
            $this->sendErrorResponse('Failed to get users: ' . $e->getMessage(), 500);
        }
    }

    public function getUserProfile(array $vars): void
    {
        try {
            $this->requireAdmin();

            $id   = (int) ($vars['id'] ?? 0);
            if ($id <= 0) { $this->sendErrorResponse('Invalid user ID', 400); return; }

            $user = $this->userService->getById($id);
            if (!$user) { $this->sendErrorResponse('User not found', 404); return; }

            $breaches   = $this->breachService->getUserBreaches($id);
            $riskScore  = $this->breachService->getUserRiskScore($id);

            $this->sendSuccessResponse([
                'user' => [
                    'id'         => $user->id,
                    'email'      => $user->email,
                    'role'       => $user->role,
                    'created_at' => $user->created_at,
                ],
                'breaches'   => $breaches,
                'risk_score' => $riskScore,
                'total'      => count($breaches),
            ]);

        } catch (\Exception $e) {
            $this->sendErrorResponse('Failed to get user profile: ' . $e->getMessage(), 500);
        }
    }

    public function updateUserProfile(array $vars): void
    {
        try {
            $this->requireAdmin();

            $id   = (int) ($vars['id'] ?? 0);
            $data = $this->mapPostDataToClass(\stdClass::class);

            if ($id <= 0) { $this->sendErrorResponse('Invalid user ID', 400); return; }

            $user = $this->userService->getById($id);
            if (!$user) { $this->sendErrorResponse('User not found', 404); return; }

            if (empty($data->email)) {
                $this->sendErrorResponse('Email is required', 400); return;
            }
            if (!filter_var($data->email, FILTER_VALIDATE_EMAIL)) {
                $this->sendErrorResponse('Invalid email format', 400); return;
            }
            if (!empty($data->password) && strlen($data->password) < 6) {
                $this->sendErrorResponse('Password must be at least 6 characters', 400); return;
            }
            if (!empty($data->role) && !in_array($data->role, ['user', 'admin'])) {
                $this->sendErrorResponse('Invalid role', 400); return;
            }

            $this->userService->updateProfile(
                $id,
                $data->email,
                !empty($data->password) ? $data->password : null
            );

            if (!empty($data->role)) {
                $this->userService->updateRole($id, $data->role);
            }

            $updated = $this->userService->getById($id);
            $this->sendSuccessResponse([
                'message' => 'User updated successfully',
                'user'    => [
                    'id'    => $updated->id,
                    'email' => $updated->email,
                    'role'  => $updated->role,
                ],
            ]);

        } catch (\InvalidArgumentException $e) {
            $this->sendErrorResponse($e->getMessage(), 409);
        } catch (\Exception $e) {
            $this->sendErrorResponse('Failed to update user: ' . $e->getMessage(), 500);
        }
    }

    public function updateRole(array $vars): void
    {
        try {
            $this->requireAdmin();

            $id   = (int) ($vars['id'] ?? 0);
            $data = $this->mapPostDataToClass(\stdClass::class);

            if ($id <= 0) { $this->sendErrorResponse('Invalid user ID', 400); return; }
            if (empty($data->role)) { $this->sendErrorResponse('Role is required', 400); return; }

            $this->userService->updateRole($id, $data->role);
            $this->sendSuccessResponse(['message' => 'Role updated successfully']);

        } catch (\InvalidArgumentException $e) {
            $this->sendErrorResponse($e->getMessage(), 400);
        } catch (\Exception $e) {
            $this->sendErrorResponse('Failed to update role: ' . $e->getMessage(), 500);
        }
    }

    public function deleteUser(array $vars): void
    {
        try {
            $authUser = $this->requireAdmin();

            $id = (int) ($vars['id'] ?? 0);
            if ($id <= 0) { $this->sendErrorResponse('Invalid user ID', 400); return; }
            if ($id === (int) $authUser->sub) {
                $this->sendErrorResponse('You cannot delete your own account', 400); return;
            }

            $this->userService->deleteUser($id);
            $this->sendSuccessResponse(['message' => 'User deleted successfully']);

        } catch (\Exception $e) {
            $this->sendErrorResponse('Failed to delete user: ' . $e->getMessage(), 500);
        }
    }
}