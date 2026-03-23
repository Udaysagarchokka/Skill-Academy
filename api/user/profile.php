<?php
// ============================================================
//  api/user/profile.php — GET profile | POST update
// ============================================================
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/session.php';

setCORSHeaders();
header('Content-Type: application/json');

$user = requireLogin(true);
$pdo  = db();

// ─── GET — return profile + dashboard stats ──────────────────
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $u = $pdo->prepare(
        'SELECT id, name, email, role, avatar_url, bio, created_at FROM users WHERE id = ?'
    );
    $u->execute([$user['id']]);
    $profile = $u->fetch();

    // Enrolled courses
    $enr = $pdo->prepare("
      SELECT e.progress_pct, e.enrolled_at, e.completed_at, e.status,
             c.title, c.slug, c.thumbnail_url, c.duration_hours, c.lessons_count,
             c.rating_avg, cat.name AS category_name, cat.color AS category_color,
             u.name AS instructor_name
      FROM enrollments e
      JOIN courses c ON c.id = e.course_id
      JOIN categories cat ON cat.id = c.category_id
      JOIN users u ON u.id = c.instructor_id
      WHERE e.user_id = ?
      ORDER BY e.enrolled_at DESC
    ");
    $enr->execute([$user['id']]);
    $enrollments = $enr->fetchAll();

    // Notifications (unread)
    $notif = $pdo->prepare(
        'SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 15'
    );
    $notif->execute([$user['id']]);
    $notifications = $notif->fetchAll();

    // Stats
    $statsStmt = $pdo->prepare("
      SELECT
        COUNT(*) AS total_enrolled,
        SUM(status = 'completed') AS completed,
        SUM(status = 'active') AS in_progress,
        ROUND(AVG(progress_pct)) AS avg_progress
      FROM enrollments WHERE user_id = ?
    ");
    $statsStmt->execute([$user['id']]);
    $stats = $statsStmt->fetch();

    jsonResponse([
        'profile'       => $profile,
        'enrollments'   => $enrollments,
        'notifications' => $notifications,
        'stats'         => $stats,
    ]);
}

// ─── POST — update profile ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = input('name', 'json');
    $bio  = input('bio',  'json', '');

    if (empty($name) || mb_strlen($name) < 2) {
        jsonResponse(['error' => 'Name must be at least 2 characters.'], 422);
    }

    $pdo->prepare('UPDATE users SET name = ?, bio = ? WHERE id = ?')
        ->execute([$name, $bio, $user['id']]);

    $_SESSION['user_name'] = $name;

    jsonResponse(['success' => true, 'message' => 'Profile updated.']);
}

jsonResponse(['error' => 'Method not allowed.'], 405);
