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

$stmt = $pdo->prepare(
    'SELECT course_id, title, description, image, alt, level_id, duration_weeks
     FROM courses
     WHERE course_id = :id'
);
$stmt->execute(['id' => $id]);
$record = $stmt->fetch();
if (!$record) {
    exit('Record not found.');
}

$levels = getLevels($pdo);
$errors = [];

$title = $record['title'];
$description = $record['description'];
$levelId = (string) $record['level_id'];
$durationWeeks = (string) $record['duration_weeks'];
$alt = $record['alt'];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $validated = validateCourseInput($pdo, $_POST);
    $data = $validated[0];
    $errors = $validated[1];

    $title = $data['title'];
    $description = $data['description'];
    $levelId = $data['level_raw'];
    $durationWeeks = $data['duration_raw'];
    $alt = $data['alt'];

    $upload = processImageUpload($_FILES['file'] ?? null, $errors, __DIR__ . '/uploads');
    $imageFile = $upload[0];
    $imagePath = $upload[1];

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'UPDATE courses
                 SET title = :title,
                     description = :description,
                     image = COALESCE(:image, image),
                     alt = :alt,
                     level_id = :level_id,
                     duration_weeks = :duration_weeks
                 WHERE course_id = :id'
            );
            $stmt->execute([
                'title' => $data['title'],
                'description' => $data['description'],
                'image' => $imageFile,
                'alt' => $data['alt'],
                'level_id' => $data['level_id'],
                'duration_weeks' => $data['duration_weeks'],
                'id' => $id,
            ]);
            if ($imageFile !== null) {
                removeLocalImage($record['image'], __DIR__ . '/uploads');
            }
            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }
            error_log($e->getMessage());
            $errors[] = 'The record could not be saved. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Course | KIWI LEARN</title>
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
          <h2 class="section-title">Edit Course</h2>
          <p class="section-desc">Update course details in the database.</p>
        </div>
        <a href="index.php" class="btn btn-secondary">Back to Courses</a>
      </div>

      <?php if ($errors): ?>
        <ul class="errors">
          <?php foreach ($errors as $error): ?>
            <li><?= e($error) ?></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>

      <form method="post" enctype="multipart/form-data" class="course-form">
        <div class="form-grid">
          <div class="form-group">
            <label for="title" class="form-label">Title</label>
            <input type="text" id="title" name="title" class="form-control" maxlength="150" value="<?= e($title) ?>" required>
          </div>

          <div class="form-group">
            <label for="level_id" class="form-label">Difficulty Level</label>
            <select id="level_id" name="level_id" class="form-control" required>
              <option value="">Select a level</option>
              <?php foreach ($levels as $lvl): ?>
                <option value="<?= (int) $lvl['level_id'] ?>" <?= (string) $lvl['level_id'] === $levelId ? 'selected' : '' ?>>
                  <?= e($lvl['level_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-group">
            <label for="duration_weeks" class="form-label">Duration (Weeks)</label>
            <input type="number" id="duration_weeks" name="duration_weeks" class="form-control" min="1" max="52" value="<?= e($durationWeeks) ?>" required>
          </div>

          <div class="form-group">
            <label for="file" class="form-label">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
            <input type="file" id="file" name="file" class="form-control" accept="image/jpeg,image/png,image/webp">
            <?php if (!empty($record['image'])): ?>
              <small class="field-hint">Current image will be kept unless you upload a new file.</small>
            <?php endif; ?>
          </div>

          <div class="form-group form-group-full">
            <label for="alt" class="form-label">Image Alt Text (optional)</label>
            <input type="text" id="alt" name="alt" class="form-control" maxlength="255" value="<?= e($alt) ?>">
          </div>

          <div class="form-group form-group-full">
            <label for="description" class="form-label">Description</label>
            <textarea id="description" name="description" rows="4" class="form-control" required><?= e($description) ?></textarea>
          </div>
        </div>

        <div class="form-actions">
          <button type="submit" class="btn btn-primary">Save changes</button>
          <a href="index.php" class="btn btn-secondary">Cancel</a>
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
