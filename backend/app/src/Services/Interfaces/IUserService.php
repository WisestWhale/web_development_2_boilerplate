<?php

namespace App\Services\Interfaces;

use App\Models\User;

interface IUserService
{
    public function register(string $email, string $password): User;
    public function login(string $email, string $password): string;
    public function getById(int $id): ?User;
    public function getAll(): array;
    public function updateRole(int $id, string $role): bool;
    public function deleteUser(int $id): bool;
}