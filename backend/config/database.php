<?php

declare(strict_types=1);

/**
 * Повертає шлях до файлу бази даних SQLite.
 */
function getDatabasePath(): string
{
    $envPath = getenv('DB_PATH');
    if (is_string($envPath) && trim($envPath) !== '') {
        return $envPath;
    }

    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'catalog.sqlite';
}

/**
 * Створює PDO-з'єднання з SQLite, реєструє UTF-8 функції
 * та за потреби автоматично ініціалізує й заповнює таблиці.
 */
function getDatabaseConnection(bool $autoSeed = true): PDO
{
    if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        throw new RuntimeException(
            'Драйвер PDO SQLite не активовано. Увімкніть extension=pdo_sqlite у файлі php.ini.'
        );
    }

    $dbPath = getDatabasePath();
    $dbDir = dirname($dbPath);
    if (!is_dir($dbDir) && !mkdir($dbDir, 0775, true) && !is_dir($dbDir)) {
        throw new RuntimeException('Не вдалося створити теку для бази даних: ' . $dbDir);
    }

    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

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
        ensureDatabaseInitialized($pdo);
    }

    return $pdo;
}

/**
 * Перевіряє наявність таблиць і при першому запуску застосовує schema.sql та seed.php.
 */
function ensureDatabaseInitialized(PDO $pdo): void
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
