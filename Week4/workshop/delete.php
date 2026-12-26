<?php
require __DIR__ . '/connect.php';
require __DIR__ . '/functions.php';

try {
    ensureDatabaseSchema($pdo);
} catch (PDOException $e) {
    error_log($e->getMessage());
    exit('Something went wrong. Please try again.');
}

$id = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare('SELECT course_id, title, image FROM courses WHERE course_id = :id');
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();
if (!$record) {
    exit('Record not found.');
}

$error = '';
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    try {
        $del = $pdo->prepare('DELETE FROM courses WHERE course_id = :id');
        $del->execute(['id' => $id]);
        removeLocalImage($record['image'], __DIR__ . '/uploads');
        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'This record could not be deleted.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Delete Course | KIWI LEARN</title>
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
          <li class="nav-item"><a href="index.php" class="nav-link">Courses</a></li>
          <li class="nav-item"><a href="add.php" class="nav-link nav-cta">Add Course</a></li>
        </ul>
      </nav>
    </div>
  </header>

  <main class="container main-content page-main">
    <section class="content-section">
      <div class="section-header">
        <div>
          <h2 class="section-title">Delete Course</h2>
          <p class="section-desc">Confirm deletion before removing this course from the database.</p>
        </div>
      </div>

      <?php if ($error): ?>
        <p class="error"><?= e($error) ?></p>
      <?php endif; ?>

      <p class="confirm-message">
        Are you sure you want to delete <strong><?= e($record['title']) ?></strong>?
      </p>

      <form method="post" class="form-actions">
        <button type="submit" class="btn btn-danger">Yes, delete</button>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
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
