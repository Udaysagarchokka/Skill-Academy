<?php
require_once 'config/db.php';
require_once 'includes/session.php';
startSecureSession();
requireLogin();

$pdo  = db();
$user = currentUser();

// Enrolled courses
$enrolled = $pdo->prepare("
    SELECT c.*, cat.name AS category_name, e.enrolled_at
    FROM enrollments e
    JOIN courses c    ON e.course_id = c.id
    LEFT JOIN categories cat ON c.category_id = cat.id
    WHERE e.user_id = ?
    ORDER BY e.enrolled_at DESC
");
$enrolled->execute([$user['id']]);
$enrolled = $enrolled->fetchAll();

// Recommended (not yet enrolled)
$enrolledIds = array_column($enrolled, 'id');
$recommended = $pdo->query("
    SELECT c.*, cat.name AS category_name
    FROM courses c
    LEFT JOIN categories cat ON c.category_id = cat.id
    WHERE c.status = 'published'
    ORDER BY c.students_count DESC
    LIMIT 3
")->fetchAll();
$recommended = array_filter($recommended, fn($c) => !in_array($c['id'], $enrolledIds));

$icons = ['📘','💻','🎨','📊','🐍','📣'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard – SkillAcademy</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar">
  <div class="container">
    <a class="navbar-brand" href="index.php">Skill<span>Academy</span></a>
    <div class="navbar-nav">
      <a href="courses.php">Browse Courses</a>
      <a href="#" class="logout-btn btn btn-outline btn-sm">Sign Out</a>
    </div>
  </div>
</nav>

<div class="dashboard-page">
  <div class="container">

    <!-- Header -->
    <div class="dashboard-header">
      <div>
        <h2>Hello, <?= htmlspecialchars($user['name']) ?> 👋</h2>
        <p>Welcome to your learning dashboard</p>
      </div>
      <div>
        <span style="font-size:13px;color:var(--gray);background:var(--light);padding:4px 12px;border-radius:12px;">
          <?= ucfirst($user['role']) ?>
        </span>
      </div>
    </div>

    <!-- Stats -->
    <div class="stats-row">
      <div class="stat-card">
        <div class="stat-num"><?= count($enrolled) ?></div>
        <div class="stat-lbl">Courses Enrolled</div>
      </div>
      <div class="stat-card">
        <div class="stat-num" style="color:var(--success);">0</div>
        <div class="stat-lbl">Completed</div>
      </div>
      <div class="stat-card">
        <div class="stat-num" style="color:var(--accent);"><?= count($enrolled) ?></div>
        <div class="stat-lbl">In Progress</div>
      </div>
    </div>

    <!-- Enrolled Courses -->
    <div class="section-heading">My Enrolled Courses</div>
    <?php if (empty($enrolled)): ?>
      <div class="alert alert-info">
        You haven't enrolled in any courses yet. <a href="courses.php">Browse courses →</a>
      </div>
    <?php else: ?>
      <div class="enrolled-list mb-3">
        <?php foreach ($enrolled as $i => $c): ?>
        <div class="enrolled-item">
          <div style="display:flex;align-items:center;gap:14px;">
            <span style="font-size:28px;"><?= $icons[$i % count($icons)] ?></span>
            <div>
              <h4><?= htmlspecialchars($c['title']) ?></h4>
              <p><?= htmlspecialchars($c['category_name'] ?? 'General') ?> &nbsp;·&nbsp; <?= ucfirst($c['level']) ?> &nbsp;·&nbsp; Enrolled <?= date('d M Y', strtotime($c['enrolled_at'])) ?></p>
            </div>
          </div>
          <a href="course-detail.php?slug=<?= urlencode($c['slug']) ?>" class="btn btn-outline btn-sm">Continue →</a>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- Recommended -->
    <?php if (!empty($recommended)): ?>
    <div class="section-heading" style="margin-top:24px;">Recommended For You</div>
    <div class="courses-grid">
      <?php foreach (array_values($recommended) as $i => $c): ?>
      <div class="course-card">
        <div class="course-card-img"><?= $icons[$i % count($icons)] ?></div>
        <div class="course-card-body">
          <span class="course-badge <?= $c['level'] ?>"><?= ucfirst($c['level']) ?></span>
          <div class="course-card-title"><?= htmlspecialchars($c['title']) ?></div>
          <div class="course-card-desc"><?= htmlspecialchars($c['description']) ?></div>
          <div class="course-card-meta">
            <span>👤 <?= $c['students_count'] ?> students</span>
            <span class="course-price">Free</span>
          </div>
          <a href="course-detail.php?slug=<?= urlencode($c['slug']) ?>" class="btn btn-primary btn-sm btn-block mt-2">View Course</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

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
