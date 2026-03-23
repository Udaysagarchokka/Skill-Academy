<?php
require_once 'config/db.php';
require_once 'includes/session.php';
startSecureSession();

$pdo = db();

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

$courses = $pdo->query("
    SELECT c.*, cat.name AS category_name, cat.slug AS category_slug, u.name AS instructor_name
    FROM courses c
    LEFT JOIN categories cat ON c.category_id = cat.id
    LEFT JOIN users u ON c.instructor_id = u.id
    WHERE c.status = 'published'
    ORDER BY c.students_count DESC
")->fetchAll();

$logged_in = isLoggedIn();
$icons = ['📘','💻','🎨','📊','🐍','📣','🧮','🌐'];
$catSlugs = array_column($categories, 'slug');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Courses – SkillAcademy</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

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

<div class="courses-page">
  <div class="container">

    <div class="courses-top">
      <div>
        <h1 style="font-size:22px;">All Courses</h1>
        <p style="font-size:14px;color:var(--gray);"><?= count($courses) ?> courses available</p>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <div class="search-bar">
          <input type="text" id="search-input" placeholder="Search courses…">
          <button class="btn btn-primary btn-sm" onclick="return false">🔍</button>
        </div>
        <select id="level-filter" class="filter-select">
          <option value="">All Levels</option>
          <option value="beginner">Beginner</option>
          <option value="intermediate">Intermediate</option>
          <option value="advanced">Advanced</option>
        </select>
        <select id="cat-filter" class="filter-select">
          <option value="">All Categories</option>
          <?php foreach ($categories as $cat): ?>
          <option value="<?= htmlspecialchars($cat['slug']) ?>"><?= htmlspecialchars($cat['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <!-- Category pills -->
    <div class="category-pills mb-2">
      <a href="#" onclick="resetFilters();return false;" class="active" id="pill-all">All</a>
      <?php foreach ($categories as $cat): ?>
      <a href="#" onclick="filterByCategory('<?= $cat['slug'] ?>');return false;" id="pill-<?= $cat['slug'] ?>">
        <?= htmlspecialchars($cat['name']) ?>
      </a>
      <?php endforeach; ?>
    </div>

    <div class="courses-grid" id="courses-grid">
      <?php foreach ($courses as $i => $c): ?>
      <div class="course-card"
           data-title="<?= strtolower(htmlspecialchars($c['title'])) ?>"
           data-level="<?= $c['level'] ?>"
           data-cat="<?= htmlspecialchars($c['category_slug'] ?? '') ?>">
        <div class="course-card-img"><?= $icons[$i % count($icons)] ?></div>
        <div class="course-card-body">
          <span class="course-badge <?= $c['level'] ?>"><?= ucfirst($c['level']) ?></span>
          <?php if ($c['category_name']): ?>
          <span class="course-badge" style="background:#f0fdf4;color:#166534;margin-left:4px;"><?= htmlspecialchars($c['category_name']) ?></span>
          <?php endif; ?>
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

    <p id="no-results" style="display:none;text-align:center;padding:40px;color:var(--gray);">
      No courses match your filters. <a href="#" onclick="resetFilters();return false;">Clear filters</a>
    </p>

  </div>
</div>

<footer>
  <div class="container">
    <p>© 2026 SkillAcademy &nbsp;|&nbsp; Full Stack Application Development – Milestone 1</p>
  </div>
</footer>

<script src="assets/js/app.js"></script>
<script>
// Pre-select category from URL
const urlCat = new URLSearchParams(location.search).get('category');
if (urlCat) filterByCategory(urlCat);

function filterByCategory(slug) {
  const cf = document.getElementById('cat-filter');
  if (cf) { cf.value = slug; cf.dispatchEvent(new Event('change')); }
  document.querySelectorAll('.category-pills a').forEach(a => a.classList.remove('active'));
  const pill = document.getElementById('pill-' + slug);
  if (pill) pill.classList.add('active');
}
function resetFilters() {
  ['search-input','level-filter','cat-filter'].forEach(id => {
    const el = document.getElementById(id);
    if (el) { el.value = ''; el.dispatchEvent(new Event(el.tagName === 'INPUT' ? 'input' : 'change')); }
  });
  document.querySelectorAll('.category-pills a').forEach(a => a.classList.remove('active'));
  document.getElementById('pill-all').classList.add('active');
}

// Show "no results" message
const grid = document.getElementById('courses-grid');
const noRes = document.getElementById('no-results');
const observer = new MutationObserver(() => {
  const visible = Array.from(grid.querySelectorAll('.course-card')).filter(c => c.style.display !== 'none');
  noRes.style.display = visible.length === 0 ? 'block' : 'none';
});
observer.observe(grid, { attributes: true, subtree: true });
</script>
</body>
</html>
