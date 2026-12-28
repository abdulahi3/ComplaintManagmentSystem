<?php
declare(strict_types=1);

require_once __DIR__ . '/api_helpers.php';

$action = api_start(['user_dashboard', 'my_complaints', 'user_profile', 'profile_update']);
switch ($action) {
    case 'user_dashboard':
        $user = api_regular_user_required();
        api_reply(true, '', model_user_dashboard((int) $user['user_id']));
    case 'my_complaints':
        $user = api_regular_user_required();
        api_reply(true, '', ['complaints' => model_user_complaints((int) $user['user_id'])]);
    case 'user_profile':
        $user = api_regular_user_required();
        api_reply(true, '', ['user' => $user]);
    case 'profile_update':
        $user = api_regular_user_required();
        $values = [
            'first_name' => api_input('first_name'),
            'last_name' => api_input('last_name'),
            'sex' => api_input('sex'),
            'email' => api_input('email'),
            'phone' => api_input('phone'),
        ];
        $errors = api_validate_user($values, false);
        $password = $_POST['password'] ?? '';
        $password = is_string($password) ? $password : '';
        if ($password !== '' && strlen($password) < 8) {
            $errors[] = 'A new password must be at least 8 characters.';
        }
        if ($errors) {
            api_reply(false, implode(' ', $errors), null, 422);
        }
        $picture = null;
        try {
            $picture = save_upload('profile_picture', 'profiles');
            $securityChanged = $password !== '' || $values['email'] !== $user['email'];
            model_update_user_profile(
                (int) $user['user_id'],
                $values,
                $picture,
                $password !== '' ? password_hash($password, PASSWORD_DEFAULT) : null,
                $securityChanged
            );
            if ($securityChanged) {
                clear_remember_cookie();
            }
            if ($picture) {
                delete_upload($user['profile_picture']);
            }
            refresh_current_user();
            api_reply(true, 'Your profile has been updated.');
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
                api_reply(false, 'That email address is already associated with another account.', null, 409);
            }
            throw $exception;
        }
}

api_reply(false, 'Invalid action.', null, 400);
