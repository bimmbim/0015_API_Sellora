<?php

require_once __DIR__ . '/../helpers/jwt.php';

function require_auth(): array
{
    $token = get_bearer_token();
    if (!$token) {
        json_error('Token tidak ditemukan', 401);
    }
    $payload = jwt_decode($token);
    if (!$payload) {
        json_error('Token tidak valid atau kadaluarsa', 401);
    }
    return $payload;
}

function require_owner(): array
{
    $payload = require_auth();
    $userId = (int)($payload['user_id'] ?? 0);
    if ($userId <= 0) {
        json_error('Token tidak valid', 401);
    }
    global $pdo;
    $stmt = $pdo->prepare('SELECT id, nama, email, role FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch();
    if (!$user) {
        json_error('User tidak ditemukan', 404);
    }
    if ($user['role'] !== 'owner') {
        json_error('Anda tidak memiliki akses', 403);
    }
    return $user;
}