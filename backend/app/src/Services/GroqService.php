<?php

namespace App\Services;

use App\Services\Interfaces\IGroqService;

class GroqService implements IGroqService
{
    private string $apiUrl = 'https://api.groq.com/openai/v1/chat/completions';
    private string $model  = 'llama3-8b-8192';
    private string $apiKey;

    public function __construct()
    {
        $this->apiKey = $_ENV['GROQ_API_KEY'] ?? '';
    }

    public function generateBreachReport(
        array  $breaches,
        int    $riskScore,
        string $riskLevel
    ): string {
        if (empty($this->apiKey)) {
            return $this->getFallbackReport($breaches, $riskScore, $riskLevel);
        }

        try {
            $breachList = $this->formatBreachesForPrompt($breaches);

            $prompt = "You are a cybersecurity expert. A user's email was found in the following data breaches:\n\n"
                    . $breachList . "\n\n"
                    . "Overall risk score: {$riskScore}/100 ({$riskLevel})\n\n"
                    . "Write a clear, friendly security report for this user. Include:\n"
                    . "1. A brief summary of what happened\n"
                    . "2. The most important actions they should take RIGHT NOW\n"
                    . "3. What to do long-term to stay safe\n\n"
                    . "Keep it under 250 words. Use plain English. Be direct and helpful.";

            $requestBody = json_encode([
                'model'       => $this->model,
                'messages'    => [['role' => 'user', 'content' => $prompt]],
                'max_tokens'  => 500,
                'temperature' => 0.7,
            ]);

            $ch = curl_init($this->apiUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $requestBody,
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $this->apiKey,
                ],
                CURLOPT_TIMEOUT => 30,
            ]);

            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if ($httpCode !== 200 || !$response) {
                return $this->getFallbackReport($breaches, $riskScore, $riskLevel);
            }

            $data = json_decode($response, true);

            return $data['choices'][0]['message']['content']
                ?? $this->getFallbackReport($breaches, $riskScore, $riskLevel);

        } catch (\Exception $e) {
            return $this->getFallbackReport($breaches, $riskScore, $riskLevel);
        }
    }

    private function formatBreachesForPrompt(array $breaches): string
    {
        if (empty($breaches)) {
            return '- No specific breaches found';
        }

        $lines = [];
        foreach ($breaches as $breach) {
            $name     = is_object($breach) ? $breach->breach_name : ($breach['breach_name'] ?? 'Unknown');
            $domain   = is_object($breach) ? $breach->domain      : ($breach['domain']       ?? '');
            $severity = is_object($breach) ? $breach->severity    : ($breach['severity']     ?? 1);
            $critical = is_object($breach) ? $breach->is_critical : ($breach['is_critical']  ?? false);

            $line = "- {$name}";
            if ($domain) $line .= " ({$domain})";
            $line .= " — Severity {$severity}/5";
            if ($critical) $line .= ", passwords were exposed";

            $lines[] = $line;
        }

        return implode("\n", $lines);
    }

    private function getFallbackReport(array $breaches, int $riskScore, string $riskLevel): string
    {
        $count = count($breaches);

        if ($count === 0) {
            return "No breaches found for this email. Keep using strong unique passwords and enable two-factor authentication on all important accounts.";
        }

        $report = "Your email was found in {$count} breach source(s). Risk level: {$riskLevel} ({$riskScore}/100).\n\n";
        $report .= "What you should do:\n";
        $report .= "1. Change your passwords on all affected sites immediately.\n";
        $report .= "2. Use a unique password for every website — use a password manager like Bitwarden.\n";
        $report .= "3. Enable two-factor authentication wherever possible.\n";
        $report .= "4. Watch for suspicious emails — your address is now known to attackers.\n";

        return $report;
    }
}