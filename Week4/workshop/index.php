<?php
require __DIR__ . '/connect.php';
require __DIR__ . '/functions.php';

try {
    ensureDatabaseSchema($pdo);
} catch (PDOException $e) {
    error_log($e->getMessage());
    exit('Something went wrong. Please try again.');
}

$levels = getLevels($pdo);

$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 10;

$where = [];
$params = [];
if ($search !== '') {
    $where[] = 'c.title LIKE :search';
    $params['search'] = '%' . $search . '%';
}
if ($filter !== '') {
    $where[] = 'l.level_name = :filter';
    $params['filter'] = $filter;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$fromSql = ' FROM courses AS c INNER JOIN levels AS l ON c.level_id = l.level_id';

$count = $pdo->prepare('SELECT COUNT(*)' . $fromSql . $whereSql);
$count->execute($params);
$totalRecords = (int) $count->fetchColumn();
$totalPages = max(1, (int) ceil($totalRecords / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$sql = 'SELECT c.course_id, c.title, c.description, c.image, c.alt, c.duration_weeks, l.level_name'
     . $fromSql . $whereSql
     . ' ORDER BY c.course_id DESC LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}
$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$courses = $stmt->fetchAll();

$courseSummaries = array_map(function ($course) {
    return $course['title'] . ' (' . formatDuration((int) $course['duration_weeks']) . ')';
}, $courses);
$totalWeeks = array_reduce($courses, function ($total, $course) {
    return $total + (int) $course['duration_weeks'];
}, 0);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>KIWI LEARN | Student Learning Resource Platform</title>
  <link rel="stylesheet" href="styles.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>

  <header class="site-header">
    <div class="header-inner container">
      <div class="brand">
        <a href="index.php" class="brand-link">
          <div class="brand-avatar">
            <img src="images/logo.png" alt="KIWI LEARN Logo" class="brand-logo-img">
          </div>
          <span class="brand-name">KIWI LEARN</span>
        </a>
      </div>
      <nav class="main-nav">
        <ul class="nav-list">
          <li class="nav-item"><a href="#courses" class="nav-link">Courses</a></li>
          <li class="nav-item"><a href="#overview" class="nav-link">Overview</a></li>
          <li class="nav-item"><a href="add.php" class="nav-link nav-cta">Add Course</a></li>
        </ul>
      </nav>
    </div>
  </header>

  <main class="container main-content page-main">

    <section class="content-section" id="courses">
      <div class="section-header">
        <div>
          <h2 class="section-title">Featured Academic Modules</h2>
          <p class="section-desc">Comprehensive curriculum developed by department faculty.</p>
        </div>
        <a href="add.php" class="btn btn-primary">Add Course</a>
      </div>

      <form method="get" action="index.php" class="filter-bar">
        <input
          type="search"
          name="q"
          class="form-control filter-search"
          placeholder="Search courses..."
          value="<?= e($search) ?>"
        >
        <select name="filter" class="form-control filter-select" aria-label="Filter by difficulty level">
          <option value="">All Levels</option>
          <?php foreach ($levels as $lvl): ?>
            <option
              value="<?= e($lvl['level_name']) ?>"
              <?= $filter === $lvl['level_name'] ? 'selected' : '' ?>
            >
              <?= e($lvl['level_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary">Search</button>
        <a href="index.php" class="btn btn-secondary">Reset</a>
      </form>

      <?php if (!$courses): ?>
        <p class="empty-state">No records found.</p>
      <?php else: ?>
        <div class="course-grid">
          <?php foreach ($courses as $course): ?>
            <article class="course-card">
              <?php if (!empty($course['image'])): ?>
                <img
                  src="<?= e(getCourseImageSrc($course['image'])) ?>"
                  alt="<?= e($course['alt'] ?? '') ?>"
                  class="course-image"
                >
              <?php endif; ?>
              <div class="course-body">
                <div class="tag-group">
                  <span class="tag"><?= e(formatDuration((int) $course['duration_weeks'])) ?></span>
                </div>
                <h3 class="course-title"><?= e($course['title']) ?></h3>
                <p class="course-excerpt"><?= e($course['description'] ?? '') ?></p>
                <div class="course-footer">
                  <span class="difficulty-indicator">Level: <?= e($course['level_name']) ?></span>
                  <div class="card-actions">
                    <a href="edit.php?id=<?= (int) $course['course_id'] ?>" class="btn btn-small">Edit</a>
                    <a href="delete.php?id=<?= (int) $course['course_id'] ?>" class="btn btn-small btn-danger-outline">Delete</a>
                  </div>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>

      <nav class="pagination" aria-label="Course pages">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
          <?php
            $linkParams = ['page' => $i];
            if ($search !== '') {
                $linkParams['q'] = $search;
            }
            if ($filter !== '') {
                $linkParams['filter'] = $filter;
            }
            $url = 'index.php?' . http_build_query($linkParams);
          ?>
          <a
            href="<?= e($url) ?>"
            class="page-link <?= $i === $page ? 'active' : '' ?>"
          ><?= $i ?></a>
        <?php endfor; ?>
      </nav>
    </section>

    <section class="content-section" id="overview">
      <div class="section-header">
        <div>
          <h2 class="section-title">Course at a Glance</h2>
          <p class="section-desc">Summary of displayed course lengths and total study time.</p>
        </div>
      </div>

      <?php if (!$courseSummaries): ?>
        <p class="empty-state">No records found.</p>
      <?php else: ?>
        <ul class="course-summary-list">
          <?php foreach ($courseSummaries as $summary): ?>
            <li><?= e($summary) ?></li>
          <?php endforeach; ?>
        </ul>

        <p class="total-study-time">Total study time: <?= e(formatDuration($totalWeeks)) ?></p>
      <?php endif; ?>
    </section>

  </main>

  <footer class="site-footer">
    <div class="footer-bottom">
      <div class="container footer-bottom-inner">
        <p>&copy; 2026 KIWI LEARN Student Resource Platform. All rights reserved.</p>
      </div>
    </div>
  </footer>

</body>
</html>
