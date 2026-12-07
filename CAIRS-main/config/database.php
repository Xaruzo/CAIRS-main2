<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Manila');

if (!defined('BASE_URL')) {
    // Auto-detect the subfolder CAIRS lives in (empty string when it is the site root).
    $cairsDocRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    $cairsAppRoot = realpath(__DIR__ . '/..');
    if ($cairsDocRoot !== '' && $cairsAppRoot !== false) {
        $cairsDocRootReal = realpath($cairsDocRoot);
        if ($cairsDocRootReal !== false) {
            $cairsDoc = rtrim(str_replace('\\', '/', $cairsDocRootReal), '/');
            $cairsApp = str_replace('\\', '/', $cairsAppRoot);
            if (PHP_OS_FAMILY === 'Windows') {
                if (strlen($cairsApp) > strlen($cairsDoc) && strncasecmp($cairsApp, $cairsDoc . '/', strlen($cairsDoc) + 1) === 0) {
                    define('BASE_URL', substr($cairsApp, strlen($cairsDoc)));
                }
            } elseif (str_starts_with($cairsApp, $cairsDoc . '/')) {
                define('BASE_URL', substr($cairsApp, strlen($cairsDoc)));
            }
        }
    }
    if (!defined('BASE_URL')) {
        define('BASE_URL', '');
    }
}

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_NAME', getenv('DB_NAME') ?: 'cairs');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 30 * 24 * 60 * 60,
        'path' => '/',
        'httponly' => true,
        'secure' => $isHttps,
        'samesite' => $isHttps ? 'None' : 'Lax',
    ]);
    session_start();
}

function pdo(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 5,
    ];

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        if ((int) $e->getCode() === 1049 || str_contains($e->getMessage(), '1049')) {
            ensureDatabaseExists();
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } else {
            throw new RuntimeException(
                'CAIRS could not connect to MySQL. Make sure MySQL is running and DB_HOST/DB_USER/DB_PASS are correct. ' . $e->getMessage(),
                0,
                $e
            );
        }
    }

    $pdo->exec("SET time_zone = '+08:00'");
    ensureSchema($pdo);
    return $pdo;
}

function ensureDatabaseExists(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_TIMEOUT => 5,
    ];

    try {
        $server = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, $options);
        $stmt = $server->prepare('SELECT 1 FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?');
        $stmt->execute([DB_NAME]);
        if (!$stmt->fetchColumn()) {
            $name = str_replace('`', '``', DB_NAME);
            $server->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        }
    } catch (PDOException $e) {
        throw new RuntimeException(
            'CAIRS could not connect to MySQL. Make sure MySQL is running in Laragon and that DB_USER/DB_PASS in config/database.php are correct. ' . $e->getMessage(),
            0,
            $e
        );
    }
}

function ensureSchema(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    try {
        $stmt = $pdo->query("SELECT v FROM settings WHERE k = 'schema_version' LIMIT 1");
        $ver = $stmt ? (string) $stmt->fetchColumn() : '';
        if ($ver === '6') {
            return;
        }
    } catch (Throwable $e) {
        // Fresh database: the settings table does not exist yet.
    }

    $sqlFile = __DIR__ . '/../database/cairs.sql';
    if (is_readable($sqlFile)) {
        $sql = (string) file_get_contents($sqlFile);
        $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
        $sql = preg_replace('/\/\*.*?\*\//s', '', $sql) ?? $sql;
        $sql = preg_replace('/^\s*CREATE DATABASE[^;]*;\s*/mi', '', $sql) ?? $sql;
        $sql = preg_replace('/^\s*USE\s+[^;]+;\s*/mi', '', $sql) ?? $sql;

        foreach (splitSqlStatements($sql) as $statement) {
            $pdo->exec($statement);
        }
    }

    try {
        $reportCols = [];
        foreach ($pdo->query('SHOW COLUMNS FROM reports')->fetchAll() as $col) {
            $reportCols[(string) $col['Field']] = true;
        }
        if (!isset($reportCols['location_source'])) {
            $pdo->exec("ALTER TABLE reports ADD COLUMN location_source ENUM('gps', 'map', 'home', 'manual') NULL AFTER longitude");
        }
        if (!isset($reportCols['location_accuracy'])) {
            $pdo->exec('ALTER TABLE reports ADD COLUMN location_accuracy INT UNSIGNED NULL AFTER location_source');
        }
    } catch (Throwable $e) {
    }

    try {
        $pdo->exec("ALTER TABLE users MODIFY COLUMN status ENUM('active', 'inactive', 'deleted') NOT NULL DEFAULT 'active'");
        $delAtCols = $pdo->query("SHOW COLUMNS FROM users LIKE 'deleted_at'")->fetchAll();
        if ($delAtCols) {
            $pdo->exec("UPDATE users SET status = 'deleted' WHERE deleted_at IS NOT NULL");
            $pdo->exec('ALTER TABLE users DROP COLUMN deleted_at');
        }
        $delByCols = $pdo->query("SHOW COLUMNS FROM users LIKE 'deleted_by'")->fetchAll();
        if ($delByCols) {
            $pdo->exec('ALTER TABLE users DROP COLUMN deleted_by');
        }
    } catch (Throwable $e) {
    }

    try {
        $pdo->exec("UPDATE settings SET v = '9.0349' WHERE k = 'map_lat' AND v = '9.0211'");
        $pdo->exec("UPDATE settings SET v = '126.2105' WHERE k = 'map_lng' AND v = '126.2317'");
        $pdo->exec("UPDATE settings SET v = '+63 912 345 6789' WHERE k = 'contact_phone' AND v = '0912-345-6789'");
        $pdo->exec("UPDATE users SET phone = '+63 917 000 0001' WHERE phone = '0900-000-0001'");
        $pdo->exec("UPDATE users SET phone = '+63 917 000 0002' WHERE phone = '0900-000-0002'");
        $pdo->exec("UPDATE users SET phone = '+63 917 000 0003' WHERE phone = '0900-000-0003'");
        $rows = $pdo->query("SELECT id, phone FROM users WHERE phone IS NOT NULL AND phone <> ''")->fetchAll();
        $updPhone = $pdo->prepare('UPDATE users SET phone = ? WHERE id = ?');
        foreach ($rows as $row) {
            $compact = preg_replace('/[\s\-().]+/', '', (string) $row['phone']) ?? '';
            if (preg_match('/^(?:\+?63|0)?(9\d{9}|89[5-8]\d{7})$/', $compact, $m)) {
                $sub = $m[1];
                $formatted = '+63 ' . substr($sub, 0, 3) . ' ' . substr($sub, 3, 3) . ' ' . substr($sub, 6, 4);
                if ($formatted !== $row['phone']) {
                    $updPhone->execute([$formatted, (int) $row['id']]);
                }
            }
        }
    } catch (Throwable $e) {
    }

    ensureDemoAccounts($pdo);
    $stmt = $pdo->prepare('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)');
    $stmt->execute(['schema_version', '6']);
}

function splitSqlStatements(string $sql): array
{
    $statements = [];
    $current = '';
    $quote = '';
    $length = strlen($sql);

    for ($i = 0; $i < $length; $i++) {
        $char = $sql[$i];

        if ($quote !== '') {
            $current .= $char;
            if ($char === '\\' && $i + 1 < $length) {
                $current .= $sql[++$i];
            } elseif ($char === $quote) {
                $quote = '';
            }
            continue;
        }

        if ($char === "'" || $char === '"' || $char === '`') {
            $quote = $char;
            $current .= $char;
            continue;
        }

        if ($char === ';') {
            $statement = trim($current);
            if ($statement !== '') {
                $statements[] = $statement;
            }
            $current = '';
            continue;
        }

        $current .= $char;
    }

    $statement = trim($current);
    if ($statement !== '') {
        $statements[] = $statement;
    }

    return $statements;
}

function ensureDemoAccounts(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    try {
        $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($count === 0) {
            $stmt = $pdo->prepare(
                'INSERT INTO users (full_name, email, password, role, phone, address, status) VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute(['System Admin', 'admin@cairs.local', password_hash('admin123', PASSWORD_BCRYPT), 'admin', '+63 917 000 0001', 'Barangay Victoria Hall, Tago, Surigao del Sur', 'active']);
            $stmt->execute(['Vince Volunteer', 'volunteer@cairs.local', password_hash('volunteer123', PASSWORD_BCRYPT), 'volunteer', '+63 917 000 0002', 'Purok Pinya Outpost, Brgy. Victoria, Tago', 'active']);
            $stmt->execute(['Rita Resident', 'resident@cairs.local', password_hash('resident123', PASSWORD_BCRYPT), 'resident', '+63 917 000 0003', 'Purok Pinya, Brgy. Victoria, Tago, Surigao del Sur', 'active']);
        }
    } catch (Throwable $e) {
        // Ignore if schema has not been imported yet
    }
}
