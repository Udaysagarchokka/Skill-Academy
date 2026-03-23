<?php
// ============================================================
//  api/courses/enroll.php — Free/paid enrollment
// ============================================================
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/session.php';

setCORSHeaders();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['error' => 'Method not allowed.'], 405);
}

$user = requireLogin(true);
$pdo  = db();

$courseId  = (int)input('course_id', 'json');
if (!$courseId) jsonResponse(['error' => 'course_id required.'], 400);

// Fetch course
$stmt = $pdo->prepare("SELECT id, title, price, status FROM courses WHERE id = ?");
$stmt->execute([$courseId]);
$course = $stmt->fetch();
if (!$course || $course['status'] !== 'published') {
    jsonResponse(['error' => 'Course not found.'], 404);
}

// Already enrolled?
$chk = $pdo->prepare("SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?");
$chk->execute([$user['id'], $courseId]);
if ($chk->fetch()) {
    jsonResponse(['error' => 'You are already enrolled in this course.'], 409);
}

// For paid courses in production integrate a payment gateway here.
// For now accept any enrolment and store amount_paid.
$amountPaid = (float)$course['price'];

$ins = $pdo->prepare(
    "INSERT INTO enrollments (user_id, course_id, amount_paid, status, progress_pct)
     VALUES (?, ?, ?, 'active', 0)"
);
$ins->execute([$user['id'], $courseId, $amountPaid]);

// Increment student count
$pdo->prepare("UPDATE courses SET students_count = students_count + 1 WHERE id = ?")->execute([$courseId]);

// Notification
$pdo->prepare(
    "INSERT INTO notifications (user_id, type, title, body, link)
     VALUES (?, 'enrollment', ?, ?, ?)"
)->execute([
    $user['id'],
    "You're enrolled in \"{$course['title']}\"!",
    'Start learning today and earn your certificate.',
    "/course-detail.php?slug=" . $courseId,
]);

jsonResponse([
    'success' => true,
    'message' => "Successfully enrolled in \"{$course['title']}\"!",
    'redirect' => APP_URL . '/dashboard.php',
]);
