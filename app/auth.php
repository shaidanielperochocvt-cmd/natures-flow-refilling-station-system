<?php
/** Return the signed-in user row stored in the session. */
function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): void
{
    if (!current_user()) {
        flash('error', 'Please log in to continue.');
        redirect('login');
    }
}

function require_role(string ...$roles): void
{
    require_login();
    if (!in_array(current_user()['role'] ?? '', $roles, true)) {
        http_response_code(403);
        exit('You do not have permission to open this page.');
    }
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'user_id' => (int)$user['user_id'],
        'full_name' => $user['full_name'],
        'mobile_number' => $user['mobile_number'],
        'role' => $user['role'],
        'address' => $user['address'] ?? '',
        'status' => $user['status'],
    ];
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function dashboard_page(): string
{
    return match (current_user()['role'] ?? '') {
        'Administrator' => 'admin-dashboard',
        'Delivery Rider' => 'rider-dashboard',
        default => 'customer-dashboard',
    };
}
