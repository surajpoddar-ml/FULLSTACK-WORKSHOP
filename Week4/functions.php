<?php

function e($value): string {
  return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function formatDuration($weeks): string {
  $weeks = (int) $weeks;
  return $weeks === 1 ? "1 week" : $weeks . " weeks";
}

function getCoursesByLevel(array $courses, string $level): array {
  return array_filter($courses, fn($course) => $course["category"]["Level"] === $level);
}

function getCourseSummaries(array $courses): array {
  return array_map(fn($course) => $course["title"] . " (" . $course["category"]["Length"] . ")", $courses);
}

function getTotalWeeks(array $courses): int {
  return array_reduce($courses, fn($total, $course) => $total + (int) $course["category"]["Length"], 0);
}

/**
 * Baseline Week 2 courses used when the database is not yet connected.
 */
function getDefaultCourses(): array {
  return [
    [
      "id" => 1,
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
      "id" => 2,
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
      "id" => 3,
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
}

function getDefaultLevels(): array {
  return [
    ["level_id" => 1, "level_name" => "Beginner"],
    ["level_id" => 2, "level_name" => "Intermediate"],
    ["level_id" => 3, "level_name" => "Advanced"]
  ];
}

/**
 * Fetch all courses joined with their difficulty level from MySQL.
 */
function getCoursesFromDb(PDO $pdo): array {
  $sql = "
    SELECT
      c.course_id,
      c.title,
      c.description,
      c.image,
      c.alt,
      c.duration_weeks,
      l.level_name
    FROM courses AS c
    INNER JOIN levels AS l
      ON c.level_id = l.level_id
    ORDER BY c.course_id ASC
  ";

  $rows = $pdo->query($sql)->fetchAll();

  return array_map(function ($row) {
    return [
      "id" => (int) $row["course_id"],
      "title" => $row["title"],
      "description" => $row["description"],
      "image" => $row["image"],
      "alt" => $row["alt"],
      "category" => [
        "Level" => $row["level_name"],
        "Length" => formatDuration((int) $row["duration_weeks"])
      ]
    ];
  }, $rows);
}

/**
 * Fetch available difficulty levels from MySQL.
 */
function getLevelsFromDb(PDO $pdo): array {
  return $pdo->query("SELECT level_id, level_name FROM levels ORDER BY level_id ASC")->fetchAll();
}

/**
 * Validate and insert a new course into the database.
 */
function saveCourseToDb(PDO $pdo, array $input, array &$errors): bool {
  $title = trim($input["title"] ?? "");
  $description = trim($input["description"] ?? "");
  $levelId = (int) ($input["level_id"] ?? 0);
  $durationWeeks = (int) ($input["duration_weeks"] ?? 0);
  $image = trim($input["image"] ?? "");
  $alt = trim($input["alt"] ?? "");

  if ($title === "") {
    $errors[] = "Course title is required.";
  }
  if ($description === "") {
    $errors[] = "Course description is required.";
  }
  if ($levelId <= 0) {
    $errors[] = "Please select a valid difficulty level.";
  }
  if ($durationWeeks < 1 || $durationWeeks > 52) {
    $errors[] = "Duration must be between 1 and 52 weeks.";
  }
  if ($image === "") {
    $image = "https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=800&q=80";
  } elseif (!filter_var($image, FILTER_VALIDATE_URL)) {
    $errors[] = "Please provide a valid image URL (or leave it blank for the default image).";
  }
  if ($alt === "") {
    $alt = $title !== "" ? $title . " course cover" : "Course cover image";
  }

  if (!empty($errors)) {
    return false;
  }

  $levelCheck = $pdo->prepare("SELECT COUNT(*) FROM levels WHERE level_id = :level_id");
  $levelCheck->execute([":level_id" => $levelId]);
  if ((int) $levelCheck->fetchColumn() === 0) {
    $errors[] = "Selected difficulty level does not exist in the database.";
    return false;
  }

  $stmt = $pdo->prepare("
    INSERT INTO courses (title, description, image, alt, level_id, duration_weeks)
    VALUES (:title, :description, :image, :alt, :level_id, :duration_weeks)
  ");

  return $stmt->execute([
    ":title" => $title,
    ":description" => $description,
    ":image" => $image,
    ":alt" => $alt,
    ":level_id" => $levelId,
    ":duration_weeks" => $durationWeeks
  ]);
}
