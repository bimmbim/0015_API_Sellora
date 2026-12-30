<?php

function json_success($data = null, string $message = 'Berhasil', int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => true,
        'message' => $message,
        'data'    => $data,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_error(string $message, int $code = 400): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => false,
        'message' => $message,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function request_body(): array
{
    // Try to parse raw body from php://input (works for all request methods)
    $raw = @file_get_contents('php://input');
    
    // If raw body is not empty, try to parse it
    if (!empty($raw)) {
        // Try JSON first
        $data = json_decode($raw, true);
        if (is_array($data)) return $data;
        
        // Try form-encoded (application/x-www-form-urlencoded)
        $result = [];
        parse_str($raw, $result);
        if (!empty($result)) return $result;
    }
    
    // Fallback: try $_POST (some clients send data this way)
    if (!empty($_POST)) return $_POST;
    
    // Last resort: empty array
    return [];
}

function input(array $body, string $key, $default = null)
{
    return array_key_exists($key, $body) ? $body[$key] : $default;
}

function to_int_or_null($value): ?int
{
    if ($value === null || $value === '') return null;
    return (int) $value;
}