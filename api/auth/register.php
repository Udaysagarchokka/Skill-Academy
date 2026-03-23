<?php
// ============================================================
//  api/auth/register.php — New user registration
// ============================================================
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/session.php';

setCORSHeaders();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed.'], 405);
}

// ─── Read & validate input ───────────────────────────────────
$name     = input('name',     'json');
$email    = input('email',    'json');
$password = input('password', 'json');
$role     = input('role',     'json', 'student');

$errors = [];

if (empty($name) || mb_strlen($name) < 2 || mb_strlen($name) > 100) {
    $errors['name'] = 'Name must be between 2 and 100 characters.';
}

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Please enter a valid email address.';
}

if (empty($password) || mb_strlen($password) < 8) {
    $errors['password'] = 'Password must be at least 8 characters.';
} elseif (!preg_match('/[A-Z]/', $password)) {
    $errors['password'] = 'Password must contain at least one uppercase letter.';
} elseif (!preg_match('/[0-9]/', $password)) {
    $errors['password'] = 'Password must contain at least one number.';
}

// Only students and instructors can self-register
if (!in_array($role, ['student', 'instructor'])) {
    $role = 'student';
}

if (!empty($errors)) {
    jsonResponse(['errors' => $errors], 422);
}

// ─── Check for duplicate email ───────────────────────────────
$pdo = db();
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    jsonResponse(['errors' => ['email' => 'This email address is already registered.']], 409);
}

// ─── Create user ─────────────────────────────────────────────
$hash  = password_hash($password, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
$token = generateToken();

$stmt = $pdo->prepare(
    'INSERT INTO users (name, email, password_hash, role, verify_token, is_active, email_verified)
     VALUES (?, ?, ?, ?, ?, 1, 1)'  // email_verified=1 for dev; set 0 + send email in prod
);
$stmt->execute([$name, $email, $hash, $role, $token]);
$userId = (int)$pdo->lastInsertId();

// ─── Auto log-in ─────────────────────────────────────────────
loginUser([
    'id'    => $userId,
    'name'  => $name,
    'email' => $email,
    'role'  => $role,
]);

// ─── Welcome notification ────────────────────────────────────
$pdo->prepare(
    'INSERT INTO notifications (user_id, type, title, body, link)
     VALUES (?, ?, ?, ?, ?)'
)->execute([
    $userId, 'welcome', 'Welcome to SkillAcademy! 🎉',
    'Your account has been created. Browse our courses to start learning.',
    '/courses.php',
]);

jsonResponse([
    'success' => true,
    'message' => 'Account created successfully!',
    'user'    => [
        'id'    => $userId,
        'name'  => $name,
        'email' => $email,
        'role'  => $role,
    ],
    'redirect' => APP_URL . '/dashboard.php',
], 201);
