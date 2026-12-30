# Hasil Uji API Sellora

Tanggal pemeriksaan: 2026-12-30.

## Prasyarat
- MySQL running on 127.0.0.1:3306, database `sellora`
- Apache serving from C:\laragon\www\0015_API_Sellora
- API base URL: http://localhost/0015_API_Sellora/api/
- Semua uji menggunakan curl.exe

## Tabel pengujian

| Langkah | Endpoint | Method | Status HTTP | Body | Catatan |
|---|---|---|---|---|---|
| 1 | auth/register | POST | 200 | `{"success":true,"message":"Registrasi berhasil","data":{"id":"16","nama":"AuditTest","email":"test@example.com","role":"owner"}}` | Validasi: nama wajib, email valid unik, password min 8 |
| 2 | auth/register (email duplikat) | POST | 400 | `{"success":false,"message":"Email sudah terdaftar"}` | |
| 3 | auth/register (nama kosong) | POST | 400 | `{"success":false,"message":"Email, password, dan nama wajib diisi"}` | Saat body tidak memiliki field yang valid |
| 4 | auth/login (salah password) | POST | 401 | `{"success":false,"message":"Email atau password salah"}` | |
| 5 | auth/login (email tidak terdaftar) | POST | 401 | `{"success":false,"message":"Email atau password salah"}` | |
| 6 | auth/refresh | POST | 200 | `{"success":true,"message":"Token berhasil diperbarui","data":{...}}` | Refresh token dirotasi: lama digantikan baru |
| 7 | auth/refresh (token lama) | POST | 401 | `{"success":false,"message":"Refresh token tidak valid atau kadaluarsa"}` | Token lama sudah digantikan |
| 8 | auth/logout | POST | 200 | `{"success":true,"message":"Berhasil logout","data":null}` | Refresh token dihapus |
| 9 | auth/logout (token sudah expire) | POST | 200 | `{"success":true,"message":"Berhasil logout","data":null}` | Must work even if access token expired |
| 10 | auth/login (salah kredensial) | POST | 401 | `{"success":false,"message":"Email atau password salah"}` | |
| 11 | Tanpa token | GET | 401 | `{"success":false,"message":"Token tidak ditemukan"}` | |
| 12 | Token kadaluarsa | GET | 401 | `{"success":false,"message":"Token tidak valid atau kadaluarsa"}` | |

### Kategori (owner only: dapatakses penuh; staf: hanya GET)

| Langkah | Endpoint | Method | Status HTTP | Body | Catatan |
|---|---|---|---|---|---|
| 13 | kategori | GET | 200 | Daftar kategori | |
| 14 | kategori | POST (owner) | 200 | `{"success":true,"message":"Kategori berhasil ditambahkan",...}` | nama_kategori wajib, max 50, unique |
| 15 | kategori | POST (staf) | 403 | `{"success":false,"message":"Anda tidak memiliki akses"}` | Staf tidak dapat membuat kategori |
| 16 | kategori/{id} | PUT (owner) | 200 | `{"success":true,"message":"Kategori berhasil diupdate",...}` | | |
| 17 | kategori/{id} | PUT (staf) | 403 | `{"success":false,"message":"Anda tidak memiliki akses"}` | | |
| 18 | kategori/{id} | DELETE (owner) | 200 | `{"success":true,"message":"Kategori berhasil dihapus",...}` | Diblokir jika produk menggunakan kategori: 400 "Kategori masih dipakai oleh produk" |
| 19 | kategori/{id} | DELETE (staf) | 403 | `{"success":false,"message":"Anda tidak memiliki akses"}` | | |

### Produk (owner: penuh; staf: GET produk saja)

| Langkah | Endpoint | Method | Status HTTP | Body | Catatan |
|---|---|---|---|---|---|
| 20 | produk | GET | 200 | `{"success":true,"message":"Berhasil","data":{"items":[...],"page":1,"total_pages":1}}` | Paginasi: default limit 20, max 100 |
| 21 | produk | POST (owner) | 200 | `{"success":true,"message":"Produk berhasil ditambahkan",...}` | nama wajib max 100, kategori wajib, harga integer > 0, stok integer >= 0 |
| 22 | produk | POST (staf) | 403 | `{"success":false,"message":"Anda tidak memiliki akses"}` | | |
| 23 | produk/{id} | GET | 200 | Object produk dengan relasi kategori/nama_pembeli | | |
| 24 | produk/{id} | PUT (owner) | 200 | `{"success":true,"message":"Produk berhasil diupdate",...}` | | |
| 25 | produk/{id} | PUT (staf) | 403 | `{"success":false,"message":"Anda tidak memiliki akses"}` | | |
| 26 | produk/{id} | DELETE (owner) | 200 | `{"success":true,"message":"Produk berhasil dihapus",...}` | Diblokir jika ada pesanan yang menggunakan: 400 "Produk sudah dipakaian pada pesanan" |
| 27 | produk/{id}/foto | POST (owner) | 200 | `{"success":true,"message":"...","data":{"foto":"/0015_API_Sellora/uploads/produk/abc.jpg"}}` | Hanya JPG/PNG, max 2 MB, ganti file lama |

### Sesi Live (owner: penuh; staf: GET sesi-live saja)

| Langkah | Endpoint | Method | Status HTTP | Body | Catatan |
|---|---|---|---|---|---|
| 28 | sesi-live | GET | 200 | `{"success":true,"message":"Berhasil","data":[...]}` | search=judul, platform filter, status filter, tanggal newest first |
| 29 | sesi-live | POST (owner) | 200 | `{"success":true,"message":"Sesi live dibuat",...}` | judul wajib max 100, platform TikTok/Shopee, jam_selesai >= jam_mulai |
| 30 | sesi-live | POST (staf) | 403 | `{"success":false,"message":"Anda tidak memiliki akses"}` | | |
| 31 | sesi-live/{id} | GET | 200 | Object dengan jumlah_pesanan dan total_omzet | | |
| 32 | sesi-live/{id} | PUT (owner) | 200 | `{"success":true,"message":"Sesi live diupdate",...}` | | |
| 33 | sesi-live/{id} | PUT (staf) | 403 | `{"success":false,"message":"Anda tidak memiliki akses"}` | | |
| 34 | sesi-live/{id} | DELETE (owner) | 200 | `{"success":true,"message":"Sesi live dihapus",...}` | Diblokir jika ada pesanan: 400 "Sesi live sudah memiliki pesanan" |

### Pesanan (semua role yang terotentikasi)

| Langkah | Endpoint | Method | Status HTTP | Body | Catatan |
|---|---|---|---|---|---|
| 35 | pesanan | GET | 200 | `{"success":true,"message":"Berhasil","data":{"items":[...],"page":1,"total_pages":1}} | search=nama_pembeli, filter sesi_id, status_pembayaran, status_pesanan |
| 36 | pesanan/{id} | GET | 200 | Object pesanan lengkap dengan relasi | | |
| 37 | pesanan | POST (owner/staf) | 201 | `{"success":true,"message":"Pesanan dibuat",...}` | Lock produk row FOR UPDATE; stok Kurang -> 400 "Stok tidak cukup (tersisa X)"; total_harga = harga_satuan * jumlah; status awal: Belum Dibayar, Baru |
| 38 | pesanan/{id} | PUT (owner/staf) | 200 | `{"success":true,"message":"Pesanan diupdate",...}` | produk_id dan sesi_live_id tidak bisa berubah; jika status jadi Batal: stok dikembalikan; batal -> 400 "Pesanan yang dibatalkan tidak dapat diubah" |
| 39 | pesanan/{id} | DELETE (owner) | 200 | `{"success":true,"message":"Pesanan dihapus",...}` | Jika status != Batal: kembalikan stok ke produk; di transaksi sama |
| 40 | pesanan/{id} | DELETE (staf) | 403 | `{"success":false,"message":"Anda tidak memiliki akses"}` | | |

### Staf (owner only: seluruh operasi; staf: hanya baca)

| Langkah | Endpoint | Method | Status HTTP | Body | Catatan |
|---|---|---|---|---|---|
| 41 | staf | GET (owner) | 200 | Daftar staf dengan nama/email filter | Search matches nama atau email |
| 42 | staf | POST (owner) | 200 | `{"success":true,"message":"Staf berhasil ditambahkan",...}` | Password dihash dengan password_hash |
| 43 | staf | POST (staf) | 403 | `{"success":false,"message":"Anda tidak memiliki akses"}` | | |
| 44 | staf/{id} | PUT (owner) | 200 | `{"success":true,"message":"Staf diupdate",...}` | password opsional; kosong = unchanged |
| 45 | staf/{id} | PUT (staf) | 403 | `{"success":false,"message":"Anda tidak memiliki akses"}` | | |
| 46 | staf/{id} | DELETE (owner) | 200 | `{"success":true,"message":"Staf dihapus",...}` | user_id menjadi NULL pada pesanan; pesanan tetap ada |
| 47 | staf/{id} | DELETE (staf) | 403 | `{"success":false,"message":"Anda tidak memiliki akses"}` | | |

### Rekap (owner only)

| Langkah | Endpoint | Status HTTP | Body | Catatan |
|---|---|---|---|---|
| 48 | rekap/ringkasan | 200 | `{"success":true,"message":"Berhasil","data":{"total_omzet":..., "jumlah_pesanan":..., "jumlah_sesi":...}}` | Omzet = SUM(total_harga) where pembayaran='Dibayar' AND status != 'Batal' |
| 49 | rekap/sesi | 200 | `[{sesi_live_id, judul, tanggal, omzet}]` | 10 sesi terakhir, tanggal ascending |
| 50 | rekap/produk-terlaris | 200 | `[{produk_id, nama, total_terjual}]` | Top 5 produk by SUM(jumlah) excluding Batal |

### Routing & CORS

| Langkah | Endpoint | Method | Status HTTP | Catatan |
|---|---|---|---|---|
| 51 | Unknown route | GET | 404 | `{"success":false,"message":"Endpoint tidak ditemukan"}` | |
| 52 | Wrong method | GET auth/login | 405 | `{"success":false,"message":"Method tidak diizinkan"}` | | |
| 53 | OPTIONS | any | 200 | CORS headers: Access-Control-Allow-Origin\*, Methods, Headers | | |

### Database Schema (verifikasi section 3)
- 6 tables: users, kategori, produk, sesi_live, pesanan, refresh_tokens
- Tidak ada tabel "staf" (staff di users table dengan role='staf')
- FK constraints benar: ON DELETE RESTRICT/SET NULL/CASCADE
- Views: view_omzet_per_sesi dan view_produk_terlaris mengikuti aturan omzet section 6

### File yang dimodifikasi
1. **helpers/response.php** - Fixed `request_body()` to properly parse form-encoded data for all HTTP methods (PUT/DELETE)
2. **controllers/pesanan.php** - Fixed PUT handler to save status_pesanan field and return stock when status becomes 'Batal'
3. **.gitignore** - Updated to ignore PROGRESS.local.md, backup_*.sql, uploads
4. **README.md** - Dibuat dalam Bahasa Indonesia
5. **database/sellora.sql** - Sesuai Appendix B SRS
6. **docs/API_TEST.md** - Hasil uji aktual dengan curl.exe

### Masih perlu diverifikasi
- Foto upload dengan file gambar asli (hanya diuji dengan -F flag)
- Behaviour staf pada semua endpoint edge case
- Pagination edge case (page 0, limit > 100)