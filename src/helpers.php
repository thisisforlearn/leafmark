<?php
declare(strict_types=1);

function e(string|null $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function cfg(string $key, mixed $default = null): mixed {
    global $LEAFMARK_CONFIG;
    return $LEAFMARK_CONFIG[$key] ?? $default;
}

function base_url(string $path = ''): string {
    $base = rtrim((string)cfg('base_url', ''), '/');
    $path = '/' . ltrim($path, '/');
    return $base . ($path === '/' ? '/' : $path);
}

function redirect(string $path): never {
    header('Location: ' . $path);
    exit;
}

function is_post(): bool {
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function require_login(): array {
    $user = current_user();
    if (!$user) {
        $_SESSION['flash_error'] = 'Please sign in to continue.';
        redirect(base_url('/login'));
    }
    return $user;
}

function require_admin(): array {
    $user = require_login();
    if (($user['role'] ?? '') !== 'admin') {
        http_response_code(403);
        echo 'Forbidden';
        exit;
    }
    return $user;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void {
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
    if (!$ok) {
        http_response_code(419);
        exit('Invalid CSRF token.');
    }
}

function flash(string $key, ?string $value = null): ?string {
    if ($value !== null) {
        $_SESSION['flash_' . $key] = $value;
        return null;
    }
    $val = $_SESSION['flash_' . $key] ?? null;
    unset($_SESSION['flash_' . $key]);
    return is_string($val) ? $val : null;
}

function db(): PDO {
    return Database::conn();
}

function now_iso(): string {
    return gmdate('Y-m-d H:i:s');
}

function bytes_human(int $bytes): string {
    if ($bytes < 1024) return $bytes . ' B';
    $units = ['KB','MB','GB'];
    $v = $bytes / 1024;
    foreach ($units as $u) {
        if ($v < 1024 || $u === 'GB') return sprintf('%.1f %s', $v, $u);
        $v /= 1024;
    }
    return sprintf('%.1f GB', $v);
}

function slugify(string $s): string {
    $s = strtolower(trim($s));
    $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? '';
    return trim($s, '-') ?: 'book';
}

function sanitize_filename(string $name): string {
    $name = basename($name);
    $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', $name) ?? 'file';
    return trim($name, '_') ?: 'file';
}

function json_response(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function view(string $name, array $vars = []): void {
    extract($vars, EXTR_SKIP);
    $viewFile = __DIR__ . '/Views/pages/' . $name . '.php';
    $layout = __DIR__ . '/Views/layouts/app.php';
    ob_start();
    if (file_exists($viewFile)) require $viewFile;
    else { echo "<p>View not found.</p>"; }
    $content = ob_get_clean();
    require $layout;
}

function partial(string $name, array $vars = []): void {
    extract($vars, EXTR_SKIP);
    $file = __DIR__ . '/Views/pages/' . $name . '.php';
    if (file_exists($file)) require $file;
}
