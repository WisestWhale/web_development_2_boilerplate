<?php

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;
use App\Repositories\Interfaces\IUserRepository;
use App\Services\Interfaces\IUserService;
use Firebase\JWT\JWT;

class UserService implements IUserService
{
    private IUserRepository $repository;

    public function __construct()
    {
        $this->repository = new UserRepository();
    }

    public function register(string $email, string $password): User
    {
        try {
            $existing = $this->repository->findByEmail($email);
            if ($existing) {
                throw new \InvalidArgumentException('Email already exists');
            }

            $user = new User([
                'email'    => $email,
                'password' => password_hash($password, PASSWORD_BCRYPT),
                'role'     => 'user'
            ]);

            return $this->repository->create($user);

        } catch (\InvalidArgumentException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new \RuntimeException('Registration failed: ' . $e->getMessage());
        }
    }

    public function login(string $email, string $password): string
    {
        try {
            $user = $this->repository->findByEmail($email);

            if (!$user || !password_verify($password, $user->password)) {
                throw new \InvalidArgumentException('Invalid credentials');
            }

            $payload = [
                'sub'   => $user->id,
                'email' => $user->email,
                'role'  => $user->role,
                'iat'   => time(),
                'exp'   => time() + 3600
            ];

            return JWT::encode(
                $payload,
                'thisismylongsecretkeythatisatleast32characterslong',
                'HS256'
            );

        } catch (\InvalidArgumentException $e) {
            throw $e;
        } catch (\Exception $e) {
            throw new \RuntimeException('Login failed: ' . $e->getMessage());
        }
    }

    public function getById(int $id): ?User
    {
        try {
            return $this->repository->findById($id);
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to get user: ' . $e->getMessage());
        }
    }

    public function getAll(): array
    {
        try {
            return $this->repository->getAll();
        } catch (\Exception $e) {
            throw new \RuntimeException('Failed to get users: ' . $e->getMessage());
        }
    }
    public function updateRole(int $id, string $role): bool
    {
        if (!in_array($role, ['user', 'admin'])) {
        throw new \InvalidArgumentException('Invalid role');
        }
        return $this->repository->updateRole($id, $role);
    }

    public function deleteUser(int $id): bool
    {
      return $this->repository->delete($id);
    }

    public function updateProfile(int $id, string $email, ?string $password): bool
    {
        $existing = $this->repository->findByEmail($email);
        if ($existing && $existing->id !== $id) {
            throw new \InvalidArgumentException('Email already in use');
        }
        $hash = $password ? password_hash($password, PASSWORD_BCRYPT) : null;
        return $this->repository->updateProfile($id, $email, $hash);
    }

}