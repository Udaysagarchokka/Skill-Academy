<?php
require_once 'config/db.php';
require_once 'includes/session.php';
startSecureSession();

$pdo = db();

// Fetch featured courses
$courses = $pdo->query("
    SELECT c.*, cat.name AS category_name, u.name AS instructor_name
    FROM courses c
    LEFT JOIN categories cat ON c.category_id = cat.id
    LEFT JOIN users u ON c.instructor_id = u.id
    WHERE c.status = 'published'
    ORDER BY c.students_count DESC
    LIMIT 6
")->fetchAll();

// Fetch categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$logged_in = isLoggedIn();
$user      = $logged_in ? currentUser() : null;

$icons = ['📘','💻','🎨','📊','🐍','📣','🧮','🌐'];
$catIcons = ['web-development'=>'💻','data-science'=>'📊','design'=>'🎨','business'=>'📋','programming'=>'🐍','marketing'=>'📣'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>SkillAcademy – Learn New Skills Online</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<!-- Navbar -->
<nav class="navbar">
  <div class="container">
    <a class="navbar-brand" href="index.php">Skill<span>Academy</span></a>
    <div class="navbar-nav">
      <a href="courses.php">Courses</a>
      <?php if ($logged_in): ?>
        <a href="dashboard.php">Dashboard</a>
        <a href="#" class="logout-btn btn btn-outline btn-sm">Sign Out</a>
      <?php else: ?>
        <a href="login.php" class="hide-mobile">Sign In</a>
        <a href="register.php" class="btn btn-primary btn-sm">Get Started</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<!-- Hero -->
<section class="hero">
  <div class="container">
    <h1>Learn Skills That Matter</h1>
    <p>Discover expert-led courses in web development, data science, design, and more — all free to get started.</p>
    <div class="hero-btns">
      <a href="courses.php" class="btn btn-white">Browse Courses</a>
      <?php if (!$logged_in): ?>
      <a href="register.php" class="btn btn-outline-white">Join Free</a>
      <?php endif; ?>
    </div>
    <div class="hero-stats">
      <div class="stat"><div class="stat-num">6+</div><div class="stat-lbl">Courses</div></div>
      <div class="stat"><div class="stat-num">3</div><div class="stat-lbl">Instructors</div></div>
      <div class="stat"><div class="stat-num">177+</div><div class="stat-lbl">Students</div></div>
    </div>
  </div>
</section>

<!-- Categories -->
<section class="section" style="background:#fff; padding-bottom:20px;">
  <div class="container">
    <h2 class="section-title">Browse Categories</h2>
    <p class="section-sub">Find courses in your area of interest</p>
    <div class="category-pills">
      <a href="courses.php">All</a>
      <?php foreach ($categories as $cat): ?>
      <a href="courses.php?category=<?= htmlspecialchars($cat['slug']) ?>">
        <?= $catIcons[$cat['slug']] ?? '📚' ?> <?= htmlspecialchars($cat['name']) ?>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Featured Courses -->
<section class="section">
  <div class="container">
    <h2 class="section-title">Featured Courses</h2>
    <p class="section-sub">Start learning with our most popular courses</p>
    <div class="courses-grid">
      <?php foreach ($courses as $i => $c): ?>
      <div class="course-card">
        <div class="course-card-img"><?= $icons[$i % count($icons)] ?></div>
        <div class="course-card-body">
          <span class="course-badge <?= $c['level'] ?>"><?= ucfirst($c['level']) ?></span>
          <div class="course-card-title"><?= htmlspecialchars($c['title']) ?></div>
          <div class="course-card-desc"><?= htmlspecialchars($c['description']) ?></div>
          <div class="course-card-meta">
            <span>👤 <?= $c['students_count'] ?> students</span>
            <span class="course-price"><?= $c['price'] > 0 ? '₹'.number_format($c['price'],2) : 'Free' ?></span>
          </div>
          <a href="course-detail.php?slug=<?= urlencode($c['slug']) ?>" class="btn btn-primary btn-sm btn-block mt-2">View Course</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-3">
      <a href="courses.php" class="btn btn-outline">View All Courses →</a>
    </div>
  </div>
</section>

<!-- Why SkillAcademy -->
<section class="section" style="background:#fff;">
  <div class="container">
    <h2 class="section-title text-center">Why SkillAcademy?</h2>
    <p class="section-sub text-center">Everything you need to grow your skills</p>
    <div class="features-grid">
      <div class="feature-card">
        <div class="feature-icon">🎓</div>
        <h3>Expert Instructors</h3>
        <p>Learn from experienced professionals who know their subject inside out.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">📱</div>
        <h3>Learn Anywhere</h3>
        <p>Access courses from any device — desktop, tablet, or mobile.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">🆓</div>
        <h3>Free to Start</h3>
        <p>All courses are free to enroll — no credit card required.</p>
      </div>
      <div class="feature-card">
        <div class="feature-icon">📈</div>
        <h3>Track Progress</h3>
        <p>See your enrolled courses and progress from your personal dashboard.</p>
      </div>
    </div>
  </div>
</section>

<!-- Footer -->
<footer>
  <div class="container">
    <p><strong>SkillAcademy</strong> &mdash; Online Skill Learning Marketplace</p>
    <p style="margin-top:6px;">Full Stack Application Development &nbsp;|&nbsp; Milestone Project 1</p>
  </div>
</footer>

<script src="assets/js/app.js"></script>
</body>
</html>
