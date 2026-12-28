<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $cookiePath = APP_URL === '' ? '/' : APP_URL . '/';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $cookiePath,
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (isset($_SESSION['last_activity']) && time() - (int) $_SESSION['last_activity'] > SESSION_IDLE_TIMEOUT) {
    $expiredUserId = $_SESSION['user']['user_id'] ?? null;
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['session_expired'] = true;
    $_SESSION['flash'][] = [
        'type' => 'error',
        'message' => 'Your session expired after 5 minutes of inactivity. Please sign in again.',
    ];
    if ($expiredUserId !== null) {
        $_SESSION['expired_user_id'] = (int) $expiredUserId;
    }
}
$_SESSION['last_activity'] = time();
