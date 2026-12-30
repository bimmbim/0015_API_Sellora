<?php
function handleRekap($method, $path)
{
    global $pdo;
    if ($method !== 'GET') json_error('Method tidak diizinkan', 405);
    if ($path === 'rekap/ringkasan') {
        $s=$pdo->query("SELECT COALESCE((SELECT SUM(total_harga) FROM pesanan WHERE status_pembayaran='Dibayar' AND status_pesanan <> 'Batal'),0) total_omzet, COALESCE((SELECT COUNT(*) FROM pesanan WHERE status_pesanan <> 'Batal'),0) jumlah_pesanan, (SELECT COUNT(*) FROM sesi_live) jumlah_sesi");
        json_success($s->fetch());
    }
    if ($path === 'rekap/sesi') {
        $s=$pdo->query("SELECT s.id sesi_live_id,s.judul,s.tanggal,COALESCE(SUM(CASE WHEN p.status_pembayaran='Dibayar' AND p.status_pesanan <> 'Batal' THEN p.total_harga ELSE 0 END),0) omzet FROM sesi_live s LEFT JOIN pesanan p ON p.sesi_live_id=s.id GROUP BY s.id,s.judul,s.tanggal ORDER BY s.tanggal DESC,s.id DESC LIMIT 10");
        $data=array_reverse($s->fetchAll()); json_success($data);
    }
    if ($path === 'rekap/produk-terlaris') {
        $s=$pdo->query("SELECT p.id produk_id,p.nama,COALESCE(SUM(CASE WHEN o.status_pesanan <> 'Batal' THEN o.jumlah ELSE 0 END),0) total_terjual FROM produk p LEFT JOIN pesanan o ON o.produk_id=p.id GROUP BY p.id,p.nama ORDER BY total_terjual DESC LIMIT 5");
        json_success($s->fetchAll());
    }
    json_error('Endpoint tidak ditemukan',404);
}
