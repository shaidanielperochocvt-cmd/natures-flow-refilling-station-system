<?php
require_once __DIR__ . '/../app/bootstrap.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    handle_action((string)($_POST['action'] ?? ''));
}

$page = (string)($_GET['page'] ?? (current_user() ? dashboard_page() : 'login'));
$guestPages = ['login', 'register'];
$allowed = [
    'Customer' => ['customer-dashboard', 'products', 'orders', 'payments', 'receipt', 'containers', 'profile'],
    'Delivery Rider' => ['rider-dashboard', 'deliveries', 'containers', 'payments', 'profile'],
    'Administrator' => ['admin-dashboard', 'users', 'products', 'orders', 'deliveries', 'payments', 'containers', 'reports'],
];

if (in_array($page, $guestPages, true)) {
    if (current_user()) redirect(dashboard_page());
    $view = __DIR__ . '/../app/views/auth/' . $page . '.php';
} else {
    require_login();
    $role = current_user()['role'];
    if (!in_array($page, $allowed[$role] ?? [], true)) {
        http_response_code(403);
        exit('You do not have permission to open this page.');
    }
    $view = __DIR__ . '/../app/views/' . $page . '.php';
    if (!is_file($view)) {
        http_response_code(404);
        exit('Page not found.');
    }
}

if (in_array($page, $guestPages, true)) {
    require __DIR__ . '/../app/partials/auth-layout.php';
} else {
    require __DIR__ . '/../app/partials/layout.php';
}
