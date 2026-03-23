<?php
require_once 'config/db.php';
require_once 'includes/session.php';
startSecureSession();

$pdo  = db();
$slug = $_GET['slug'] ?? '';

if (!$slug) { header('Location: courses.php'); exit; }

$stmt = $pdo->prepare("
    SELECT c.*, cat.name AS category_name, u.name AS instructor_name, u.bio AS instructor_bio
    FROM courses c
    LEFT JOIN categories cat ON c.category_id = cat.id
    LEFT JOIN users u ON c.instructor_id = u.id
    WHERE c.slug = ? AND c.status = 'published'
");
$stmt->execute([$slug]);
$course = $stmt->fetch();
if (!$course) { header('Location: courses.php'); exit; }

// Check enrollment
$enrolled = false;
if (isLoggedIn()) {
    $user = currentUser();
    $chk  = $pdo->prepare("SELECT id FROM enrollments WHERE user_id=? AND course_id=?");
    $chk->execute([$user['id'], $course['id']]);
    $enrolled = (bool)$chk->fetch();
}

// Reviews
$reviews = $pdo->prepare("
    SELECT r.*, u.name AS reviewer
    FROM reviews r
    JOIN users u ON r.user_id = u.id
    WHERE r.course_id = ?
    ORDER BY r.created_at DESC
");
$reviews->execute([$course['id']]);
$reviews = $reviews->fetchAll();
$avgRating = $reviews ? array_sum(array_column($reviews,'rating')) / count($reviews) : 0;

$icons = ['📘','💻','🎨','📊','🐍','📣'];
$courseIdx = ($course['id'] - 1) % count($icons);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($course['title']) ?> – SkillAcademy</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar">
  <div class="container">
    <a class="navbar-brand" href="index.php">Skill<span>Academy</span></a>
    <div class="navbar-nav">
      <a href="courses.php">Courses</a>
      <?php if (isLoggedIn()): ?>
        <a href="dashboard.php">Dashboard</a>
        <a href="#" class="logout-btn btn btn-outline btn-sm">Sign Out</a>
      <?php else: ?>
        <a href="login.php" class="hide-mobile">Sign In</a>
        <a href="register.php" class="btn btn-primary btn-sm">Get Started</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<div class="course-detail-page">
  <div class="container">

    <!-- Breadcrumb -->
    <p style="font-size:13px;color:var(--gray);margin-bottom:16px;">
      <a href="index.php">Home</a> › <a href="courses.php">Courses</a> › <?= htmlspecialchars($course['title']) ?>
    </p>

    <!-- Hero -->
    <div class="course-hero">
      <span style="font-size:36px;"><?= $icons[$courseIdx] ?></span>
      <h1><?= htmlspecialchars($course['title']) ?></h1>
      <p><?= htmlspecialchars($course['description']) ?></p>
      <div class="course-hero-meta">
        <span>📚 <?= htmlspecialchars($course['category_name'] ?? 'General') ?></span>
        <span>🎯 <?= ucfirst($course['level']) ?></span>
        <span>👤 <?= $course['students_count'] ?> students</span>
        <?php if ($avgRating > 0): ?>
        <span>⭐ <?= number_format($avgRating, 1) ?> / 5</span>
        <?php endif; ?>
      </div>
    </div>

    <div class="course-detail-grid">

      <!-- Main content -->
      <div>
        <!-- About -->
        <div class="info-card">
          <h3>About This Course</h3>
          <p style="font-size:14px;color:var(--gray);line-height:1.7;"><?= htmlspecialchars($course['description']) ?> This course is designed to give you practical, hands-on knowledge in <?= htmlspecialchars($course['category_name'] ?? 'this subject') ?>. Whether you're a complete beginner or looking to solidify your fundamentals, this course will guide you step by step.</p>
        </div>

        <!-- Course Info -->
        <div class="info-card">
          <h3>Course Details</h3>
          <div class="info-row"><span>Instructor</span><span><?= htmlspecialchars($course['instructor_name']) ?></span></div>
          <div class="info-row"><span>Level</span><span><?= ucfirst($course['level']) ?></span></div>
          <div class="info-row"><span>Category</span><span><?= htmlspecialchars($course['category_name'] ?? '—') ?></span></div>
          <div class="info-row"><span>Students Enrolled</span><span><?= $course['students_count'] ?></span></div>
          <div class="info-row"><span>Price</span><span><?= $course['price'] > 0 ? '₹'.number_format($course['price'],2) : 'Free' ?></span></div>
        </div>

        <!-- Instructor -->
        <div class="info-card">
          <h3>About the Instructor</h3>
          <p style="font-size:14px;"><strong><?= htmlspecialchars($course['instructor_name']) ?></strong></p>
          <p style="font-size:13px;color:var(--gray);margin-top:4px;"><?= htmlspecialchars($course['instructor_bio'] ?? 'An experienced instructor passionate about teaching and sharing knowledge.') ?></p>
        </div>

        <!-- Reviews -->
        <div class="info-card">
          <h3>Student Reviews <?php if ($reviews): ?><span style="font-size:14px;color:var(--gray);font-weight:400;">(<?= count($reviews) ?>)</span><?php endif; ?></h3>
          <?php if (empty($reviews)): ?>
            <p style="font-size:13px;color:var(--gray);">No reviews yet. Be the first to review after enrolling.</p>
          <?php else: ?>
            <?php foreach ($reviews as $r): ?>
            <div class="review-item">
              <div class="reviewer"><?= htmlspecialchars($r['reviewer']) ?></div>
              <div class="rating"><?= str_repeat('★', $r['rating']) . str_repeat('☆', 5 - $r['rating']) ?></div>
              <?php if ($r['comment']): ?>
              <div class="comment"><?= htmlspecialchars($r['comment']) ?></div>
              <?php endif; ?>
            </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>

      <!-- Sidebar -->
      <div>
        <div class="enroll-card">
          <div class="price"><?= $course['price'] > 0 ? '₹'.number_format($course['price'],2) : 'Free' ?></div>
          <?php if ($enrolled): ?>
            <div class="alert alert-success" style="text-align:center;">✓ You are enrolled!</div>
            <a href="dashboard.php" class="btn btn-success btn-block">Go to Dashboard</a>
          <?php else: ?>
            <button id="enroll-btn" class="btn btn-primary btn-block" onclick="enrollCourse(<?= $course['id'] ?>)">
              Enroll Now – Free
            </button>
            <?php if (!isLoggedIn()): ?>
            <p style="font-size:12px;color:var(--gray);margin-top:8px;text-align:center;">
              <a href="login.php">Sign in</a> to enroll
            </p>
            <?php endif; ?>
          <?php endif; ?>

          <div style="margin-top:16px;font-size:13px;color:var(--gray);">
            <div style="padding:5px 0;border-bottom:1px solid var(--border);">✓ Full course access</div>
            <div style="padding:5px 0;border-bottom:1px solid var(--border);">✓ Progress tracked on dashboard</div>
            <div style="padding:5px 0;">✓ No payment required</div>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

<footer>
  <div class="container">
    <p>© 2026 SkillAcademy &nbsp;|&nbsp; Full Stack Application Development – Milestone 1</p>
  </div>
</footer>

<script src="assets/js/app.js"></script>
</body>
</html>
