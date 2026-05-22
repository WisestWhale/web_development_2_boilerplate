<?php

namespace App\Models;

class User
{
    public ?int $id;
    public string $email;
    public string $password;
    public string $role;
    public string $created_at;

    public function __construct(array $data = [])
    {
        $this->id = $data['id'] ?? null;
        $this->email = $data['email'] ?? '';
        $this->password = $data['password'] ?? '';
        $this->role = $data['role'] ?? 'user';
        $this->created_at = $data['created_at'] ?? '';
    }
}