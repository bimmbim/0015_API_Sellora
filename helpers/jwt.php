<?php

defined('JWT_SECRET') || define('JWT_SECRET', 'ganti-secret-ini-di-server-produksi-sellora-2026');
defined('ACCESS_TOKEN_EXPIRE') || define('ACCESS_TOKEN_EXPIRE', 15 * 60);
defined('REFRESH_TOKEN_EXPIRE') || define('REFRESH_TOKEN_EXPIRE', 7 * 24 * 60 * 60);

function base64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode(string $data): string
{
    return base64_decode(strtr($data, '-_', '+/'));
}

function jwt_encode(array $payload, int $ttl): string
{
    $header = ['typ' => 'JWT', 'alg' => 'HS256'];
    $now = time();
    $payload = array_merge($payload, [
        'iat' => $now,
        'exp' => $now + $ttl,
    ]);

    $segments = [
        base64url_encode(json_encode($header)),
        base64url_encode(json_encode($payload)),
    ];
    $signature = hash_hmac('sha256', implode('.', $segments), JWT_SECRET, true);
    $segments[] = base64url_encode($signature);

    return implode('.', $segments);
}

function jwt_decode(string $token): ?array
{
    $parts = explode('.', $token);
    if (count($parts) !== 3) return null;

    [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;
    $expected = base64url_encode(hash_hmac('sha256', $encodedHeader . '.' . $encodedPayload, JWT_SECRET, true));

    if (!hash_equals($expected, $encodedSignature)) return null;

    $payload = json_decode(base64url_decode($encodedPayload), true);
    if (!is_array($payload)) return null;
    if (!isset($payload['exp']) || $payload['exp'] < time()) return null;

    return $payload;
}

function get_bearer_token(): ?string
{
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $auth = $headers['Authorization'] ?? $headers['authorization'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/Bearer\s+(.+)/i', $auth, $m)) {
        return trim($m[1]);
    }
    return null;
}