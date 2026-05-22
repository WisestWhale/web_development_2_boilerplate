<?php

namespace App\Models;

class Breach
{
    public ?int $id;
    public string $breach_name;
    public string $domain;
    public string $breach_date;
    public int $pwn_count;
    public int $severity;
    public ?string $data_classes;
    public bool $is_verified;
    public bool $is_critical;
    public string $created_at;

    public function __construct(array $data = [])
    {
        $this->id           = $data['id'] ?? null;
        $this->breach_name  = $data['breach_name'] ?? $data['Name'] ?? '';
        $this->domain       = $data['domain'] ?? $data['Domain'] ?? '';
        $this->breach_date  = $data['breach_date'] ?? $data['BreachDate'] ?? '';
        $this->pwn_count    = $data['pwn_count'] ?? $data['PwnCount'] ?? 0;
        $this->severity     = $data['severity'] ?? 1;
        $this->data_classes = isset($data['data_classes']) 
            ? $data['data_classes'] 
            : (isset($data['DataClasses']) 
                ? json_encode($data['DataClasses']) 
                : null);
        $this->is_verified  = $data['is_verified'] ?? $data['IsVerified'] ?? false;
        $this->is_critical  = $data['is_critical'] ?? false;
        $this->created_at   = $data['created_at'] ?? '';
    }
}