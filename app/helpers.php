<?php
/** Output escaping helper. */
function e(mixed $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $page = 'dashboard', array $params = []): string
{
    $base = $GLOBALS['config']['base_url'];
    if ($base === '') {
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $base = ($scriptDir === '/' || $scriptDir === '.') ? '' : rtrim($scriptDir, '/');
    }
    $query = http_build_query(array_merge(['page' => $page], $params));
    return $base . '/index.php?' . $query;
}

function redirect(string $page = 'dashboard', array $params = []): never
{
    header('Location: ' . url($page, $params));
    exit;
}

function money(float|int|string|null $amount): string
{
    return '₱' . number_format((float)$amount, 2);
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    $value = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return $value;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = $_POST['_csrf'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Your session token expired. Go back, refresh the page, and try again.');
    }
}

function post_string(string $key, int $maxLength = 255): string
{
    $value = trim((string)($_POST[$key] ?? ''));
    return substr($value, 0, $maxLength);
}

function set_old_input(array $values): void
{
    $_SESSION['_old'] = $values;
}

function old(string $key, string $default = ''): string
{
    $value = $_SESSION['_old'][$key] ?? $default;
    return e($value);
}

function clear_old_input(): void
{
    unset($_SESSION['_old']);
}

function badge_class(string $status): string
{
    $value = strtolower(str_replace([' ', '_'], '-', $status));
    return match ($value) {
        'completed', 'delivered', 'verified', 'active' => 'success',
        'pending', 'assigned', 'for-verification', 'out-for-delivery' => 'warning',
        'rejected', 'cancelled', 'failed', 'inactive' => 'danger',
        'confirmed' => 'info',
        default => 'muted',
    };
}

function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Method not allowed.');
    }
    verify_csrf();
}

function safe_date(?string $date): bool
{
    if (!$date) return false;
    $parsed = DateTime::createFromFormat('Y-m-d', $date);
    return $parsed && $parsed->format('Y-m-d') === $date;
}
