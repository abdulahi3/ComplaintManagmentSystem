<?php
declare(strict_types=1);

require_once __DIR__ . '/api_helpers.php';

$action = api_start(['login', 'logout', 'register', 'forgot_password', 'reset_validate', 'reset_password']);
switch ($action) {
    case 'login':
        $login = api_input('login');
        $password = $_POST['password'] ?? '';
        $password = is_string($password) ? $password : '';
        $user = model_find_user_for_login($login);
        $storedPassword = $user
            ? (string) $user['password']
            : '$2y$10$tuWfb1GO9FLSq39RNwUhc.qfLaHvv.wT1/MzzxWmWzIcGR5eFq79m';
        $passwordInfo = $user ? password_get_info($storedPassword) : ['algo' => null];
        $passwordMatches = password_verify($password, $storedPassword);
        $legacyPasswordMatches = $user
            && empty($passwordInfo['algo'])
            && hash_equals($storedPassword, $password);
        if (!$user || (!$passwordMatches && !$legacyPasswordMatches) || $user['user_status'] !== 'active') {
            api_reply(false, 'Invalid credentials or inactive account.', null, 401);
        }
        if ($legacyPasswordMatches) {
            model_update_legacy_password((int) $user['user_id'], password_hash($password, PASSWORD_DEFAULT));
        }
        clear_remember_token((int) $user['user_id']);
        if (api_input('remember_me') === '1') {
            create_remember_token((int) $user['user_id']);
        }
        session_regenerate_id(true);
        unset($_SESSION['csrf_token'], $_SESSION['session_expired'], $_SESSION['expired_user_id']);
        unset(
            $user['password'],
            $user['password_reset_hash'],
            $user['password_reset_expires'],
            $user['remember_token_hash'],
            $user['remember_expires']
        );
        $_SESSION['user'] = $user;
        $welcomeName = trim((string) ($user['first_name'] ?? '') . ' ' . (string) ($user['last_name'] ?? ''));
        flash('welcome', 'Welcome, ' . ($welcomeName !== '' ? $welcomeName : (string) $user['username']) . '!');
        api_reply(true, 'Signed in successfully.', [
            'redirect' => $user['user_type'] === 'admin' ? 'admin/dashboard.php' : 'user/dashboard.php',
        ]);
    case 'logout':
        $user = current_user();
        if ($user) {
            clear_remember_token((int) $user['user_id']);
        } else {
            clear_remember_cookie();
        }
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => 'Lax',
            ]);
        }
        session_destroy();
        api_reply(true, 'You have signed out.', ['redirect' => 'auth/login.php']);
    case 'register':
        $values = [
            'first_name' => api_input('first_name'),
            'last_name' => api_input('last_name'),
            'sex' => api_input('sex'),
            'username' => api_input('username'),
            'email' => api_input('email'),
            'phone' => api_input('phone'),
        ];
        $password = $_POST['password'] ?? '';
        $password = is_string($password) ? $password : '';
        $errors = api_validate_user($values, false);
        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $values['username'])) {
            $errors[] = 'Username must be 3-50 valid characters.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if ($errors) {
            api_reply(false, implode(' ', $errors), null, 422);
        }
        $picture = null;
        try {
            $picture = save_upload('profile_picture', 'profiles');
            model_register_user($values, password_hash($password, PASSWORD_DEFAULT), $picture);
        } catch (RuntimeException $exception) {
            if ($picture) {
                delete_upload($picture);
            }
            api_reply(false, $exception->getMessage(), null, 422);
        } catch (DatabaseQueryException $exception) {
            if ($picture) {
                delete_upload($picture);
            }
            if ($exception->getCode() === 1062) {
                api_reply(false, 'That username or email address is already in use.', null, 409);
            }
            throw $exception;
        }
        api_reply(true, 'Your account has been created. You can now sign in.');
    case 'forgot_password':
        $email = api_input('email');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            api_reply(false, 'Enter a valid email address.', null, 422);
        }
        $user = model_find_active_user_by_email($email);
        if ($user) {
            $token = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $token);
            model_save_password_reset_token((int) $user['user_id'], $tokenHash);
            $resetUrl = url('auth/reset_password.php?token=' . rawurlencode($token));
            $headers = "Content-Type: text/plain; charset=UTF-8\r\n";
            if (!mail($email, APP_NAME . ' password reset', "Use this link within one hour to reset your password:\n\n" . $resetUrl, $headers)) {
                error_log('Password reset email could not be sent for user ID ' . (int) $user['user_id']);
            }
        }
        api_reply(true, 'If an active account uses that email, a password reset link has been sent.');
    case 'reset_validate':
        $token = api_input('token');
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            api_reply(true, '', ['valid' => false]);
        }
        $reset = model_find_valid_password_reset(hash('sha256', $token));
        api_reply(true, '', ['valid' => $reset !== null]);
    case 'reset_password':
        $token = api_input('token');
        $password = $_POST['password'] ?? '';
        $confirmation = $_POST['password_confirmation'] ?? '';
        $password = is_string($password) ? $password : '';
        $confirmation = is_string($confirmation) ? $confirmation : '';
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            api_reply(false, 'This reset link is invalid or has expired.', null, 422);
        }
        if (strlen($password) < 8) {
            api_reply(false, 'Password must be at least 8 characters.', null, 422);
        }
        if ($password !== $confirmation) {
            api_reply(false, 'The passwords do not match.', null, 422);
        }
        $tokenHash = hash('sha256', $token);
        $reset = model_find_valid_password_reset($tokenHash);
        if (!$reset) {
            api_reply(false, 'This reset link is invalid or has expired.', null, 422);
        }
        $updated = model_apply_password_reset(
            (int) $reset['user_id'],
            $tokenHash,
            password_hash($password, PASSWORD_DEFAULT)
        );
        if ($updated !== 1) {
            api_reply(false, 'This reset link is invalid or has expired.', null, 422);
        }
        clear_remember_cookie();
        api_reply(true, 'Your password has been updated. Sign in with your new password.', ['redirect' => 'auth/login.php']);
}

api_reply(false, 'Invalid action.', null, 400);
