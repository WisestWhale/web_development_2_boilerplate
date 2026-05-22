<?php

namespace App\Services;

use App\Models\Breach;
use App\Repositories\BreachRepository;
use App\Repositories\Interfaces\IBreachRepository;
use App\Services\GroqService;
use App\Services\Interfaces\IBreachService;
use App\Services\Interfaces\IGroqService;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;

class BreachService implements IBreachService
{
    private IBreachRepository $repository;
    private IGroqService      $groqService;
    private Client            $httpClient;
    private string            $apiKey;
    private string            $apiBase = 'https://breachdirectory.p.rapidapi.com/';

    public function __construct()
    {
        $this->apiKey      = $_ENV['RAPIDAPI_KEY'] ?? '';
        $this->repository  = new BreachRepository();
        $this->groqService = new GroqService();

        $this->httpClient = new Client([
            'timeout' => 10,
            'headers' => [
                'x-rapidapi-host' => 'breachdirectory.p.rapidapi.com',
                'x-rapidapi-key'  => $this->apiKey,
            ]
        ]);
    }

    public function checkEmail(string $email, int $userId): array
    {
        try {
            $response = $this->httpClient->get($this->apiBase, [
                'query' => ['func' => 'auto', 'term' => $email]
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if (!$data['success'] || empty($data['result'])) {
                $this->repository->saveRiskScore($userId, 0, 'LOW');
                return [
                    'breaches'    => [],
                    'risk_score'  => 0,
                    'risk_level'  => 'LOW',
                    'total_found' => 0,
                    'message'     => 'No breaches found for this email'
                ];
            }

            $sourceMap = [];
            foreach ($data['result'] as $record) {
                $source = $record['sources'] ?? 'Unknown';
                if (!isset($sourceMap[$source])) {
                    $sourceMap[$source] = 0;
                }
                $sourceMap[$source]++;
            }

            $savedBreaches = [];

            foreach ($sourceMap as $source => $count) {
                $breach = new Breach([
                    'breach_name'  => $source,
                    'domain'       => $this->extractDomain($source),
                    'breach_date'  => date('Y-m-d'),
                    'pwn_count'    => $count,
                    'severity'     => $this->calculateSeverity($count),
                    'data_classes' => json_encode(['Email', 'Passwords']),
                    'is_verified'  => true,
                    'is_critical'  => true
                ]);

                $existing = $this->repository->findByName($source);
                $breach   = $existing ?? $this->repository->create($breach);

                $this->repository->saveUserBreach($userId, $email, $breach->id);
                $savedBreaches[] = $breach;
            }

            $score     = $this->calculateRiskScore($savedBreaches);
            $riskLevel = $this->getRiskLevel($score);
            $this->repository->saveRiskScore($userId, $score, $riskLevel);

            return [
                'breaches'    => $savedBreaches,
                'risk_score'  => $score,
                'risk_level'  => $riskLevel,
                'total_found' => $data['found'] ?? count($savedBreaches),
                'message'     => count($savedBreaches) . ' source(s) breached'
            ];

        } catch (ClientException $e) {
            if ($e->getResponse()->getStatusCode() === 404) {
                $this->repository->saveRiskScore($userId, 0, 'LOW');
                return [
                    'breaches'    => [],
                    'risk_score'  => 0,
                    'risk_level'  => 'LOW',
                    'total_found' => 0,
                    'message'     => 'No breaches found for this email'
                ];
            }
            throw new \RuntimeException('API error: ' . $e->getMessage());
        } catch (\Exception $e) {
            throw new \RuntimeException('Breach check failed: ' . $e->getMessage());
        }
    }

    public function getUserBreaches(int $userId): array
    {
        return $this->repository->findByUserId($userId);
    }

    public function getUserRiskScore(int $userId): array
    {
        $score = $this->repository->getRiskScore($userId);

        if (!$score) {
            return [
                'score'      => 0,
                'risk_level' => 'LOW',
                'message'    => 'No breach check performed yet'
            ];
        }

        return $score;
    }

    public function getAllBreaches(): array
    {
        return $this->repository->getAll();
    }

    public function getAiReport(int $userId): array
    {
        $breaches  = $this->repository->findByUserId($userId);
        $scoreData = $this->repository->getRiskScore($userId);

        $score     = $scoreData['score']      ?? 0;
        $riskLevel = $scoreData['risk_level'] ?? 'LOW';

        $reportText = $this->groqService->generateBreachReport(
            $breaches,
            $score,
            $riskLevel
        );

        return [
            'report'     => $reportText,
            'risk_score' => $score,
            'risk_level' => $riskLevel,
            'generated'  => date('Y-m-d H:i:s'),
        ];
    }

    private function extractDomain(string $source): string
    {
        $source = strtolower($source);
        return str_contains($source, '.') ? $source : $source . '.com';
    }

    private function calculateSeverity(int $count): int
    {
        if ($count >= 50) return 5;
        if ($count >= 20) return 4;
        if ($count >= 10) return 3;
        if ($count >= 5)  return 2;
        return 1;
    }

    private function calculateRiskScore(array $breaches): int
    {
        $score = 0;
        foreach ($breaches as $breach) {
            $score += $breach->severity * 10;
            if ($breach->is_critical) $score += 20;
        }
        return min($score, 100);
    }

    private function getRiskLevel(int $score): string
    {
        if ($score >= 70) return 'HIGH';
        if ($score >= 40) return 'MEDIUM';
        return 'LOW';
    }
    public function getUserBreachesPaginated(int $userId, int $page, int $limit): array
    {
        $limit  = min($limit, 50); // max 50 per page
        $offset = ($page - 1) * $limit;

        $breaches = $this->repository->findByUserIdPaginated($userId, $limit, $offset);
        $total    = $this->repository->countByUserId($userId);

        return [
        'breaches'     => $breaches,
        'total'        => $total,
        'page'         => $page,
        'limit'        => $limit,
        'total_pages'  => (int) ceil($total / $limit),
        ];
    }

    public function getById(int $id): ?\App\Models\Breach
    {
        return $this->repository->findById($id);
    }

}