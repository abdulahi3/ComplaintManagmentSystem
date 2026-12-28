<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';
header('Content-Type: text/html; charset=UTF-8');

$requestPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$requestPath = is_string($requestPath) ? str_replace('\\', '/', $requestPath) : '/';
if (APP_URL !== '' && ($requestPath === APP_URL || strpos($requestPath, APP_URL . '/') === 0)) {
    $requestPath = substr($requestPath, strlen(APP_URL));
}
$route = ltrim($requestPath, '/');
if ($route === '') {
    $route = 'index.php';
}

$pages = [
    'index.php' => 'home.html',
    'auth/login.php' => 'login.html',
    'auth/register.php' => 'register.html',
    'auth/forgot_password.php' => 'forgot_password.html',
    'auth/reset_password.php' => 'reset_password.html',
    'auth/logout.php' => 'logout.html',
    'user/dashboard.php' => 'user_dashboard.html',
    'user/my_complaints.php' => 'my_complaints.html',
    'user/submit_complaint.php' => 'submit_complaint.html',
    'user/profile.php' => 'profile.html',
    'user/view_complaint.php' => 'user_view_complaint.html',
    'admin/dashboard.php' => 'admin_dashboard.html',
    'admin/users.php' => 'users.html',
    'admin/add_user.php' => 'add_user.html',
    'admin/edit_user.php' => 'edit_user.html',
    'admin/delete_user.php' => 'users.html',
    'admin/categories.php' => 'categories.html',
    'admin/complaints.php' => 'admin_complaints.html',
    'admin/view_complaint.php' => 'admin_view_complaint.html',
    'admin/responses.php' => 'responses.html',
];

$page = $pages[$route] ?? null;
$template = $page === null
    ? false
    : file_get_contents(APP_ROOT . '/views/pages/' . $page);
if ($template === false) {
    http_response_code($page === null ? 404 : 500);
    exit($page === null ? 'Page not found.' : 'The application page could not be loaded.');
}

$baseUrl = APP_URL === '' ? '/' : APP_URL . '/';
$template = str_replace('__APP_BASE__', htmlspecialchars($baseUrl, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'), $template);
$styleVersion = (string) filemtime(APP_ROOT . '/css/style.css');
$scriptVersion = (string) filemtime(APP_ROOT . '/scripts/app.js');
$template = str_replace(
    ['href="css/style.css"', 'src="scripts/app.js"'],
    ['href="css/style.css?v=' . $styleVersion . '"', 'src="scripts/app.js?v=' . $scriptVersion . '"'],
    $template
);
echo $template;
