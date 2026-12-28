<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/models/Database.php';
require_once dirname(__DIR__) . '/models/Categories.php';
require_once dirname(__DIR__) . '/models/Complaints.php';
require_once dirname(__DIR__) . '/models/Users.php';
require_once __DIR__ . '/session_support.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth_helpers.php';

if (!empty($_SESSION['session_expired'])) {
    if (isset($_SESSION['expired_user_id'])) {
        clear_remember_token((int) $_SESSION['expired_user_id']);
        unset($_SESSION['expired_user_id']);
    } else {
        clear_remember_cookie();
    }
} else {
    restore_remembered_user();
}

if (is_logged_in()) {
    refresh_current_user();
}
