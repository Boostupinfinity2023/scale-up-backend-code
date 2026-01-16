<?php

namespace App\Services\JWT;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Exception;

class JwtService
{
    private $privateKey;
    private $publicKey;
    private $algo = 'RS256';

    public function __construct()
    {
        $this->privateKey = file_get_contents(storage_path('app/keys/private.pem'));
        $this->publicKey  = file_get_contents(storage_path('app/keys/public.pem'));
    }

    /**
     * Generate JWT Token
     */
    public function generateToken(array $payload, int $expireMinutes = 1440)
    {
        $payload = array_merge($payload, [
            'iss' => config('app.url'),
            'iat' => time(),
            'exp' => time() + ($expireMinutes * 60),
        ]);

        return JWT::encode($payload, $this->privateKey, $this->algo);
    }

    /**
     * Validate Token
     */
    public function validateToken(string $token)
    {
        try {
           return JWT::decode($token, new Key($this->publicKey, $this->algo));
        } catch (Exception $e) {
            throw $e;
        }
    }
}
