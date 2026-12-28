<?php
declare(strict_types=1);

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function refresh_current_user(): void
{
    if (is_logged_in()) {
        $user = model_user_for_session_refresh((int) current_user()['user_id']);
        if (!$user || $user['user_status'] !== 'active') {
            $userId = (int) current_user()['user_id'];
            $_SESSION = [];
            session_regenerate_id(true);
            clear_remember_token($userId);
            flash('error', 'Your account is no longer active. Please contact an administrator.');
            return;
        }
        $_SESSION['user'] = $user;
    }
}

function remember_cookie_options(int $expires): array
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    return [
        'expires' => $expires,
        'path' => APP_URL === '' ? '/' : APP_URL . '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function clear_remember_cookie(): void
{
    if (!setcookie(REMEMBER_COOKIE_NAME, '', remember_cookie_options(time() - 3600))) {
        throw new RuntimeException('Could not clear the remember-me cookie.');
    }
    unset($_COOKIE[REMEMBER_COOKIE_NAME]);
}

function clear_remember_token(int $userId): void
{
    model_clear_remember_token($userId);
    clear_remember_cookie();
}

function create_remember_token(int $userId): void
{
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    if (model_store_remember_token($userId, $tokenHash) !== 1) {
        throw new RuntimeException('Could not save the remember-me token for this account.');
    }
    if (!setcookie(
        REMEMBER_COOKIE_NAME,
        $userId . '.' . $token,
        remember_cookie_options(time() + REMEMBER_ME_LIFETIME)
    )) {
        model_clear_remember_token($userId, $tokenHash);
        throw new RuntimeException('Could not set the remember-me cookie.');
    }
}

function restore_remembered_user(): void
{
    $cookie = $_COOKIE[REMEMBER_COOKIE_NAME] ?? null;
    if (!is_string($cookie)) {
        return;
    }

    if (!preg_match('/^([1-9][0-9]*)\.([a-f0-9]{64})$/D', $cookie, $matches)) {
        clear_remember_cookie();
        return;
    }

    $userId = (int) $matches[1];
    $tokenHash = hash('sha256', $matches[2]);
    $user = model_find_remembered_user($userId);
    $tokenMatches = $user
        && is_string($user['remember_token_hash'])
        && hash_equals($user['remember_token_hash'], $tokenHash);

    if (!$user || $user['user_status'] !== 'active' || !$tokenMatches || (int) $user['remember_valid'] !== 1) {
        if ($user && $user['user_status'] !== 'active') {
            model_clear_remember_token($userId);
        } elseif ($tokenMatches) {
            model_clear_remember_token($userId, $tokenHash);
        }
        clear_remember_cookie();
        return;
    }

    unset($user['remember_token_hash'], $user['remember_valid']);
    if (is_logged_in()) {
        if ((int) current_user()['user_id'] !== $userId) {
            clear_remember_cookie();
        }
        return;
    }

    session_regenerate_id(true);
    unset($_SESSION['csrf_token']);
    $_SESSION['user'] = $user;
}
