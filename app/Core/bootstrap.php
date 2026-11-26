<?php

declare(strict_types=1);

session_start();

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = dirname(__DIR__) . '/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

$config = require dirname(__DIR__, 2) . '/config/config.php';
date_default_timezone_set($config['timezone']);

function config(string $key, mixed $default = null): mixed
{
    global $config;
    $value = $config;
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

function db(): PDO
{
    return \App\Core\Database::connection();
}
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function url(string $route = 'dashboard', array $params = []): string
{
    $query = http_build_query(['route' => $route] + $params);
    return e(($_SERVER['SCRIPT_NAME'] ?? '/index.php') . '?' . $query);
}
function redirect(string $route, array $params = []): never
{
    header('Location: ' . html_entity_decode(url($route, $params), ENT_QUOTES, 'UTF-8'));
    exit();
}
function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}
function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419);
        throw new RuntimeException('Phiên làm việc đã hết hạn. Hãy tải lại trang.');
    }
}
function input(string $key, string $default = ''): string
{
    return trim((string) ($_POST[$key] ?? ($_GET[$key] ?? $default)));
}
function is_ajax(): bool
{
    return strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
}
function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    exit();
}
function money(mixed $value): string
{
    return number_format((float) $value, 0, ',', '.') . ' ₫';
}
function date_vi(?string $value): string
{
    return $value ? date('d/m/Y', strtotime($value)) : '—';
}
function datetime_vi(?string $value): string
{
    return $value ? date('d/m/Y H:i', strtotime($value)) : '—';
}
function old(string $key, mixed $fallback = ''): string
{
    return e($_SESSION['old'][$key] ?? $fallback);
}
function remember_old(): void
{
    $_SESSION['old'] = $_POST;
}
function clear_old(): void
{
    unset($_SESSION['old']);
}
