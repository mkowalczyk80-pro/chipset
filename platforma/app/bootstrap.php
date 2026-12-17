<?php
// Platforma konkursowa Chipset: start aplikacji (konfiguracja, baza, sesja).
declare(strict_types=1);

const APP_VERSION = '1.0.0';
define('APP_DIR', __DIR__);
define('ROOT_DIR', dirname(__DIR__));

if (PHP_VERSION_ID < 80000) {
    http_response_code(500);
    exit('Platforma wymaga PHP w wersji 8.0 lub nowszej.');
}

$configFile = ROOT_DIR . '/config.php';
$GLOBALS['config'] = (is_file($configFile) ? require $configFile : []) + [
    // Domyślnie baza SQLite w pliku data/chipset.sqlite (nie wymaga serwera MySQL).
    'db_dsn'        => 'sqlite:' . ROOT_DIR . '/data/chipset.sqlite',
    'db_user'       => null,
    'db_pass'       => null,
    'timezone'      => 'Europe/Warsaw',
    'debug'         => false,
    'upload_max_mb' => 8,
    // Sekundy tolerancji na zapis odpowiedzi po upływie czasu (opóźnienia sieci).
    'grace_seconds' => 20,
    // Wysyłka e-maili funkcją mail() serwera. Wyłączona, dopóki hosting nie potwierdzi, że działa.
    'mail_enabled'  => false,
    'mail_from'     => 'konkurs@tzn.edu.pl',
];

date_default_timezone_set(cfg('timezone'));
mb_internal_encoding('UTF-8');

if (cfg('debug')) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

require APP_DIR . '/lib.php';
require APP_DIR . '/schema.php';
require APP_DIR . '/scoring.php';
require APP_DIR . '/views/_icons.php';

function cfg(string $key)
{
    return $GLOBALS['config'][$key] ?? null;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) {
        return $pdo;
    }
    $dsn = cfg('db_dsn');
    $opts = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    if (str_starts_with($dsn, 'mysql:')) {
        $opts[PDO::MYSQL_ATTR_FOUND_ROWS] = true;
        if (!str_contains($dsn, 'charset=')) {
            $dsn .= ';charset=utf8mb4';
        }
    }
    if (str_starts_with($dsn, 'sqlite:')) {
        $file = substr($dsn, 7);
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0775, true);
        }
    }
    $pdo = new PDO($dsn, cfg('db_user'), cfg('db_pass'), $opts);
    if (db_driver($pdo) === 'sqlite') {
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA journal_mode = WAL');
        $pdo->exec('PRAGMA busy_timeout = 8000');
    }
    schema_ensure($pdo);
    return $pdo;
}

function db_driver(?PDO $pdo = null): string
{
    $pdo = $pdo ?: db();
    return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
}

// Sesja: ciasteczko tylko dla tej aplikacji, niedostępne dla JavaScriptu.
function session_boot(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    $path = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/'), '/') . '/';
    session_name('chipset_sid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => $path,
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', '14400');
    session_start();
}
