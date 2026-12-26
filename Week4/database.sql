-- =============================================================================
-- Week 4: KIWI LEARN - Student Learning Resource Platform Database Schema
-- Normalized 3NF structure combining Week 2 course data & Week 3 SQL concepts.
-- =============================================================================

CREATE DATABASE IF NOT EXISTS kiwi_learn
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE kiwi_learn;

DROP VIEW IF EXISTS course_catalogue_view;
DROP TABLE IF EXISTS courses;
DROP TABLE IF EXISTS levels;

-- 1. Levels lookup table (3NF: avoids repeating level names and ensures consistency)
CREATE TABLE levels (
    level_id INT AUTO_INCREMENT PRIMARY KEY,
    level_name VARCHAR(50) NOT NULL UNIQUE
);

-- 2. Courses table (repeated-content area from Week 2 Student Learning Platform)
CREATE TABLE courses (
    course_id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    image VARCHAR(500) NOT NULL,
    alt VARCHAR(255) NOT NULL,
    level_id INT NOT NULL,
    duration_weeks INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (level_id) REFERENCES levels(level_id)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
);

-- Seed difficulty levels
INSERT INTO levels (level_name) VALUES
('Beginner'),
('Intermediate'),
('Advanced');

-- Seed initial Week 2 courses
INSERT INTO courses (title, description, image, alt, level_id, duration_weeks) VALUES
(
    'Distributed Systems & Cloud Computing',
    'Consensus protocols, fault-tolerant cluster architectures, and modern cloud deployment models.',
    'https://images.unsplash.com/photo-1516321318423-f06f85e504b3?auto=format&fit=crop&w=800&q=80',
    'Student working on computer science algorithms',
    (SELECT level_id FROM levels WHERE level_name = 'Advanced'),
    8
),
(
    'Molecular Genetics & Genomics',
    'Transcription mechanics, recombinant DNA protocols, and clinical applications of CRISPR engineering.',
    'https://images.unsplash.com/photo-1532094349884-543bc11b234d?auto=format&fit=crop&w=600&q=80',
    'Scientific research lab equipment and glassware',
    (SELECT level_id FROM levels WHERE level_name = 'Intermediate'),
    6
),
(
    'Web Development Basics',
    'Semantic HTML structure, modern CSS Flexbox and Grid layouts, and responsive page design.',
    'https://images.unsplash.com/photo-1461749280684-dccba630e2f6?auto=format&fit=crop&w=600&q=80',
    'HTML and CSS source code on a monitor',
    (SELECT level_id FROM levels WHERE level_name = 'Beginner'),
    5
);

-- Optional View joining courses and levels (from Week 3 Exercise 6)
CREATE OR REPLACE VIEW course_catalogue_view AS
SELECT
    c.course_id,
    c.title,
    c.description,
    c.image,
    c.alt,
    l.level_name AS level,
    c.duration_weeks,
    c.created_at
FROM courses AS c
INNER JOIN levels AS l
    ON c.level_id = l.level_id;
