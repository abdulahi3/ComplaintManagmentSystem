<?php
declare(strict_types=1);

require_once __DIR__ . '/api_helpers.php';

$action = api_start(['admin_users', 'admin_user_get', 'admin_user_create', 'admin_user_update', 'admin_user_toggle']);
switch ($action) {
    case 'admin_users':
        api_admin_required();
        api_reply(true, '', ['users' => model_admin_user_rows()]);
    case 'admin_user_get':
        api_admin_required();
        $id = api_id('user_id');
        $user = model_admin_user_by_id($id);
        if (!$user) {
            api_reply(false, 'User not found.', null, 404);
        }
        api_reply(true, '', ['user' => $user]);
    case 'admin_user_create':
        api_admin_required();
        $values = [
            'first_name' => api_input('first_name'),
            'last_name' => api_input('last_name'),
            'sex' => api_input('sex'),
            'username' => api_input('username'),
            'email' => api_input('email'),
            'phone' => api_input('phone'),
            'user_type' => api_input('user_type'),
        ];
        $password = $_POST['password'] ?? '';
        $password = is_string($password) ? $password : '';
        $errors = api_validate_user($values, true);
        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $values['username'])) {
            $errors[] = 'Username must be 3-50 valid characters.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if ($errors) {
            api_reply(false, implode(' ', $errors), null, 422);
        }
        try {
            model_create_admin_user($values, password_hash($password, PASSWORD_DEFAULT));
        } catch (DatabaseQueryException $exception) {
            if ($exception->getCode() === 1062) {
                api_reply(false, 'That username or email is already in use.', null, 409);
            }
            throw $exception;
        }
        api_reply(true, 'User account created.');
    case 'admin_user_update':
        $admin = api_admin_required();
        $id = api_id('user_id');
        $existing = model_admin_user_by_id($id);
        if (!$existing) {
            api_reply(false, 'User not found.', null, 404);
        }
        $values = [
            'first_name' => api_input('first_name'),
            'last_name' => api_input('last_name'),
            'sex' => api_input('sex'),
            'email' => api_input('email'),
            'phone' => api_input('phone'),
            'user_type' => api_input('user_type'),
            'user_status' => api_input('user_status'),
        ];
        $password = $_POST['password'] ?? '';
        $password = is_string($password) ? $password : '';
        $errors = api_validate_user($values, true);
        if (!in_array($values['user_status'], ['active', 'not active'], true)) {
            $errors[] = 'Select a valid account status.';
        }
        if ($password !== '' && strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters.';
        }
        if ((int) $id === (int) $admin['user_id']
            && ($values['user_type'] !== 'admin' || $values['user_status'] !== 'active')) {
            $errors[] = 'You cannot deactivate or remove your own administrator access.';
        }
        if ($errors) {
            api_reply(false, implode(' ', $errors), null, 422);
        }
        $securityChanged = $password !== ''
            || $values['email'] !== $existing['email']
            || $values['user_type'] !== $existing['user_type']
            || $values['user_status'] !== $existing['user_status'];
        try {
            model_update_admin_user(
                $id,
                $values,
                $securityChanged,
                $password !== '' ? password_hash($password, PASSWORD_DEFAULT) : null
            );
        } catch (DatabaseQueryException $exception) {
            if ($exception->getCode() === 1062) {
                api_reply(false, 'That email address is already associated with another account.', null, 409);
            }
            throw $exception;
        }
        if ((int) $id === (int) $admin['user_id'] && $securityChanged) {
            clear_remember_cookie();
        }
        api_reply(true, 'User account updated.');
    case 'admin_user_toggle':
        $admin = api_admin_required();
        $id = api_id('user_id');
        if (!$id || $id === (int) $admin['user_id']) {
            api_reply(false, 'You cannot change your own account status here.', null, 422);
        }
        if (model_toggle_admin_user($id) !== 1) {
            api_reply(false, 'The user was not found or already has that status.', null, 404);
        }
        api_reply(true, 'User account status updated.');
}

api_reply(false, 'Invalid action.', null, 400);
