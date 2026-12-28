<?php
declare(strict_types=1);

function model_find_user_for_login(string $login): ?array
{
    $statement = model_prepare('SELECT * FROM Users WHERE username=? OR email=? LIMIT 1');
    $statement->execute([$login, $login]);
    $user = $statement->fetch();
    return $user ?: null;
}

function model_update_legacy_password(int $userId, string $passwordHash): void
{
    model_prepare('UPDATE Users SET password=? WHERE user_id=?')->execute([$passwordHash, $userId]);
}

function model_register_user(array $values, string $passwordHash, ?string $picture): void
{
    model_prepare('INSERT INTO Users (first_name,last_name,sex,username,email,password,phone,profile_picture) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([
            $values['first_name'],
            $values['last_name'],
            $values['sex'],
            $values['username'],
            $values['email'],
            $passwordHash,
            $values['phone'],
            $picture,
        ]);
}

function model_find_active_user_by_email(string $email): ?array
{
    $statement = model_prepare("SELECT user_id FROM Users WHERE email=? AND user_status='active'");
    $statement->execute([$email]);
    $user = $statement->fetch();
    return $user ?: null;
}

function model_save_password_reset_token(int $userId, string $tokenHash): void
{
    model_prepare("UPDATE Users SET password_reset_hash=?,password_reset_expires=DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE user_id=? AND user_status='active'")
        ->execute([$tokenHash, $userId]);
}

function model_find_valid_password_reset(string $tokenHash): ?array
{
    $statement = model_prepare("SELECT user_id FROM Users WHERE password_reset_hash=? AND password_reset_expires>NOW() AND user_status='active' LIMIT 1");
    $statement->execute([$tokenHash]);
    $user = $statement->fetch();
    return $user ?: null;
}

function model_apply_password_reset(int $userId, string $tokenHash, string $passwordHash): int
{
    $statement = model_prepare("UPDATE Users SET password=?,password_reset_hash=NULL,password_reset_expires=NULL,remember_token_hash=NULL,remember_expires=NULL WHERE user_id=? AND password_reset_hash=? AND password_reset_expires>NOW() AND user_status='active'");
    $statement->execute([$passwordHash, $userId, $tokenHash]);
    return $statement->rowCount();
}

function model_user_for_session_refresh(int $userId): ?array
{
    $statement = model_prepare('SELECT user_id, first_name, last_name, username, email, phone, sex, profile_picture, user_type, user_status FROM Users WHERE user_id = ?');
    $statement->execute([$userId]);
    $user = $statement->fetch();
    return $user ?: null;
}

function model_clear_remember_token(int $userId, ?string $tokenHash = null): void
{
    if ($tokenHash === null) {
        model_prepare('UPDATE Users SET remember_token_hash=NULL, remember_expires=NULL WHERE user_id=?')->execute([$userId]);
        return;
    }

    model_prepare('UPDATE Users SET remember_token_hash=NULL, remember_expires=NULL WHERE user_id=? AND remember_token_hash=?')
        ->execute([$userId, $tokenHash]);
}

function model_store_remember_token(int $userId, string $tokenHash): int
{
    $statement = model_prepare("UPDATE Users SET remember_token_hash=?, remember_expires=DATE_ADD(NOW(), INTERVAL 14 DAY) WHERE user_id=? AND user_status='active'");
    $statement->execute([$tokenHash, $userId]);
    return $statement->rowCount();
}

function model_find_remembered_user(int $userId): ?array
{
    $statement = model_prepare('SELECT user_id, first_name, last_name, username, email, phone, sex, profile_picture, user_type, user_status, remember_token_hash, (remember_expires > NOW()) AS remember_valid FROM Users WHERE user_id=? LIMIT 1');
    $statement->execute([$userId]);
    $user = $statement->fetch();
    return $user ?: null;
}

function model_admin_user_rows(): array
{
    $statement = model_prepare('SELECT user_id,first_name,last_name,username,email,phone,user_type,user_status,created_at FROM Users ORDER BY created_at DESC');
    $statement->execute();
    return $statement->fetchAll();
}

function model_admin_user_by_id(int $userId): ?array
{
    $statement = model_prepare('SELECT user_id,first_name,last_name,sex,username,email,phone,user_type,user_status FROM Users WHERE user_id=?');
    $statement->execute([$userId]);
    $user = $statement->fetch();
    return $user ?: null;
}

function model_create_admin_user(array $values, string $passwordHash): void
{
    model_prepare('INSERT INTO Users (first_name,last_name,sex,username,email,password,phone,user_type) VALUES (?,?,?,?,?,?,?,?)')
        ->execute([
            $values['first_name'],
            $values['last_name'],
            $values['sex'],
            $values['username'],
            $values['email'],
            $passwordHash,
            $values['phone'],
            $values['user_type'],
        ]);
}

function model_update_admin_user(int $userId, array $values, bool $securityChanged, ?string $passwordHash): void
{
    $sql = 'UPDATE Users SET first_name=?,last_name=?,sex=?,email=?,phone=?,user_type=?,user_status=?';
    $params = [
        $values['first_name'],
        $values['last_name'],
        $values['sex'],
        $values['email'],
        $values['phone'],
        $values['user_type'],
        $values['user_status'],
    ];
    if ($securityChanged) {
        $sql .= ',password_reset_hash=NULL,password_reset_expires=NULL,remember_token_hash=NULL,remember_expires=NULL';
    }
    if ($passwordHash !== null) {
        $sql .= ',password=?';
        $params[] = $passwordHash;
    }
    $sql .= ' WHERE user_id=?';
    $params[] = $userId;
    model_prepare($sql)->execute($params);
}

function model_toggle_admin_user(int $userId): int
{
    $statement = model_prepare("UPDATE Users SET user_status=IF(user_status='active','not active','active'),password_reset_hash=NULL,password_reset_expires=NULL,remember_token_hash=NULL,remember_expires=NULL WHERE user_id=?");
    $statement->execute([$userId]);
    return $statement->rowCount();
}

function model_update_user_profile(
    int $userId,
    array $values,
    ?string $picture,
    ?string $passwordHash,
    bool $securityChanged
): void {
    $sql = 'UPDATE Users SET first_name=?,last_name=?,sex=?,email=?,phone=?';
    $params = [$values['first_name'], $values['last_name'], $values['sex'], $values['email'], $values['phone']];
    if ($picture !== null) {
        $sql .= ',profile_picture=?';
        $params[] = $picture;
    }
    if ($passwordHash !== null) {
        $sql .= ',password=?';
        $params[] = $passwordHash;
    }
    if ($securityChanged) {
        $sql .= ',password_reset_hash=NULL,password_reset_expires=NULL,remember_token_hash=NULL,remember_expires=NULL';
    }
    $sql .= ' WHERE user_id=?';
    $params[] = $userId;
    model_prepare($sql)->execute($params);
}
