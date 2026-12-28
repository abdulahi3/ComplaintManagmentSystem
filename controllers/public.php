<?php
declare(strict_types=1);

require_once __DIR__ . '/api_helpers.php';

$action = api_start(['home', 'public_categories']);
switch ($action) {
    case 'home':
        api_reply(true, '', ['categories' => api_category_rows()]);
    case 'public_categories':
        api_reply(true, '', ['categories' => api_category_rows()]);
}

api_reply(false, 'Invalid action.', null, 400);
