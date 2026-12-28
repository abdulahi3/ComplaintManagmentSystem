<?php
declare(strict_types=1);

function url(string $path = ''): string
{
    return (APP_URL !== '' ? APP_URL : '') . '/' . ltrim($path, '/');
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function save_upload(string $field, string $directory): ?string
{
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('The file upload failed. Please try again.');
    }
    if ($file['size'] > MAX_UPLOAD_BYTES) {
        throw new RuntimeException('Files must be 5 MB or smaller.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Upload a JPEG, PNG, GIF, or WEBP image.');
    }

    $folder = APP_ROOT . '/uploads/' . $directory;
    if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) {
        throw new RuntimeException('The upload directory could not be created.');
    }
    $name = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $folder . '/' . $name)) {
        throw new RuntimeException('The uploaded image could not be saved.');
    }
    return 'uploads/' . $directory . '/' . $name;
}

function delete_upload(?string $path): void
{
    if ($path && strpos($path, 'uploads/') === 0) {
        $fullPath = APP_ROOT . '/' . $path;
        if (is_file($fullPath)) {
            unlink($fullPath);
        }
    }
}
