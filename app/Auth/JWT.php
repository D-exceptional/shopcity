<?php

declare(strict_types=1);

namespace App\Auth;

use Exception;

class Jwt
{
    protected string $hashAlgo = 'sha256';
    protected string $expectedAlg = 'HS256';

    public function __construct(
        protected string $secret,
        protected int $defaultTtl = 7200, 
    ) {
        if ($this->secret === '') {
            throw new Exception('JWT secret is empty. Set jwt.secret in config.');
        }
    }

    /**
     * Generate JWT
     */
    public function generate(
        array $payload, 
        ?int $ttl = null
    ): string {
        
        $now = time();

        $payload = array_merge([
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + ($ttl ?? $this->defaultTtl),
        ], $payload);

        $header = [
            'typ' => 'JWT',
            'alg' => $this->expectedAlg,
        ];

        $headerEncoded = $this->base64UrlEncode(
            json_encode($header)
        );

        $payloadEncoded = $this->base64UrlEncode(
            json_encode($payload)
        );

        $signature = hash_hmac(
            $this->hashAlgo,
            "$headerEncoded.$payloadEncoded",
            $this->secret,
            true
        );

        $signatureEncoded = $this->base64UrlEncode($signature);

        return implode('.', [
            $headerEncoded,
            $payloadEncoded,
            $signatureEncoded,
        ]);
    }

    /**
     * Decode & verify JWT
     */
    public function verify(
        string $token
    ): array {

        $parts = explode('.', $token);

        if (count($parts) !== 3) {
            throw new Exception('Invalid token format');
        }

        [$headerEncoded, $payloadEncoded, $signatureEncoded] = $parts;

        // 1. Check header alg - prevents alg:none attack
        $headerData = json_decode(
            $this->base64UrlDecode($headerEncoded),
            true
        );

        if (!is_array($headerData) || ($headerData['alg'] ?? null) !== $this->expectedAlg) {
            throw new Exception('Invalid algorithm');
        }

        // 2. Check signature with constant-time compare
        $validSignature = $this->base64UrlEncode(
            hash_hmac(
                $this->hashAlgo,
                "$headerEncoded.$payloadEncoded",
                $this->secret,
                true
            )
        );

        if (!hash_equals($validSignature, $signatureEncoded)) {
            throw new Exception('Invalid signature');
        }

        // 3. Decode payload
        $payloadData = json_decode(
            $this->base64UrlDecode($payloadEncoded),
            true
        );

        if (!is_array($payloadData)) {
            throw new Exception('Invalid payload');
        }

        // 4. Check nbf - not before
        if (isset($payloadData['nbf']) && time() < $payloadData['nbf']) {
            throw new Exception('Token not yet valid');
        }

        // 5. Check exp - expired
        if (isset($payloadData['exp']) && time() >= $payloadData['exp']) {
            throw new Exception('Token expired');
        }

        return $payloadData;
    }

    /**
     * Helpers for encoding and decoding data
     */
    protected function base64UrlEncode(
        string $data
    ): string {

        return rtrim(
            strtr(base64_encode($data), '+/', '-_'),
            '='
        );
    }

    protected function base64UrlDecode(
        string $data
    ): string {

        // Add back padding that was removed in encode
        $remainder = strlen($data) % 4;

        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(
            strtr($data, '-_', '+/'),
            true
        );

        if ($decoded === false) {
            throw new Exception('Invalid base64 in token');
        }

        return $decoded;
    }
}