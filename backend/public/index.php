<?php
declare(strict_types=1);

// PHP built-in server memanggil file ini sebagai router. Biarkan file statis
// (gambar unggahan dan hasil build frontend) dilayani langsung oleh server.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$candidate = realpath(__DIR__ . $path);
$publicRoot = realpath(__DIR__);
if ($path !== '/' && $candidate && $publicRoot && str_starts_with($candidate, $publicRoot . DIRECTORY_SEPARATOR) && is_file($candidate)) {
    return false;
}

require_once __DIR__ . '/../src/Config/Env.php';
Env::load(dirname(__DIR__));
require_once __DIR__ . '/../src/Config/Database.php';
require_once __DIR__ . '/../src/Helpers/ApiResponse.php';
require_once __DIR__ . '/../src/Helpers/Request.php';
require_once __DIR__ . '/../src/Helpers/AuthActions.php';
require_once __DIR__ . '/../src/Helpers/CatalogActions.php';
require_once __DIR__ . '/../src/Helpers/CartActions.php';
require_once __DIR__ . '/../src/Helpers/OrderActions.php';
require_once __DIR__ . '/../src/Helpers/Api.php';

$isApiRequest = str_starts_with($path, '/api');
if (!$isApiRequest && in_array($path, ['/', '/app', '/app/'], true)) {
    $appIndex = __DIR__ . '/app/index.html';
    if (is_file($appIndex)) {
        header('Content-Type: text/html; charset=utf-8');
        readfile($appIndex);
        exit;
    }
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Frontend belum di-build. Ikuti petunjuk pada README.';
    exit;
}

if (!$isApiRequest) {
    http_response_code(404);
    echo 'Not found';
    exit;
}

ini_set('display_errors', Env::get('APP_DEBUG', 'false') === 'true' ? '1' : '0');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

$sessionName = Env::get('SESSION_NAME', 'duaarah_session');
session_name($sessionName);
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'httponly' => true,
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'samesite' => 'Lax',
    'path' => '/',
]);
session_start();

try {
    $request = Request::fromGlobals();
    $routes = require __DIR__ . '/../routes/api.php';
    foreach ($routes as [$method, $pattern, $handler]) {
        if ($method === $request->method && preg_match($pattern, $request->path, $matches)) {
            array_shift($matches);
            $handler($request, ...$matches);
            exit;
        }
    }
    ApiResponse::json(['error' => 'Endpoint tidak ditemukan.'], 404);
} catch (HttpError $error) {
    ApiResponse::json(['error' => $error->getMessage()], $error->status);
} catch (Throwable $error) {
    error_log((string) $error);
    $message = Env::get('APP_DEBUG', 'false') === 'true'
        ? $error->getMessage()
        : 'Terjadi kesalahan pada server.';
    ApiResponse::json(['error' => $message], 500);
}
