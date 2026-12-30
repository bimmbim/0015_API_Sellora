# Sellora API

REST API PHP tanpa framework untuk aplikasi Sellora. Database yang digunakan adalah MySQL 8 dengan nama `sellora`.

## Setup Laragon
1. Letakkan folder ini di `C:\laragon\www\0015_API_Sellora`.
2. Nyalakan Apache dan MySQL Laragon.
3. Salin `config/local.example.php` menjadi `config/local.php`, lalu isi kredensial database dan secret JWT.
4. Import `database/sellora.sql` ke database `sellora`.
5. Base URL Android: `http://10.0.2.2/0015_API_Sellora/api/`.

## Endpoint
Auth: POST `auth/register`, `auth/login`, `auth/refresh`, `auth/logout`.
Kategori: GET/POST/PUT/DELETE `kategori`.
Produk: GET/POST/PUT/DELETE `produk`, POST `produk/{id}/foto`.
Sesi live: GET/POST/PUT/DELETE `sesi-live`.
Pesanan: GET/POST/PUT/DELETE `pesanan`.
Staf: GET/POST/PUT/DELETE `staf` (owner).
Rekap: GET `rekap/ringkasan`, `rekap/sesi`, `rekap/produk-terlaris` (owner).

## Status endpoint
Belum dapat diverifikasi melalui HTTP karena Apache tidak menerima koneksi pada pemeriksaan ini. Syntax PHP seluruh file yang diperiksa: PASS.

## Progress mingguan
- Audit dan perbaikan SRS: berlangsung.
- Pengujian integrasi: tertunda layanan Apache/MySQL lokal.

## Repository Terkait
`0015_Sellora` (Android) - lokasi eksternal, tidak diubah dalam pekerjaan ini.
