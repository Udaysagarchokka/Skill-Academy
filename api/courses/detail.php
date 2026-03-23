<?php
// ============================================================
//  api/courses/detail.php — Single course with curriculum
// ============================================================
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/session.php';

setCORSHeaders();
header('Content-Type: application/json');

$slug = input('slug', 'get');
if (empty($slug)) jsonResponse(['error' => 'Course slug required.'], 400);

$pdo = db();

$stmt = $pdo->prepare("
  SELECT c.*,
         u.name       AS instructor_name,
         u.avatar_url AS instructor_avatar,
         u.bio        AS instructor_bio,
         cat.name     AS category_name,
         cat.slug     AS category_slug,
         cat.icon     AS category_icon
  FROM   courses c
  JOIN   users      u   ON u.id   = c.instructor_id
  JOIN   categories cat ON cat.id = c.category_id
  WHERE  c.slug = ? AND c.status = 'published'
");
$stmt->execute([$slug]);
$course = $stmt->fetch();

if (!$course) jsonResponse(['error' => 'Course not found.'], 404);

// Cast
$course['id']             = (int)$course['id'];
$course['price']          = (float)$course['price'];
$course['original_price'] = $course['original_price'] ? (float)$course['original_price'] : null;
$course['duration_hours'] = (float)$course['duration_hours'];
$course['lessons_count']  = (int)$course['lessons_count'];
$course['students_count'] = (int)$course['students_count'];
$course['rating_avg']     = (float)$course['rating_avg'];
$course['certificate']    = (bool)$course['certificate'];
$course['featured']       = (bool)$course['featured'];

// Curriculum
$sections = $pdo->prepare("SELECT * FROM course_sections WHERE course_id = ? ORDER BY sort_order");
$sections->execute([$course['id']]);
$curriculum = [];
foreach ($sections->fetchAll() as $section) {
    $ls = $pdo->prepare(
        "SELECT id, title, type, duration_sec, is_free, sort_order FROM lessons
         WHERE section_id = ? ORDER BY sort_order"
    );
    $ls->execute([$section['id']]);
    $curriculum[] = ['section' => $section, 'lessons' => $ls->fetchAll()];
}

// Reviews
$revStmt = $pdo->prepare("
  SELECT r.rating, r.title, r.body, r.created_at, r.is_verified, r.helpful,
         u.name AS reviewer_name, u.avatar_url AS reviewer_avatar
  FROM reviews r JOIN users u ON u.id = r.user_id
  WHERE r.course_id = ?
  ORDER BY r.helpful DESC, r.created_at DESC LIMIT 10
");
$revStmt->execute([$course['id']]);

// Enrollment status for logged-in user
$enrolled = false;
$progress = 0;
if (isLoggedIn()) {
    $enrStmt = $pdo->prepare(
        'SELECT status, progress_pct FROM enrollments WHERE user_id = ? AND course_id = ?'
    );
    $enrStmt->execute([$_SESSION['user_id'], $course['id']]);
    $enr = $enrStmt->fetch();
    if ($enr) {
        $enrolled = true;
        $progress = (int)$enr['progress_pct'];
    }
}

jsonResponse([
    'course'     => $course,
    'curriculum' => $curriculum,
    'reviews'    => $revStmt->fetchAll(),
    'enrolled'   => $enrolled,
    'progress'   => $progress,
]);
