<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/logs/api_error.log');
header('Content-Type: application/json; charset=utf-8');
set_exception_handler(function (Throwable $e): void {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Terjadi kesalahan pada server'], JSON_UNESCAPED_UNICODE);
    exit;
});
require_once __DIR__.'/config/database.php';
require_once __DIR__.'/helpers/response.php';
require_once __DIR__.'/helpers/jwt.php';
require_once __DIR__.'/middleware/auth.php';

// Controllers
require_once __DIR__.'/controllers/auth.php';
require_once __DIR__.'/controllers/kategori.php';
require_once __DIR__.'/controllers/produk.php';
require_once __DIR__.'/controllers/sesi_live.php';
require_once __DIR__.'/controllers/pesanan.php';
require_once __DIR__.'/controllers/rekap.php';
require_once __DIR__.'/controllers/staf.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(200); exit; }

// Parsing URL: /api/kategori, /api/auth/login, /api/rekap/ringkasan, dst
// Buang folder dasar (seperti C:\laragon\www\0015_API_Sellora) dari URI
$scriptDir = dirname($_SERVER['SCRIPT_NAME']);
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$uri = parse_url($requestUri, PHP_URL_PATH);
$uri = strtok($uri, '?');

// Buang awalan folder dasar jika ada di awal URI
if ($scriptDir && $scriptDir !== '/' && $scriptDir !== '\\' && str_starts_with($uri, $scriptDir)) {
    $uri = substr($uri, strlen($scriptDir));
}
$uri = '/' . ltrim($uri, '/\\');
// Buang awalan /index.php jika ada
if (str_starts_with($uri, '/index.php')) {
    $uri = substr($uri, strlen('/index.php'));
}

// Mapping endpoint kontrak ApiService ke resource PHP
// Format: 'path-after-api' => 'resource-name'
// Patterns with {id} variants are listed before their generic counterparts
$endpointMap = [
    // Auth
    'auth/register'   => 'auth',
    'auth/login'      => 'auth',
    'auth/refresh'    => 'auth',
    'auth/logout'     => 'auth',
    // Kategori (specific patterns first)
    'kategori/{id}'   => 'kategori',
    'kategori'        => 'kategori',
    // Produk (specific patterns first)
    'produk/{id}/foto'=> 'produk',
    'produk/{id}'     => 'produk',
    'produk'          => 'produk',
    // Sesi Live (specific patterns first)
    'sesi-live/{id}'  => 'sesi_live',
    'sesi-live'       => 'sesi_live',
    // Pesanan (specific patterns first)
    'pesanan/{id}'    => 'pesanan',
    'pesanan'         => 'pesanan',
    // Staf (specific patterns first)
    'staf/{id}'       => 'staf',
    'staf'            => 'staf',
    // Rekap
    'rekap/ringkasan'    => 'rekap',
    'rekap/sesi'         => 'rekap',
    'rekap/produk-terlaris' => 'rekap',
];

// Pastikan awalnya 'api'
$segments = array_values(array_filter(explode('/', trim($uri, '/'))));
if (empty($segments) || $segments[0] !== 'api') json_error('Endpoint tidak ditemukan', 404);

// Ambil path setelah /api, misal 'auth/login' atau 'kategori' atau 'sesi-live/5'
$pathAfterApi = implode('/', array_slice($segments, 1));

// Cari resource dari mapping
$resource = null;
$id = null;
$action = null;

// Loop through endpoint map to find matching resource
foreach ($endpointMap as $endpointPattern => $res) {
    // Direct exact match
    if ($pathAfterApi === $endpointPattern) {
        $resource = $res;
        
        // Extract ID if pattern contains {id}
        if (str_contains($endpointPattern, '{id}')) {
            // Ambil segmen URL setelah pattern-prefix
            $patternPrefix = str_replace('{id}', '', $endpointPattern);
            $patternPrefix = trim($patternPrefix, '/');
            $pathSegments = array_values(array_filter(explode('/', $pathAfterApi)));
            $prefixSegments = array_values(array_filter(explode('/', $patternPrefix)));
            
            // ID adalah segmen yang datang setelah prefix di dalam URL
            if (count($pathSegments) > count($prefixSegments)) {
                $id = $pathSegments[count($prefixSegments)];
                // Pastikan ID hanya berupa angka
                if (!ctype_digit($id)) {
                    $resource = null;
                    break;
                }
            }
        }
        
        // Ambil action untuk auth (login/refresh/logout)
        if ($resource === 'auth') {
            $authParts = explode('/', $pathAfterApi);
            $action = $authParts[1] ?? null;
        }
        break;
    }
    
    // Pattern match: check if pathAfterApi starts with pattern (for patterns without {id})
    // or starts with pattern prefix (for patterns with {id})
    $patternForMatch = str_replace(['{id}', '/'], ['', '/'], $endpointPattern);
    
    $matches = false;
    
    if (str_contains($endpointPattern, '{id}')) {
        // For patterns with {id}, check if path starts with the prefix (without {id})
        $patternPrefix = str_replace('{id}', '', $endpointPattern);
        $patternPrefix = trim($patternPrefix, '/');
        $pathTrimmed = trim($pathAfterApi, '/');
        if (str_starts_with($pathTrimmed, $patternPrefix . '/')) {
            $matches = true;
        }
    } else {
        // For patterns without {id}, check normal starts_with
        if ($patternForMatch !== '' && str_starts_with($pathAfterApi, $patternForMatch . '/')) {
            $matches = true;
        }
    }
    
    if ($matches) {
        $resource = $res;
        
        // Extract ID if pattern contains {id}
        if (str_contains($endpointPattern, '{id}')) {
            // Ambil segmen URL setelah pattern-prefix
            $patternPrefix = str_replace('{id}', '', $endpointPattern);
            $patternPrefix = trim($patternPrefix, '/');
            $pathSegments = array_values(array_filter(explode('/', $pathAfterApi)));
            $prefixSegments = array_values(array_filter(explode('/', $patternPrefix)));
            
            // ID adalah segmen yang datang setelah prefix di dalam URL
            if (count($pathSegments) > count($prefixSegments)) {
                $id = $pathSegments[count($prefixSegments)];
                // Pastikan ID hanya berupa angka
                if (!ctype_digit($id)) {
                    $resource = null;
                    break;
                }
            } else {
                $id = null;
            }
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

// Inisialisasi supaya tidak ada warning undefined variable
$role = '';
$userId = 0;

if ($resource !== 'auth' && !$token) json_error('Token tidak ditemukan', 401);
if ($resource !== 'auth' && $token && jwt_decode($token) === null) json_error('Token tidak valid atau kadaluarsa', 401);

$payload = null;
if ($token) {
    $decoded = jwt_decode($token);
    $userId = (int)($decoded['user_id'] ?? $userId);
    $role = $decoded['role'] ?? $role;
}

// Panggil handler sesuai resource
try {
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
        if ($role !== 'owner') json_error('Anda tidak memiliki akses', 403);
        handleRekap($method, $pathAfterApi);
        break;
    case 'staf':
        handleStaf($method, $id, $body, $role, $userId);
        break;
        default:
            json_error('Endpoint tidak ditemukan', 404);
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    json_error('Terjadi kesalahan pada server', 500);
}