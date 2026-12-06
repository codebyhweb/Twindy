<?php
/**
 * DUO PLAY - Database Connection & Initialization
 * Seamlessly manages SQLite or MySQL with auto-initialization
 */

require_once __DIR__ . '/config.php';

class Database {
    private static ?PDO $instance = null;

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            self::connect();
        }
        return self::$instance;
    }

    private static function connect(): void {
        try {
            if (DB_DRIVER === 'sqlite') {
                $dbDir = dirname(DUO_SQLITE_PATH);
                if (!is_dir($dbDir)) {
                    mkdir($dbDir, 0777, true);
                }
                
                $isNew = !file_exists(DUO_SQLITE_PATH) || filesize(DUO_SQLITE_PATH) === 0;
                
                self::$instance = new PDO('sqlite:' . DUO_SQLITE_PATH);
                self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                self::$instance->exec('PRAGMA journal_mode = WAL;');
                self::$instance->exec('PRAGMA synchronous = NORMAL;');
                self::$instance->exec('PRAGMA foreign_keys = ON;');
                
                if ($isNew) {
                    self::runMigrations();
                } else {
                    // Check if users table exists
                    $check = self::$instance->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'");
                    if (!$check->fetch()) {
                        self::runMigrations();
                    }
                }
            } else {
                // MySQL Connection
                $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
                self::$instance = new PDO($dsn, DB_USER, DB_PASS);
                self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                
                // Check if users table exists
                $check = self::$instance->query("SHOW TABLES LIKE 'users'");
                if (!$check->fetch()) {
                    self::runMigrations();
                }
            }
        } catch (PDOException $e) {
            die('Database Connection Failed: ' . htmlspecialchars($e->getMessage()));
        }
    }

    public static function runMigrations(): void {
        $pdo = self::getInstance();
        $schemaPath = DUO_DATABASE_DIR . '/schema.sql';
        $seedsPath = DUO_DATABASE_DIR . '/seeds.sql';

        if (file_exists($schemaPath)) {
            $schemaSql = file_get_contents($schemaPath);
            $pdo->exec($schemaSql);
        }

        if (file_exists($seedsPath)) {
            $seedsSql = file_get_contents($seedsPath);
            $pdo->exec($seedsSql);
        }
    }

    public static function query(string $sql, array $params = []): PDOStatement {
        $stmt = self::getInstance()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function fetch(string $sql, array $params = []): ?array {
        $res = self::query($sql, $params)->fetch();
        return $res ?: null;
    }

    public static function fetchAll(string $sql, array $params = []): array {
        return self::query($sql, $params)->fetchAll();
    }

    public static function execute(string $sql, array $params = []): bool {
        return self::query($sql, $params)->rowCount() > 0;
    }

    public static function lastInsertId(): string {
        return self::getInstance()->lastInsertId();
    }
}

