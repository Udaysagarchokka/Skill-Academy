<?php
// ============================================================
//  config/db.php — Database connection & global helpers
// ============================================================

define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'skillacademy');
define('DB_USER', 'root');          // Change for production
define('DB_PASS', '');              // Change for production
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME',    'SkillAcademy');
define('APP_URL',     'http://localhost/skillacademy');
define('APP_VERSION', '1.0.0');
define('APP_ENV',     'development'); // 'production' in prod

// Session & security
define('SESSION_LIFETIME', 3600 * 24 * 7);  // 7 days
define('BCRYPT_COST',      12);
define('CSRF_TOKEN_LEN',   32);

// ─── Singleton PDO connection ─────────────────────────────────
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
        );
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::MYSQL_ATTR_FOUND_ROWS   => true,
            ]);
        } catch (PDOException $e) {
            if (APP_ENV === 'development') {
                die(json_encode(['error' => 'DB connection failed: ' . $e->getMessage()]));
            }
            die(json_encode(['error' => 'Service temporarily unavailable.']));
        }
    }
    return $pdo;
}

// ─── JSON response helper ────────────────────────────────────
function jsonResponse(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

// ─── Input sanitiser ─────────────────────────────────────────
function input(string $key, string $from = 'post', $default = null) {
    if ($from === 'post') {
        $raw = $_POST[$key] ?? $default;
    } elseif ($from === 'get') {
        $raw = $_GET[$key] ?? $default;
    } elseif ($from === 'json') {
        static $body = null;
        if ($body === null) {
            $body = json_decode(file_get_contents('php://input'), true) ?? [];
        }
        $raw = $body[$key] ?? $default;
    } else {
        $raw = $default;
    }
    return is_string($raw) ? trim($raw) : $raw;
}

// ─── CORS headers (development) ─────────────────────────────
function setCORSHeaders(): void {
    header('Access-Control-Allow-Origin: ' . APP_URL);
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-Requested-With, X-CSRF-Token');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

// ─── Slug generator ──────────────────────────────────────────
function makeSlug(string $text): string {
    $text = mb_strtolower($text, 'UTF-8');
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', trim($text));
    return $text;
}

// ─── Token generator ─────────────────────────────────────────
function generateToken(int $bytes = 32): string {
    return bin2hex(random_bytes($bytes));
}
