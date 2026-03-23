<?php
// ============================================================
//  api/auth/logout.php
// ============================================================
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/session.php';

logoutUser();

// Support both AJAX and direct navigation
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) &&
    strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
    jsonResponse(['success' => true, 'redirect' => APP_URL . '/login.php']);
}

header('Location: ' . APP_URL . '/login.php?msg=logged_out');
exit;
