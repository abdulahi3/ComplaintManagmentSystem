<?php
declare(strict_types=1);

function model_prepare(string $sql): AppDatabaseStatement
{
    return db()->prepare($sql);
}

function model_begin_transaction(): void
{
    db()->beginTransaction();
}

function model_commit(): void
{
    db()->commit();
}
