<?php

namespace App\Services\Interfaces;

interface IGroqService
{
    public function generateBreachReport(
        array  $breaches,
        int    $riskScore,
        string $riskLevel
    ): string;
}