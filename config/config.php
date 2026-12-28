<?php
declare(strict_types=1);

define('APP_NAME', 'Complaint Management System');
define('APP_ROOT', dirname(__DIR__));

$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
$knownDirectories = ['/controllers'];
foreach ($knownDirectories as $directory) {
    if (substr($scriptDirectory, -strlen($directory)) === $directory) {
        $scriptDirectory = substr($scriptDirectory, 0, -strlen($directory));
        break;
    }
}
define('APP_URL', rtrim($scriptDirectory, '/'));

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'complaint_management_system_copy');
define('DB_USER', getenv('DB_USER') ?: 'abdulahi');
define('DB_PASSWORD', getenv('DB_PASSWORD') ?: '1234');

define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024);
define('SESSION_IDLE_TIMEOUT', 300);
define('REMEMBER_ME_LIFETIME', 14 * 24 * 60 * 60);
define('REMEMBER_COOKIE_NAME', 'complaint_remember');
