<?php
declare(strict_types=1);

require_once __DIR__ . '/api_helpers.php';

$action = api_start(['bootstrap']);
switch ($action) {
    case 'bootstrap':
        $flashes = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        api_reply(true, '', [
            'user' => current_user(),
            'csrf_token' => csrf_token(),
            'flashes' => $flashes,
        ]);
}

api_reply(false, 'Invalid action.', null, 400);
