<?php

function handleStaf($method, $id, $body, $role, $userId)
{
    global $pdo;
    if ($role !== 'owner') json_error('Anda tidak memiliki akses', 403);
    switch ($method) {
        case 'GET':
            $sql = 'SELECT id, nama, email, role FROM users WHERE role = \'staf\'';
            $params = [];
            if (($search = trim($_GET['search'] ?? '')) !== '') {
                $sql .= ' AND (nama LIKE :search OR email LIKE :search)';
                $params[':search'] = "%$search%";
            }
            if ($id !== null) { $sql .= ' AND id = :id'; $params[':id'] = $id; }
            $stmt = $pdo->prepare($sql . ' ORDER BY id DESC');
            $stmt->execute($params);
            $data = $id !== null ? $stmt->fetch() : $stmt->fetchAll();
            if ($id !== null && !$data) json_error('Data tidak ditemukan', 404);
            json_success($data);
            break;
        case 'POST':
            $nama = $body['nama'] ?? null; $email = $body['email'] ?? null; $password = $body['password'] ?? null;
            if (!$nama || !$email || !$password) json_error('Nama, email, dan password wajib diisi', 400);
            $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $stmt->execute([':email' => $email]);
            if ($stmt->fetch()) json_error('Email sudah terdaftar', 400);
            $stmt = $pdo->prepare('INSERT INTO users (nama, email, password, role) VALUES (:nama, :email, :password, \'staf\')');
            $stmt->execute([':nama' => $nama, ':email' => $email, ':password' => password_hash($password, PASSWORD_DEFAULT)]);
            json_success(['id' => $pdo->lastInsertId(), 'nama' => $nama, 'email' => $email, 'role' => 'staf'], 'Staf berhasil ditambahkan', 201);
            break;
        case 'PUT':
            if ($id === null) json_error('ID staf wajib', 400);
            $stmt = $pdo->prepare('SELECT id FROM users WHERE id = :id AND role = \'staf\' LIMIT 1');
            $stmt->execute([':id' => $id]);
            if (!$stmt->fetch()) json_error('Data tidak ditemukan', 404);
            $set = []; $params = [':id' => $id];
            if (array_key_exists('nama', $body)) { $set[] = 'nama = :nama'; $params[':nama'] = $body['nama']; }
            if (array_key_exists('email', $body)) { $set[] = 'email = :email'; $params[':email'] = $body['email']; }
            if (!empty($body['password'])) { $set[] = 'password = :password'; $params[':password'] = password_hash($body['password'], PASSWORD_DEFAULT); }
            if (!$set) json_error('Data staf wajib diisi', 400);
            $stmt = $pdo->prepare('UPDATE users SET ' . implode(', ', $set) . ' WHERE id = :id AND role = \'staf\'');
            $stmt->execute($params);
            json_success(null, 'Staf berhasil diupdate');
            break;
        case 'DELETE':
            if ($id === null) json_error('ID staf wajib', 400);
            if ((int)$id === (int)$userId) json_error('Owner tidak dapat menghapus akun sendiri', 400);
            $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id AND role = \'staf\'');
            $stmt->execute([':id' => $id]);
            if ($stmt->rowCount() === 0) json_error('Data tidak ditemukan', 404);
            json_success(null, 'Staf berhasil dihapus');
            break;
        default: json_error('Method tidak diizinkan', 405);
    }
}
