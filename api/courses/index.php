<?php
// ============================================================
//  api/courses/index.php — Browse & search courses
// ============================================================
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/session.php';

setCORSHeaders();
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(['error' => 'Method not allowed.'], 405);
}

$pdo = db();

// ─── Query params ────────────────────────────────────────────
$search    = input('q',          'get', '');
$category  = input('category',   'get', '');
$level     = input('level',      'get', '');
$sort      = input('sort',       'get', 'popular');
$page      = max(1, (int)input('page', 'get', 1));
$perPage   = min(24, max(6, (int)input('per_page', 'get', 9)));
$offset    = ($page - 1) * $perPage;
$featured  = input('featured',   'get', '');
$minPrice  = input('min_price',  'get', null);
$maxPrice  = input('max_price',  'get', null);

// ─── Build query ─────────────────────────────────────────────
$where  = ["c.status = 'published'"];
$params = [];

if ($search !== '') {
    $where[]  = 'MATCH(c.title, c.short_desc, c.description) AGAINST(? IN BOOLEAN MODE)';
    $params[] = $search . '*';
}

if ($category !== '') {
    $where[]  = 'cat.slug = ?';
    $params[] = $category;
}

if (in_array($level, ['beginner','intermediate','advanced','all-levels'])) {
    $where[]  = 'c.level = ?';
    $params[] = $level;
}

if ($featured === '1') {
    $where[] = 'c.featured = 1';
}

if ($minPrice !== null && is_numeric($minPrice)) {
    $where[]  = 'c.price >= ?';
    $params[] = (float)$minPrice;
}

if ($maxPrice !== null && is_numeric($maxPrice)) {
    $where[]  = 'c.price <= ?';
    $params[] = (float)$maxPrice;
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Sort
$orderMap = [
    'popular'   => 'c.students_count DESC',
    'rating'    => 'c.rating_avg DESC, c.rating_count DESC',
    'newest'    => 'c.published_at DESC',
    'price_asc' => 'c.price ASC',
    'price_desc'=> 'c.price DESC',
];
$orderSQL = 'ORDER BY ' . ($orderMap[$sort] ?? $orderMap['popular']);

// ─── Total count ─────────────────────────────────────────────
$countSQL = "SELECT COUNT(*) FROM courses c
             JOIN categories cat ON cat.id = c.category_id
             $whereSQL";
$cStmt = $pdo->prepare($countSQL);
$cStmt->execute($params);
$total = (int)$cStmt->fetchColumn();

// ─── Paginated results ───────────────────────────────────────
$sql = "
  SELECT c.id, c.title, c.slug, c.short_desc, c.thumbnail_url,
         c.price, c.original_price, c.level, c.duration_hours,
         c.lessons_count, c.students_count, c.rating_avg,
         c.rating_count, c.certificate, c.featured,
         u.name AS instructor_name, u.avatar_url AS instructor_avatar,
         cat.name AS category_name, cat.slug AS category_slug,
         cat.icon AS category_icon, cat.color AS category_color
  FROM courses c
  JOIN users      u   ON u.id   = c.instructor_id
  JOIN categories cat ON cat.id = c.category_id
  $whereSQL $orderSQL
  LIMIT ? OFFSET ?
";

$stmt = $pdo->prepare($sql);
$stmt->execute([...$params, $perPage, $offset]);
$courses = $stmt->fetchAll();

// ─── Cast numeric fields ─────────────────────────────────────
foreach ($courses as &$c) {
    $c['id']             = (int)$c['id'];
    $c['price']          = (float)$c['price'];
    $c['original_price'] = $c['original_price'] ? (float)$c['original_price'] : null;
    $c['duration_hours'] = (float)$c['duration_hours'];
    $c['lessons_count']  = (int)$c['lessons_count'];
    $c['students_count'] = (int)$c['students_count'];
    $c['rating_avg']     = (float)$c['rating_avg'];
    $c['rating_count']   = (int)$c['rating_count'];
    $c['certificate']    = (bool)$c['certificate'];
    $c['featured']       = (bool)$c['featured'];
}
unset($c);

// ─── Load categories for sidebar ─────────────────────────────
$cats = $pdo->query(
    'SELECT id, name, slug, icon, color,
            (SELECT COUNT(*) FROM courses WHERE category_id = categories.id AND status = "published") AS course_count
     FROM categories ORDER BY sort_order'
)->fetchAll();

jsonResponse([
    'courses'    => $courses,
    'categories' => $cats,
    'pagination' => [
        'total'    => $total,
        'page'     => $page,
        'per_page' => $perPage,
        'pages'    => (int)ceil($total / $perPage),
    ],
]);
