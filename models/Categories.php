<?php
declare(strict_types=1);

function model_category_rows(): array
{
    $statement = model_prepare('SELECT category_id,category_name,description,created_at FROM Categories ORDER BY category_name');
    $statement->execute();
    return $statement->fetchAll();
}

function model_admin_category_rows(): array
{
    $statement = model_prepare('SELECT ca.category_id,ca.category_name,ca.description,ca.created_at,COUNT(c.complaint_id) complaint_count FROM Categories ca LEFT JOIN Complaints c ON c.category_id=ca.category_id GROUP BY ca.category_id ORDER BY ca.category_name');
    $statement->execute();
    return $statement->fetchAll();
}

function model_save_category(int $categoryId, string $name, string $description): void
{
    if ($categoryId) {
        model_prepare('UPDATE Categories SET category_name=?,description=? WHERE category_id=?')
            ->execute([$name, $description, $categoryId]);
        return;
    }
    model_prepare('INSERT INTO Categories (category_name,description) VALUES (?,?)')->execute([$name, $description]);
}

function model_delete_category(int $categoryId): void
{
    model_prepare('DELETE FROM Categories WHERE category_id=?')->execute([$categoryId]);
}

function model_category_exists(int $categoryId): bool
{
    $statement = model_prepare('SELECT category_id FROM Categories WHERE category_id=?');
    $statement->execute([$categoryId]);
    return (bool) $statement->fetch();
}
