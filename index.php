<?php
require_once __DIR__.'/config/database.php';
require_once __DIR__.'/helpers/response.php';
require_once __DIR__.'/helpers/jwt.php';
require_once __DIR__.'/middleware/auth.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

// Helper functions - pastikan sudah tersedia dari file require di atas
// getBearerToken(), json_success(), json_error(), request_body(), to_int_or_null() didefinisikan di helpers/response.php dan helpers/jwt.php

// Parsing URL: /api/kategori, /api/auth/login, /api/rekap/ringkasan, dst
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$uri = strtok($uri, '?');

// Mapping endpoint kontrak ApiService ke resource PHP
// Format: 'path-after-api' => 'resource-name'
$endpointMap = [
    // Auth
    'auth/register'   => 'auth',
    'auth/login'      => 'auth',
    'auth/refresh'    => 'auth',
    'auth/logout'     => 'auth',
    // Kategori
    'kategori'        => 'kategori',
    'kategori/{id}'   => 'kategori',
    // Produk
    'produk'          => 'produk',
    'produk/{id}'     => 'produk',
    'produk/{id}/foto'=> 'produk',
    // Sesi Live
    'sesi-live'       => 'sesi_live',
    'sesi-live/{id}'  => 'sesi_live',
    // Pesanan
    'pesanan'         => 'pesanan',
    'pesanan/{id}'    => 'pesanan',
    // Staf
    'staf'            => 'staf',
    'staf/{id}'       => 'staf',
    // Rekap
    'rekap/ringkasan'    => 'rekap',
    'rekap/sesi'         => 'rekap',
    'rekap/produk-terlaris' => 'rekap',
    // File
    'file/rekap'      => 'file',
];

$segments = array_values(array_filter(explode('/', trim($uri, '/'))));

// Pastikan awalnya 'api'
if (empty($segments) || $segments[0] !== 'api') json_error('Endpoint tidak ditemukan', 404);

// Ambil path setelah /api, misal 'auth/login' atau 'kategori' atau 'sesi-live/5'
$pathAfterApi = $segments[1] ?? '';

// Cari resource dari mapping dengan parsing manual (tanpa regex rumit)
$resource = null;
$id = null;
$action = null;

// Logika parsing sederhana: cek apakah pathAfterApi cocok dengan salah satu pattern
foreach ($endpointMap as $endpointPattern => $res) {
    // Konversi pattern jadi pencarian manual
    // Hapus {id} sementara untuk matching, lalu ambil id jika ada
    $patternForMatch = str_replace(['{id}', '/'], ['', '/'], $endpointPattern);
    
    // Cek jika pathAfterApi dimulai dengan pattern (atau persis sama untuk tanpa id)
    if ($pathAfterApi === $endpointPattern || 
        ($patternForMatch !== '' && str_starts_with($pathAfterApi, $patternForMatch . '/'))) {
        $resource = $res;
        
        // Ambil ID jika pattern berisi {id}
        if (str_contains($endpointPattern, '{id}')) {
            // Ambil bagian setelah pattern
            $remaining = substr($pathAfterApi, strlen($patternForMatch));
            $id = $remaining !== '' && $remaining !== '/' ? ltrim($remaining, '/') : null;
        }
        
        // Ambil action untuk auth (login/refresh/logout)
        if ($resource === 'auth') {
            $authParts = explode('/', $pathAfterApi);
            $action = $authParts[1] ?? null;
        }
        break;
    }
}

if ($resource === null) json_error('Endpoint tidak ditemukan', 404);

// Ambil method HTTP
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$body = request_body();

// Validasi token
$token = get_bearer_token();
$public = ['auth'];

if ($resource !== 'auth' && !$token) json_error('Token tidak ditemukan', 401);
if ($resource !== 'auth' && $token && jwt_decode($token) === null) json_error('Token tidak valid atau kadaluarsa', 401);

$payload = null;
if ($token) {
    $decoded = jwt_decode($token);
    $userId = (int)($decoded['user_id'] ?? 0);
    $role = $decoded['role'] ?? '';
}

// Panggil handler sesuai resource
switch ($resource) {
    case 'auth':
        handleAuth($method, $action, $body, $role, $userId);
        break;
    case 'kategori':
        handleKategori($method, $id, $body, $role);
        break;
    case 'produk':
        handleProduk($method, $id, $body, $role, $userId);
        break;
    case 'sesi_live':
        handleSesiLive($method, $id, $body, $role, $userId);
        break;
    case 'pesanan':
        handlePesanan($method, $id, $action, $body, $role, $userId);
        break;
    case 'rekap':
        handleRekap($method, $id);
        break;
    case 'staf':
        handleStaf($method, $id, $body, $role, $userId);
        break;
    case 'file':
        json_error('Endpoint belum diimplementasi', 501);
        break;
    default:
        json_error('Endpoint tidak ditemukan', 404);
}