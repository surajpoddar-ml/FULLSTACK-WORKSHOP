<?php
  require_once 'db.php';
  require_once 'functions.php';

  $dbError = null;
  $pdo = getDatabaseConnection($dbError);
  $isDbConnected = $pdo !== null;

  $formErrors = [];
  $formSuccess = isset($_GET['saved']) && $_GET['saved'] === '1';

  $formValues = [
    'title' => '',
    'description' => '',
    'level_id' => '',
    'duration_weeks' => '4',
    'image' => '',
    'alt' => ''
  ];

  if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $formValues = [
      'title' => trim($_POST['title'] ?? ''),
      'description' => trim($_POST['description'] ?? ''),
      'level_id' => trim($_POST['level_id'] ?? ''),
      'duration_weeks' => trim($_POST['duration_weeks'] ?? ''),
      'image' => trim($_POST['image'] ?? ''),
      'alt' => trim($_POST['alt'] ?? '')
    ];

    if (!$isDbConnected) {
      $formErrors[] = "Cannot save course because the database is not connected. Import database.sql into MySQL first.";
    } elseif (saveCourseToDb($pdo, $formValues, $formErrors)) {
      header('Location: index.php?saved=1#courses');
      exit;
    }
  }

  $levels = getDefaultLevels();
  $featuredCourses = getDefaultCourses();

  if ($isDbConnected) {
    try {
      $levels = getLevelsFromDb($pdo);
      $featuredCourses = getCoursesFromDb($pdo);
    } catch (PDOException $e) {
      $isDbConnected = false;
      $dbError = $e->getMessage();
    }
  }

  $beginnerCourses = getCoursesByLevel($featuredCourses, "Beginner");
  $courseSummaries = getCourseSummaries($featuredCourses);
  $totalWeeks = getTotalWeeks($featuredCourses);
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
        <a href="#courses" class="brand-link">
          <div class="brand-avatar">
            <img src="images/logo.png" alt="KIWI LEARN Logo" class="brand-logo-img">
          </div>
          <span class="brand-name">KIWI LEARN</span>
        </a>
      </div>
      <nav class="main-nav">
        <ul class="nav-list">
          <li class="nav-item"><a href="#courses" class="nav-link">Courses</a></li>
          <li class="nav-item"><a href="#beginner-courses" class="nav-link">Beginner</a></li>
          <li class="nav-item"><a href="#overview" class="nav-link">Overview</a></li>
          <li class="nav-item"><a href="#add-course" class="nav-link">Add Course</a></li>
        </ul>
      </nav>
    </div>
  </header>

  <main class="container main-content page-main">

    <?php if (!$isDbConnected): ?>
      <div class="status-banner status-warning" role="status">
        <strong>Database Preview Mode:</strong> Could not connect to MySQL (<code><?= e($dbError) ?></code>). Showing Week 2 baseline courses. Import <code>database.sql</code> and configure <code>db.php</code> to load and save courses in the database.
      </div>
    <?php elseif ($formSuccess): ?>
      <div class="status-banner status-success" role="status">
        <strong>Course Saved:</strong> The new course has been stored in the MySQL database and loaded below.
      </div>
    <?php endif; ?>

    <section class="content-section" id="courses">
      <div class="section-header">
        <div>
          <h2 class="section-title">Featured Academic Modules</h2>
          <p class="section-desc">
            Comprehensive curriculum developed by department faculty
            (<?= $isDbConnected ? 'loaded from MySQL database' : 'Week 2 fallback data' ?>).
          </p>
        </div>
      </div>

      <div class="course-grid">
        <?php foreach ($featuredCourses as $course): ?>
          <article class="course-card">
            <img src="<?= e($course["image"]) ?>" alt="<?= e($course["alt"]) ?>" class="course-image">
            <div class="course-body">
              <div class="tag-group">
                <span class="tag"><?= e($course["category"]["Length"]) ?></span>
              </div>
              <h3 class="course-title"><?= e($course["title"]) ?></h3>
              <p class="course-excerpt"><?= e($course["description"]) ?></p>
              <div class="course-footer">
                <span class="difficulty-indicator">Level: <?= e($course["category"]["Level"]) ?></span>
                <a href="#overview" class="btn btn-small">View Details</a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="content-section" id="beginner-courses">
      <div class="section-header">
        <div>
          <h2 class="section-title">Beginner Courses</h2>
          <p class="section-desc">Introductory modules filtered for beginners.</p>
        </div>
      </div>

      <div class="course-grid">
        <?php foreach ($beginnerCourses as $course): ?>
          <article class="course-card">
            <img src="<?= e($course["image"]) ?>" alt="<?= e($course["alt"]) ?>" class="course-image">
            <div class="course-body">
              <div class="tag-group">
                <span class="tag"><?= e($course["category"]["Length"]) ?></span>
              </div>
              <h3 class="course-title"><?= e($course["title"]) ?></h3>
              <p class="course-excerpt"><?= e($course["description"]) ?></p>
              <div class="course-footer">
                <span class="difficulty-indicator">Level: <?= e($course["category"]["Level"]) ?></span>
                <a href="#overview" class="btn btn-small">Start Course</a>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="content-section" id="overview">
      <div class="section-header">
        <div>
          <h2 class="section-title">Course at a Glance</h2>
          <p class="section-desc">Summary of course lengths and total study time.</p>
        </div>
      </div>

      <ul class="course-summary-list">
        <?php foreach ($courseSummaries as $summary): ?>
          <li><?= e($summary) ?></li>
        <?php endforeach; ?>
      </ul>

      <p class="total-study-time">Total study time: <?= e(formatDuration($totalWeeks)) ?></p>
    </section>

    <section class="content-section" id="add-course">
      <div class="section-header">
        <div>
          <h2 class="section-title">Add New Course</h2>
          <p class="section-desc">Save a new module directly to the MySQL <code>courses</code> table.</p>
        </div>
      </div>

      <?php if (!empty($formErrors)): ?>
        <div class="status-banner status-error" role="alert">
          <strong>Could not save course:</strong>
          <ul class="error-list">
            <?php foreach ($formErrors as $err): ?>
              <li><?= e($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>

      <form action="index.php#add-course" method="POST" class="course-form">
        <div class="form-grid">
          <div class="form-group">
            <label for="title" class="form-label">Course Title *</label>
            <input
              type="text"
              id="title"
              name="title"
              class="form-control"
              placeholder="e.g., Relational Database Design"
              value="<?= e($formValues['title']) ?>"
              required
            >
          </div>

          <div class="form-group">
            <label for="level_id" class="form-label">Difficulty Level *</label>
            <select id="level_id" name="level_id" class="form-control" required>
              <option value="">Select a level</option>
              <?php foreach ($levels as $lvl): ?>
                <option
                  value="<?= e($lvl['level_id']) ?>"
                  <?= (string) $lvl['level_id'] === $formValues['level_id'] ? 'selected' : '' ?>
                >
                  <?= e($lvl['level_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="duration_weeks" class="form-label">Duration (Weeks) *</label>
            <input
              type="number"
              id="duration_weeks"
              name="duration_weeks"
              class="form-control"
              min="1"
              max="52"
              value="<?= e($formValues['duration_weeks']) ?>"
              required
            >
          </div>

          <div class="form-group">
            <label for="image" class="form-label">Image URL (optional)</label>
            <input
              type="url"
              id="image"
              name="image"
              class="form-control"
              placeholder="https://images.unsplash.com/..."
              value="<?= e($formValues['image']) ?>"
            >
          </div>

          <div class="form-group form-group-full">
            <label for="alt" class="form-label">Image Alt Text (optional)</label>
            <input
              type="text"
              id="alt"
              name="alt"
              class="form-control"
              placeholder="Short description of the course cover image"
              value="<?= e($formValues['alt']) ?>"
            >
          </div>

          <div class="form-group form-group-full">
            <label for="description" class="form-label">Course Description *</label>
            <textarea
              id="description"
              name="description"
              rows="3"
              class="form-control"
              placeholder="Summarize key topics and learning outcomes..."
              required
            ><?= e($formValues['description']) ?></textarea>
          </div>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Save Course to Database</button>
        </div>
      </form>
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
