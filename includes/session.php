<?php
// ============================================================
//  includes/session.php — Session management & auth guards
// ============================================================
require_once __DIR__ . '/../config/db.php';

// ─── Start secure session ────────────────────────────────────
function startSecureSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'domain'   => '',
            'secure'   => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_name('SAKADEMY_SESS');
        session_start();
    }
}

// ─── CSRF helpers ────────────────────────────────────────────
function csrfToken(): string {
    startSecureSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = generateToken(CSRF_TOKEN_LEN);
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool {
    startSecureSession();
    return isset($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

// ─── Log user in (sets session) ──────────────────────────────
function loginUser(array $user): void {
    startSecureSession();
    session_regenerate_id(true);
    $_SESSION['user_id']   = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['user_email']= $user['email'];
    $_SESSION['user_role'] = $user['role'];
    $_SESSION['logged_in'] = true;
    $_SESSION['login_at']  = time();
}

// ─── Log user out ────────────────────────────────────────────
function logoutUser(): void {
    startSecureSession();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// ─── Check login ─────────────────────────────────────────────
function isLoggedIn(): bool {
    startSecureSession();
    return !empty($_SESSION['logged_in']) && !empty($_SESSION['user_id']);
}

// ─── Get current user from session ───────────────────────────
function currentUser(): ?array {
    if (!isLoggedIn()) return null;
    return [
        'id'    => $_SESSION['user_id'],
        'name'  => $_SESSION['user_name'],
        'email' => $_SESSION['user_email'],
        'role'  => $_SESSION['user_role'],
    ];
}

// ─── Require login (redirect or JSON error) ──────────────────
function requireLogin(bool $jsonMode = false): array {
    if (!isLoggedIn()) {
        if ($jsonMode) {
            jsonResponse(['error' => 'Unauthenticated. Please log in.'], 401);
        } else {
            header('Location: ' . APP_URL . '/login.php?next=' . urlencode($_SERVER['REQUEST_URI']));
            exit;
        }
    }
    return currentUser();
}

// ─── Require specific role ───────────────────────────────────
function requireRole(string|array $roles, bool $jsonMode = false): array {
    $user = requireLogin($jsonMode);
    $roles = (array)$roles;
    if (!in_array($user['role'], $roles, true)) {
        if ($jsonMode) {
            jsonResponse(['error' => 'Forbidden. Insufficient permissions.'], 403);
        } else {
            header('Location: ' . APP_URL . '/dashboard.php?error=forbidden');
            exit;
        }
    }
    return $user;
}

// ─── Fetch full user record from DB ──────────────────────────
function fetchCurrentUserDB(): ?array {
    if (!isLoggedIn()) return null;
    $stmt = db()->prepare('SELECT id, name, email, role, avatar_url, bio, created_at FROM users WHERE id = ? AND is_active = 1');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}
