<?php

function e($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function strLength(string $value): int {
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function formatDuration(int $weeks): string {
    return $weeks === 1 ? '1 week' : $weeks . ' weeks';
}

function isExternalUrl(string $path): bool {
    return (bool) preg_match('#^https?://#i', $path);
}

function getCourseImageSrc(string $image): string {
    if (isExternalUrl($image)) {
        return $image;
    }
    return 'uploads/' . rawurlencode($image);
}

function ensureDatabaseSchema(PDO $pdo): void {
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS levels (
            level_id INT AUTO_INCREMENT PRIMARY KEY,
            level_name VARCHAR(50) NOT NULL UNIQUE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS courses (
            course_id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(150) NOT NULL,
            description TEXT NOT NULL,
            image VARCHAR(500) NULL,
            alt VARCHAR(255) NOT NULL DEFAULT "",
            level_id INT NOT NULL,
            duration_weeks INT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (level_id) REFERENCES levels(level_id)
                ON DELETE RESTRICT
                ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );

    $col = $pdo->query("SHOW COLUMNS FROM courses LIKE 'image'")->fetch();
    if ($col && strtoupper($col['Null'] ?? '') === 'NO') {
        $pdo->exec('ALTER TABLE courses MODIFY image VARCHAR(500) NULL');
    }

    $levelCount = (int) $pdo->query('SELECT COUNT(*) FROM levels')->fetchColumn();
    if ($levelCount === 0) {
        $insertLevel = $pdo->prepare('INSERT INTO levels (level_name) VALUES (:name)');
        foreach (['Beginner', 'Intermediate', 'Advanced'] as $name) {
            $insertLevel->execute(['name' => $name]);
        }

        $courseCount = (int) $pdo->query('SELECT COUNT(*) FROM courses')->fetchColumn();
        if ($courseCount === 0) {
            $seedCourses = [
                [
                    'title' => 'Distributed Systems & Cloud Computing',
                    'description' => 'Consensus protocols, fault-tolerant cluster architectures, and modern cloud deployment models.',
                    'image' => 'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=800&q=80',
                    'alt' => 'Student working on computer science algorithms',
                    'level_name' => 'Advanced',
                    'duration_weeks' => 8,
                ],
                [
                    'title' => 'Molecular Genetics & Genomics',
                    'description' => 'Transcription mechanics, recombinant DNA protocols, and clinical applications of CRISPR engineering.',
                    'image' => 'https://images.unsplash.com/photo-1532094349884-543bc11b234d?auto=format&fit=crop&w=600&q=80',
                    'alt' => 'Scientific research lab equipment and glassware',
                    'level_name' => 'Intermediate',
                    'duration_weeks' => 6,
                ],
                [
                    'title' => 'Web Development Basics',
                    'description' => 'Semantic HTML structure, modern CSS Flexbox and Grid layouts, and responsive page design.',
                    'image' => 'https://images.unsplash.com/photo-1461749280684-dccba630e2f6?auto=format&fit=crop&w=600&q=80',
                    'alt' => 'HTML and CSS source code on a monitor',
                    'level_name' => 'Beginner',
                    'duration_weeks' => 5,
                ],
            ];

            $findLevel = $pdo->prepare('SELECT level_id FROM levels WHERE level_name = :level_name');
            $insertCourse = $pdo->prepare(
                'INSERT INTO courses (title, description, image, alt, level_id, duration_weeks)
                 VALUES (:title, :description, :image, :alt, :level_id, :duration_weeks)'
            );

            foreach ($seedCourses as $item) {
                $findLevel->execute(['level_name' => $item['level_name']]);
                $lvlId = $findLevel->fetchColumn();
                if ($lvlId) {
                    $insertCourse->execute([
                        'title' => $item['title'],
                        'description' => $item['description'],
                        'image' => $item['image'],
                        'alt' => $item['alt'],
                        'level_id' => (int) $lvlId,
                        'duration_weeks' => $item['duration_weeks'],
                    ]);
                }
            }
        }
    }
}

function getLevels(PDO $pdo): array {
    $stmt = $pdo->prepare('SELECT level_id, level_name FROM levels ORDER BY level_id ASC');
    $stmt->execute();
    return $stmt->fetchAll();
}

function validateCourseInput(PDO $pdo, array $post): array {
    $title = trim($post['title'] ?? '');
    $description = trim($post['description'] ?? '');
    $levelRaw = trim($post['level_id'] ?? '');
    $durationRaw = trim($post['duration_weeks'] ?? '');
    $alt = trim($post['alt'] ?? '');

    $errors = [];

    if ($title === '' || strLength($title) > 150) {
        $errors[] = 'Title is required and must be 150 characters or fewer.';
    }

    if ($description === '') {
        $errors[] = 'Description is required.';
    }

    $levelId = filter_var($levelRaw, FILTER_VALIDATE_INT);
    if ($levelId === false || $levelId < 1) {
        $errors[] = 'Please select a valid difficulty level.';
    } else {
        $levelCheck = $pdo->prepare('SELECT COUNT(*) FROM levels WHERE level_id = :level_id');
        $levelCheck->execute(['level_id' => $levelId]);
        if ((int) $levelCheck->fetchColumn() === 0) {
            $errors[] = 'Selected difficulty level does not exist.';
        }
    }

    $durationWeeks = filter_var($durationRaw, FILTER_VALIDATE_INT);
    if ($durationWeeks === false || $durationWeeks < 1 || $durationWeeks > 52) {
        $errors[] = 'Duration must be a whole number between 1 and 52 weeks.';
    }

    if (strLength($alt) > 255) {
        $errors[] = 'Image alt text must be 255 characters or fewer.';
    }

    return [
        [
            'title' => $title,
            'description' => $description,
            'level_id' => $levelId !== false ? (int) $levelId : 0,
            'level_raw' => $levelRaw,
            'duration_weeks' => $durationWeeks !== false ? (int) $durationWeeks : 0,
            'duration_raw' => $durationRaw,
            'alt' => $alt,
        ],
        $errors,
    ];
}

/**
 * Validate and move an uploaded image from $_FILES['file'].
 * Returns [$imageFileNameOrNull, $fullPathOrNull].
 */
function processImageUpload(?array $file, array &$errors, string $uploadsDir): array {
    $maxSize = 2 * 1024 * 1024; // 2 MB
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $imageFile = null;
    $imagePath = null;
    $mime = null;

    if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The upload failed. Please try again.';
        } elseif ($file['size'] > $maxSize) {
            $errors[] = 'File is too large (maximum 2 MB).';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
                $mime = null;
            }
        }
    }

    if (!$errors && $mime !== null) {
        if (!is_dir($uploadsDir)) {
            mkdir($uploadsDir, 0755, true);
        }
        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $imagePath = rtrim($uploadsDir, '/\\') . DIRECTORY_SEPARATOR . $imageFile;
        if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
            $errors[] = 'The image could not be saved.';
            $imageFile = null;
            $imagePath = null;
        }
    }

    return [$imageFile, $imagePath];
}

function removeLocalImage(?string $imageName, string $uploadsDir): void {
    if (!empty($imageName) && !isExternalUrl($imageName)) {
        $path = rtrim($uploadsDir, '/\\') . DIRECTORY_SEPARATOR . basename($imageName);
        if (is_file($path)) {
            unlink($path);
        }
    }
}
