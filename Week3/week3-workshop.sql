-- Week 3 Workshop
-- Prepared by: Suraj Poddar

CREATE TABLE IF NOT EXISTS Department (
    DepartmentID INT AUTO_INCREMENT PRIMARY KEY,
    DepartmentName VARCHAR(100) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS Student (
    StudentID INT AUTO_INCREMENT PRIMARY KEY,
    StudentName VARCHAR(100) NOT NULL,
    Email VARCHAR(100) UNIQUE,
    Phone VARCHAR(15),
    DepartmentID INT NULL,
    CONSTRAINT fk_student_department
        FOREIGN KEY (DepartmentID) REFERENCES Department(DepartmentID)
);

CREATE TABLE IF NOT EXISTS Instructor (
    InstructorID INT AUTO_INCREMENT PRIMARY KEY,
    InstructorName VARCHAR(100) NOT NULL,
    Email VARCHAR(100) UNIQUE
);

CREATE TABLE IF NOT EXISTS Course (
    CourseID INT AUTO_INCREMENT PRIMARY KEY,
    CourseName VARCHAR(100) NOT NULL,
    Credits INT NOT NULL,
    DepartmentID INT NOT NULL,
    InstructorID INT NOT NULL,
    CONSTRAINT fk_course_department
        FOREIGN KEY (DepartmentID) REFERENCES Department(DepartmentID),
    CONSTRAINT fk_course_instructor
        FOREIGN KEY (InstructorID) REFERENCES Instructor(InstructorID)
);

CREATE TABLE IF NOT EXISTS Enrollment (
    EnrollmentID INT AUTO_INCREMENT PRIMARY KEY,
    StudentID INT NOT NULL,
    CourseID INT NOT NULL,
    EnrollmentDate DATE NOT NULL,
    Marks DECIMAL(5,2),
    CONSTRAINT fk_enrollment_student
        FOREIGN KEY (StudentID) REFERENCES Student(StudentID),
    CONSTRAINT fk_enrollment_course
        FOREIGN KEY (CourseID) REFERENCES Course(CourseID),
    CONSTRAINT uq_student_course UNIQUE (StudentID, CourseID)
);

INSERT IGNORE INTO Department (DepartmentID, DepartmentName) VALUES
(1, 'Computer Science'),
(2, 'Information Technology'),
(3, 'Business Management'),
(4, 'Artificial Intelligence');

INSERT IGNORE INTO Student (StudentID, StudentName, Email, Phone, DepartmentID) VALUES
(1, 'Suraj Poddar', 'suraj.poddar@example.com', '9800000001', 1),
(2, 'Rahul Sharma', 'rahul.sharma@example.com', '9800000002', 1),
(3, 'Priya Rai', 'priya.rai@example.com', '9800000003', 2),
(4, 'Anisha Karki', 'anisha.karki@example.com', '9800000004', 3),
(5, 'Amit Thapa', 'amit.thapa@example.com', '9800000005', 2),
(6, 'Rohan Das', 'rohan.das@example.com', '9800000006', NULL);

INSERT IGNORE INTO Instructor (InstructorID, InstructorName, Email) VALUES
(1, 'Ram Koirala', 'ram.koirala@example.com'),
(2, 'Sita Sharma', 'sita.sharma@example.com'),
(3, 'Hari Adhikari', 'hari.adhikari@example.com');

INSERT IGNORE INTO Course (CourseID, CourseName, Credits, DepartmentID, InstructorID) VALUES
(1, 'Database Management System', 4, 1, 1),
(2, 'Web Development', 3, 1, 2),
(3, 'Artificial Intelligence', 4, 4, 3),
(4, 'Business Analytics', 3, 3, 2),
(5, 'Computer Networks', 4, 2, 1);

INSERT IGNORE INTO Enrollment (EnrollmentID, StudentID, CourseID, EnrollmentDate, Marks) VALUES
(1, 1, 1, '2026-01-10', 85.00),
(2, 1, 2, '2026-01-12', 90.00),
(3, 2, 1, '2026-01-10', 78.00),
(4, 2, 3, '2026-01-15', 88.00),
(5, 3, 3, '2026-01-15', 92.00),
(6, 3, 5, '2026-01-18', 75.00),
(7, 4, 4, '2026-01-20', 80.00),
(8, 5, 2, '2026-01-22', 95.00);

SELECT
    s.StudentName,
    c.CourseName,
    e.EnrollmentDate,
    e.Marks
FROM Student AS s
INNER JOIN Enrollment AS e ON s.StudentID = e.StudentID
INNER JOIN Course AS c ON e.CourseID = c.CourseID;

SELECT
    c.CourseName,
    s.StudentName,
    e.Marks
FROM Course AS c
LEFT JOIN Enrollment AS e ON c.CourseID = e.CourseID
LEFT JOIN Student AS s ON e.StudentID = s.StudentID;

CREATE OR REPLACE VIEW Student_Course_View AS
SELECT
    s.StudentName,
    c.CourseName,
    i.InstructorName,
    e.EnrollmentDate,
    e.Marks
FROM Student AS s
INNER JOIN Enrollment AS e ON s.StudentID = e.StudentID
INNER JOIN Course AS c ON e.CourseID = c.CourseID
INNER JOIN Instructor AS i ON c.InstructorID = i.InstructorID;

SELECT * FROM Student_Course_View;

SELECT
    c.CourseName,
    COUNT(e.EnrollmentID) AS TotalEnrollments,
    AVG(e.Marks) AS AverageMarks,
    MAX(e.Marks) AS HighestMarks,
    MIN(e.Marks) AS LowestMarks
FROM Course AS c
LEFT JOIN Enrollment AS e ON c.CourseID = e.CourseID
GROUP BY c.CourseID, c.CourseName
ORDER BY c.CourseID;

WITH CoursePerformance AS (
    SELECT
        c.CourseID,
        c.CourseName,
        COUNT(e.EnrollmentID) AS TotalStudents,
        AVG(e.Marks) AS AverageMarks
    FROM Course AS c
    LEFT JOIN Enrollment AS e ON c.CourseID = e.CourseID
    GROUP BY c.CourseID, c.CourseName
)
SELECT
    CourseName,
    TotalStudents,
    AverageMarks
FROM CoursePerformance
WHERE AverageMarks > 80
ORDER BY AverageMarks DESC;
