<?php

namespace App\Middleware;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JwtMiddleware
{
    private static string $secret = 'thisismylongsecretkeythatisatleast32characterslong';

    public static function verify(): object
    {
        try {
            // Get Authorization header
            $headers = getallheaders();
            $authHeader = $headers['Authorization'] ?? '';

            if (empty($authHeader)) {
                self::unauthorized('No token provided');
            }

            // Check Bearer format
            if (!preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
                self::unauthorized('Invalid token format');
            }

            $token = $matches[1];

            // Decode and verify token
            $decoded = JWT::decode($token, new Key(self::$secret, 'HS256'));

            return $decoded;

        } catch (\Firebase\JWT\ExpiredException $e) {
            self::unauthorized('Token has expired');
        } catch (\Firebase\JWT\SignatureInvalidException $e) {
            self::unauthorized('Invalid token signature');
        } catch (\Exception $e) {
            self::unauthorized('Invalid token');
        }
    }

    public static function verifyAdmin(): object
    {
        $decoded = self::verify();

        if ($decoded->role !== 'admin') {
            http_response_code(403);
            echo json_encode(['error' => 'Admin access required']);
            exit;
        }

        return $decoded;
    }

    private static function unauthorized(string $message): void
    {
        http_response_code(401);
        echo json_encode(['error' => $message]);
        exit;
    }
}