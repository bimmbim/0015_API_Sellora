<?php

function handleAuth($method, $action, $body, $role, $userId)
{
    switch ($action) {
        case 'register': handleRegister($method, $body); break;
        case 'login': handleLogin($method, $body); break;
        case 'refresh': handleRefresh($method, $body); break;
        case 'logout': handleLogout($method, $body); break;
        default: json_error('Aksi auth tidak ditemukan', 404);
    }
}

function handleRegister($method, $body)
{
    global $pdo;
    if ($method !== 'POST') json_error('Method tidak diizinkan', 405);
    $email = $body['email'] ?? null;
    $password = $body['password'] ?? null;
    $nama = $body['nama'] ?? null;
    if (!$email || !$password || !$nama) json_error('Email, password, dan nama wajib diisi', 400);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_error('Email tidak valid', 400);
    if (strlen($password) < 8) json_error('Password minimal 8 karakter', 400);
    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch()) json_error('Email sudah terdaftar', 400);
    $stmt = $pdo->prepare('INSERT INTO users (nama, email, password, role) VALUES (:nama, :email, :password, :role)');
    $stmt->execute([':nama' => $nama, ':email' => $email, ':password' => password_hash($password, PASSWORD_DEFAULT), ':role' => 'owner']);
    json_success(['id' => $pdo->lastInsertId(), 'nama' => $nama, 'email' => $email, 'role' => 'owner'], 'Registrasi berhasil', 201);
}

function createRefreshToken(int $userId): string
{
    global $pdo;
    $token = bin2hex(random_bytes(32));
    $stmt = $pdo->prepare('INSERT INTO refresh_tokens (user_id, token_hash, expires_at) VALUES (:user_id, :token_hash, :expires_at)');
    $stmt->execute([':user_id' => $userId, ':token_hash' => hash('sha256', $token), ':expires_at' => date('Y-m-d H:i:s', time() + REFRESH_TOKEN_EXPIRE)]);
    return $token;
}

function handleLogin($method, $body)
{
    global $pdo;
    if ($method !== 'POST') json_error('Method tidak diizinkan', 405);
    $email = $body['email'] ?? null;
    $password = $body['password'] ?? null;
    if (!$email || !$password) json_error('Email dan password wajib diisi', 400);
    $stmt = $pdo->prepare('SELECT id, nama, email, password, role FROM users WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password'])) json_error('Email atau password salah', 401);
    json_success([
        'access_token' => jwt_encode(['user_id' => $user['id'], 'role' => $user['role']], ACCESS_TOKEN_EXPIRE),
        'refresh_token' => createRefreshToken((int)$user['id']),
        'user' => ['id' => $user['id'], 'nama' => $user['nama'], 'email' => $user['email'], 'role' => $user['role']],
    ], 'Login berhasil');
}

function handleRefresh($method, $body)
{
    global $pdo;
    if ($method !== 'POST') json_error('Method tidak diizinkan', 405);
    $refreshToken = $body['refresh_token'] ?? null;
    if (!$refreshToken) json_error('Refresh token wajib diisi', 401);
    $stmt = $pdo->prepare('SELECT id, user_id, token_hash, expires_at FROM refresh_tokens WHERE token_hash = :token_hash AND expires_at > NOW() LIMIT 1');
    $stmt->execute([':token_hash' => hash('sha256', $refreshToken)]);
    $stored = $stmt->fetch();
    if (!$stored || !hash_equals($stored['token_hash'], hash('sha256', $refreshToken))) json_error('Refresh token tidak valid atau kadaluarsa', 401);
    $stmt = $pdo->prepare('SELECT id, nama, email, role FROM users WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $stored['user_id']]);
    $user = $stmt->fetch();
    if (!$user) json_error('Data tidak ditemukan', 404);
    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM refresh_tokens WHERE id = :id')->execute([':id' => $stored['id']]);
        $newRefreshToken = createRefreshToken((int)$user['id']);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    json_success([
        'access_token' => jwt_encode(['user_id' => $user['id'], 'role' => $user['role']], ACCESS_TOKEN_EXPIRE),
        'refresh_token' => $newRefreshToken,
    ], 'Token berhasil diperbarui');
}

function handleLogout($method, $body)
{
    global $pdo;
    if ($method !== 'POST') json_error('Method tidak diizinkan', 405);
    $refreshToken = $body['refresh_token'] ?? null;
    if (!$refreshToken) json_error('Refresh token wajib diisi', 401);
    $pdo->prepare('DELETE FROM refresh_tokens WHERE token_hash = :token_hash')->execute([':token_hash' => hash('sha256', $refreshToken)]);
    json_success(null, 'Berhasil logout');
}
