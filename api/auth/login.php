<?php
// ============================================================
//  api/auth/login.php — Secure login with rate-limiting
// ============================================================
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/session.php';

setCORSHeaders();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed.'], 405);
}

// ─── Simple in-session rate limit ────────────────────────────
startSecureSession();
$attempts  = $_SESSION['login_attempts'] ?? 0;
$lockUntil = $_SESSION['login_lock_until'] ?? 0;

if ($lockUntil > time()) {
    $wait = ceil(($lockUntil - time()) / 60);
    jsonResponse(['error' => "Too many failed attempts. Try again in {$wait} minute(s)."], 429);
}

// ─── Read input ──────────────────────────────────────────────
$email    = input('email',    'json');
$password = input('password', 'json');

if (empty($email) || empty($password)) {
    jsonResponse(['error' => 'Email and password are required.'], 422);
}

// ─── Fetch user ──────────────────────────────────────────────
$pdo  = db();
$stmt = $pdo->prepare(
    'SELECT id, name, email, password_hash, role, is_active, email_verified
     FROM users WHERE email = ?'
);
$stmt->execute([$email]);
$user = $stmt->fetch();

// ─── Verify credentials ──────────────────────────────────────
$valid = $user && password_verify($password, $user['password_hash']);

if (!$valid) {
    $attempts++;
    $_SESSION['login_attempts'] = $attempts;
    if ($attempts >= 5) {
        $_SESSION['login_lock_until'] = time() + 15 * 60; // 15 min lock
        $_SESSION['login_attempts']   = 0;
        jsonResponse(['error' => 'Too many failed attempts. Account locked for 15 minutes.'], 429);
    }
    jsonResponse(['error' => 'Invalid email or password.'], 401);
}

// ─── Account checks ──────────────────────────────────────────
if (!$user['is_active']) {
    jsonResponse(['error' => 'Your account has been suspended. Contact support.'], 403);
}

// ─── Success — clear attempts, log in ────────────────────────
unset($_SESSION['login_attempts'], $_SESSION['login_lock_until']);

// Rehash if needed
if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT, ['cost' => BCRYPT_COST])) {
    $newHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$newHash, $user['id']]);
}

loginUser($user);

jsonResponse([
    'success'  => true,
    'message'  => 'Login successful!',
    'user'     => [
        'id'    => $user['id'],
        'name'  => $user['name'],
        'email' => $user['email'],
        'role'  => $user['role'],
    ],
    'redirect' => APP_URL . '/dashboard.php',
]);
