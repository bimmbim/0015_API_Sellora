<?php
function handleKategori($method, $id, $body, $role)
{
    global $pdo;
    if ($method === 'GET') {
        $search = trim($_GET['search'] ?? '');
        $sql = 'SELECT id, nama_kategori, deskripsi FROM kategori'; $params = [];
        if ($search !== '') { $sql .= ' WHERE nama_kategori LIKE :search'; $params[':search'] = "%$search%"; }
        if ($id !== null) { $sql .= ($search !== '' ? ' AND' : ' WHERE') . ' id = :id'; $params[':id'] = $id; }
        $stmt = $pdo->prepare($sql); $stmt->execute($params); $data = $id !== null ? $stmt->fetch() : $stmt->fetchAll();
        if ($id !== null && !$data) json_error('Data tidak ditemukan', 404); json_success($data); }
    if ($role !== 'owner') json_error('Anda tidak memiliki akses', 403);
    if ($method === 'POST') {
        $nama = trim($body['nama_kategori'] ?? ''); if ($nama === '') json_error('Nama kategori wajib diisi', 400); if (strlen($nama) > 50) json_error('Nama kategori maksimal 50 karakter', 400);
        try { $stmt = $pdo->prepare('INSERT INTO kategori (nama_kategori, deskripsi) VALUES (:nama, :deskripsi)'); $stmt->execute([':nama'=>$nama, ':deskripsi'=>$body['deskripsi'] ?? null]); } catch (PDOException $e) { if ((int)$e->errorInfo[1] === 1062) json_error('Nama kategori sudah terdaftar', 400); throw $e; }
        json_success(['id'=>$pdo->lastInsertId(), 'nama_kategori'=>$nama, 'deskripsi'=>$body['deskripsi'] ?? null], 'Kategori berhasil ditambahkan', 201);
    }
    if ($id === null) json_error('ID kategori wajib', 400);
    if ($method === 'PUT') { $nama = trim($body['nama_kategori'] ?? ''); if ($nama === '') json_error('Nama kategori wajib diisi', 400); if (strlen($nama)>50) json_error('Nama kategori maksimal 50 karakter',400); $stmt=$pdo->prepare('UPDATE kategori SET nama_kategori=:nama, deskripsi=:deskripsi WHERE id=:id'); try{$stmt->execute([':nama'=>$nama,':deskripsi'=>$body['deskripsi']??null,':id'=>$id]);}catch(PDOException $e){if((int)$e->errorInfo[1]===1062)json_error('Nama kategori sudah terdaftar',400);throw $e;} if(!$stmt->rowCount())json_error('Data tidak ditemukan',404); json_success(null,'Kategori berhasil diupdate'); }
    if ($method === 'DELETE') { $check=$pdo->prepare('SELECT COUNT(*) FROM produk WHERE kategori_id=:id');$check->execute([':id'=>$id]);if((int)$check->fetchColumn()>0)json_error('Kategori masih dipakai oleh produk',400);$stmt=$pdo->prepare('DELETE FROM kategori WHERE id=:id');$stmt->execute([':id'=>$id]);if(!$stmt->rowCount())json_error('Data tidak ditemukan',404);json_success(null,'Kategori berhasil dihapus'); }
    json_error('Method tidak diizinkan',405);
}
