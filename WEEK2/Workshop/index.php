<?php
  require_once 'functions.php';
  require_once 'functions.php';

  $featuredCourses = [
    [
      "title" => "Distributed Systems & Cloud Computing",
      "description" => "Consensus protocols, fault-tolerant cluster architectures, and modern cloud deployment models.",
      "image" => "https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=800&q=80",
      "alt" => "Student working on computer science algorithms",
      "category" => [
        "Level" => "Advanced",
        "Length" => "8 weeks"
      ]
    ],
    [
      "title" => "Molecular Genetics & Genomics",
      "description" => "Transcription mechanics, recombinant DNA protocols, and clinical applications of CRISPR engineering.",
      "image" => "https://images.unsplash.com/photo-1532094349884-543bc11b234d?auto=format&fit=crop&w=600&q=80",
      "alt" => "Scientific research lab equipment and glassware",
      "category" => [
        "Level" => "Intermediate",
        "Length" => "6 weeks"
      ]
    ],
    [
      "title" => "Web Development Basics",
      "description" => "Semantic HTML structure, modern CSS Flexbox and Grid layouts, and responsive page design.",
      "image" => "https://images.unsplash.com/photo-1461749280684-dccba630e2f6?auto=format&fit=crop&w=600&q=80",
      "alt" => "HTML and CSS source code on a monitor",
      "category" => [
        "Level" => "Beginner",
        "Length" => "5 weeks"
      ]
    ]
  ];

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
      </div>

      <div class="course-grid">
        <?php foreach ($featuredCourses as $course): ?>
          <article class="course-card">
            <img src="<?= $course["image"] ?>" alt="<?= $course["alt"] ?>" class="course-image">
            <div class="course-body">
              <div class="tag-group">
                <span class="tag"><?= $course["category"]["Length"] ?></span>
              </div>
              <h3 class="course-title"><?= $course["title"] ?></h3>
              <p class="course-excerpt"><?= $course["description"] ?></p>
              <div class="course-footer">
                <span class="difficulty-indicator">Level: <?= $course["category"]["Level"] ?></span>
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
            <img src="<?= $course["image"] ?>" alt="<?= $course["alt"] ?>" class="course-image">
            <div class="course-body">
              <div class="tag-group">
                <span class="tag"><?= $course["category"]["Length"] ?></span>
              </div>
              <h3 class="course-title"><?= $course["title"] ?></h3>
              <p class="course-excerpt"><?= $course["description"] ?></p>
              <div class="course-footer">
                <span class="difficulty-indicator">Level: <?= $course["category"]["Level"] ?></span>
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
          <li><?= $summary ?></li>
        <?php endforeach; ?>
      </ul>

      <p class="total-study-time">Total study time: <?= formatDuration($totalWeeks) ?></p>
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
