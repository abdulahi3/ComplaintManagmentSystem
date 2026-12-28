<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
header('Content-Type: application/json; charset=UTF-8');

function api_reply(bool $status, string $message, ?array $data = null, int $httpStatus = 200): void
{
    http_response_code($httpStatus);
    echo json_encode(
        ['status' => $status, 'message' => $message, 'data' => $data],
        JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );
    exit;
}

function api_input(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

function api_id(string $name): int
{
    $value = $_POST[$name] ?? '';
    if (!is_string($value) && !is_int($value)) {
        return 0;
    }
    $id = filter_var($value, FILTER_VALIDATE_INT);
    return $id !== false && $id > 0 ? $id : 0;
}

function api_csrf(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        api_reply(false, 'Your form session expired. Refresh the page and try again.', null, 400);
    }
}

function api_login_required(): array
{
    $user = current_user();
    if (!$user) {
        api_reply(false, 'Please sign in to continue.', null, 401);
    }
    return $user;
}

function api_admin_required(): array
{
    $user = api_login_required();
    if ($user['user_type'] !== 'admin') {
        api_reply(false, 'You do not have permission to perform this action.', null, 403);
    }
    return $user;
}

function api_regular_user_required(): array
{
    $user = api_login_required();
    if ($user['user_type'] !== 'user') {
        api_reply(false, 'This action is available to regular users only.', null, 403);
    }
    return $user;
}

function api_validate_user(array $values, bool $includeRole): array
{
    $errors = [];
    if ($values['first_name'] === '' || strlen($values['first_name']) > 50
        || $values['last_name'] === '' || strlen($values['last_name']) > 50) {
        $errors[] = 'Enter first and last names of at most 50 characters.';
    }
    if (!in_array($values['sex'], ['Male', 'Female', 'Other'], true)) {
        $errors[] = 'Select a valid sex.';
    }
    if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || strlen($values['email']) > 100) {
        $errors[] = 'Enter a valid email address.';
    }
    if ($values['phone'] === '' || strlen($values['phone']) > 20) {
        $errors[] = 'Enter a phone number of at most 20 characters.';
    }
    if ($includeRole && !in_array($values['user_type'], ['user', 'admin'], true)) {
        $errors[] = 'Select a valid account type.';
    }
    return $errors;
}

function api_category_rows(): array
{
    return model_category_rows();
}

function api_start(array $allowedActions): string
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        api_reply(false, 'Method not allowed.', null, 405);
    }

    $action = api_input('action');
    if (!in_array($action, $allowedActions, true)) {
        api_reply(false, 'Invalid action.', null, 400);
    }
    if (!in_array($action, ['bootstrap', 'home', 'reset_validate'], true)) {
        api_csrf();
    }

    return $action;
}
