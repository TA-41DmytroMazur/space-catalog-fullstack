<?php

declare(strict_types=1);

require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'src' . DIRECTORY_SEPARATOR . 'Database.php';

function getDatabasePath(): string
{
    return App\Database::getSqlitePath();
}

function getDatabaseConnection(bool $autoSeed = true): PDO
{
    return App\Database::connect($autoSeed);
}
