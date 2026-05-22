<?php

namespace App\Models;

class Monitor
{
    public ?int    $id;
    public int     $user_id;
    public string  $email;
    public bool    $is_active;
    public ?string $last_checked;
    public string  $created_at;

    public function __construct(array $data = [])
    {
        $this->id           = $data['id']           ?? null;
        $this->user_id      = $data['user_id']      ?? 0;
        $this->email        = $data['email']        ?? '';
        $this->is_active    = (bool)($data['is_active'] ?? true);
        $this->last_checked = $data['last_checked'] ?? null;
        $this->created_at   = $data['created_at']   ?? '';
    }
}