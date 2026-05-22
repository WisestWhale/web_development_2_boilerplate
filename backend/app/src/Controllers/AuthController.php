<?php

namespace App\Controllers;

use App\Framework\Controller;
use App\Services\UserService;
use App\Services\Interfaces\IUserService;

class AuthController extends Controller
{
    private IUserService $userService;

    public function __construct()
    {
        $this->userService = new UserService();
    }

    public function register()
    {
        try {
            $data = $this->mapPostDataToClass(\stdClass::class);

            if (empty($data->email) || empty($data->password)) {
                return $this->sendErrorResponse('Email and password are required', 400);
            }

            if (!filter_var($data->email, FILTER_VALIDATE_EMAIL)) {
                return $this->sendErrorResponse('Invalid email format', 400);
            }

            if (strlen($data->password) < 6) {
                return $this->sendErrorResponse('Password must be at least 6 characters', 400);
            }

            $user = $this->userService->register($data->email, $data->password);

            return $this->sendSuccessResponse([
                'message' => 'User registered successfully',
                'user' => [
                    'id'    => $user->id,
                    'email' => $user->email,
                    'role'  => $user->role
                ]
            ], 201);

        } catch (\InvalidArgumentException $e) {
            return $this->sendErrorResponse($e->getMessage(), 409);
        } catch (\Exception $e) {
            return $this->sendErrorResponse('Internal server error', 500);
        }
    }

    public function login()
    {
        try {
            $data = $this->mapPostDataToClass(\stdClass::class);

            if (empty($data->email) || empty($data->password)) {
                return $this->sendErrorResponse('Email and password are required', 400);
            }

            $token = $this->userService->login($data->email, $data->password);

            return $this->sendSuccessResponse([
                'message' => 'Login successful',
                'token'   => $token
            ]);

        } catch (\InvalidArgumentException $e) {
            return $this->sendErrorResponse($e->getMessage(), 401);
        } catch (\Exception $e) {
            return $this->sendErrorResponse('Internal server error', 500);
        }
    }

    public function me()
    {
        try {
            $userId = $this->getAuthUserId();
            $user = $this->userService->getById($userId);

            if (!$user) {
                return $this->sendErrorResponse('User not found', 404);
            }

            return $this->sendSuccessResponse([
                'id'         => $user->id,
                'email'      => $user->email,
                'role'       => $user->role,
                'created_at' => $user->created_at
            ]);

        } catch (\Exception $e) {
            return $this->sendErrorResponse('Internal server error', 500);
        }
    }

    public function updateProfile(): void
    {
        try {
            $userId = $this->getAuthUserId();
            $data   = $this->mapPostDataToClass(\stdClass::class);

            if (empty($data->email)) {
                $this->sendErrorResponse('Email is required', 400); return;
            }
            if (!filter_var($data->email, FILTER_VALIDATE_EMAIL)) {
                $this->sendErrorResponse('Invalid email format', 400); return;
            }
            if (!empty($data->password) && strlen($data->password) < 6) {
                $this->sendErrorResponse('Password must be at least 6 characters', 400); return;
            }

            $this->userService->updateProfile(
                $userId,
                $data->email,
                !empty($data->password) ? $data->password : null
            );

            $user = $this->userService->getById($userId);
            $this->sendSuccessResponse([
                'message' => 'Profile updated successfully',
                'user'    => ['id' => $user->id, 'email' => $user->email, 'role' => $user->role]
            ]);
        } catch (\InvalidArgumentException $e) {
            $this->sendErrorResponse($e->getMessage(), 409);
        } catch (\Exception $e) {
            $this->sendErrorResponse('Failed to update profile: ' . $e->getMessage(), 500);
        }
    }

}