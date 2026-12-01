<?php

declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;

final class Database
{
    public static function getSqlitePath(): string
    {
        $envPath = getenv('DB_PATH');
        if (is_string($envPath) && trim($envPath) !== '') {
            return $envPath;
        }

        return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'catalog.sqlite';
    }

    public static function getDsn(): string
    {
        $envDsn = getenv('DB_DSN');
        if (is_string($envDsn) && trim($envDsn) !== '') {
            return $envDsn;
        }

        return 'sqlite:' . self::getSqlitePath();
    }

    public static function connect(bool $autoSeed = true): PDO
    {
        $dsn = self::getDsn();
        $isSqlite = str_starts_with($dsn, 'sqlite:');

        if ($isSqlite) {
            if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
                throw new RuntimeException(
                    'Драйвер PDO SQLite не активовано. Увімкніть extension=pdo_sqlite у файлі php.ini.'
                );
            }

            $sqliteFile = substr($dsn, strlen('sqlite:'));
            if ($sqliteFile !== ':memory:') {
                $dbDir = dirname($sqliteFile);
                if (!is_dir($dbDir) && !mkdir($dbDir, 0775, true) && !is_dir($dbDir)) {
                    throw new RuntimeException('Не вдалося створити теку для бази даних: ' . $dbDir);
                }
            }
        }

        $user = getenv('DB_USER') ?: null;
        $pass = getenv('DB_PASS') ?: null;

        $pdo = new PDO($dsn, $isSqlite ? null : $user, $isSqlite ? null : $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);

        if ($isSqlite) {
            $pdo->exec('PRAGMA foreign_keys = ON;');
            $pdo->exec('PRAGMA busy_timeout = 5000;');

            // Стандартний LOWER() у SQLite працює лише для ASCII; додаємо підтримку кирилиці UTF-8.
            $pdo->sqliteCreateFunction(
                'MB_LOWER',
                static function (?string $value): string {
                    if ($value === null) {
                        return '';
                    }
                    if (function_exists('mb_strtolower')) {
                        return mb_strtolower($value, 'UTF-8');
                    }
                    return strtolower($value);
                },
                1
            );

            if ($autoSeed) {
                self::ensureSqliteInitialized($pdo);
            }
        }

        return $pdo;
    }

    private static function ensureSqliteInitialized(PDO $pdo): void
    {
        $stmt = $pdo->query(
            "SELECT name FROM sqlite_master WHERE type = 'table' AND name IN ('categories', 'products', 'promo_codes', 'orders', 'order_items')"
        );
        $existingTables = $stmt ? $stmt->fetchAll(PDO::FETCH_COLUMN) : [];

        if (count($existingTables) < 5) {
            $schemaPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'schema.sql';
            $schemaSql = file_get_contents($schemaPath);
            if ($schemaSql === false) {
                throw new RuntimeException('Не вдалося прочитати файл схеми БД: ' . $schemaPath);
            }
            $pdo->exec($schemaSql);
        }

        $productCount = (int) $pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
        if ($productCount === 0) {
            require_once dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'seed.php';
            seedDatabase($pdo, false);
        }
    }
}
