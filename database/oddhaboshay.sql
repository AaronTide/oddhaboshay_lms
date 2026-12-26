-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 11, 2026 at 03:09 PM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `oddhaboshay`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`, `email`, `created_at`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@oddhaboshay.edu', '2026-12-04 07:24:47');

-- --------------------------------------------------------

--
-- Table structure for table `conversations`
--

CREATE TABLE `conversations` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `subject` varchar(200) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `conversations`
--

INSERT INTO `conversations` (`id`, `course_id`, `teacher_id`, `student_id`, `subject`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 'Mid Failed', '2026-12-11 12:40:14', '2026-12-11 12:55:09'),
(4, 4, 1, 1, 'DBMS Assignment', '2026-12-11 12:57:59', '2026-12-11 14:07:53'),
(5, 5, 1, 1, 'Report on lab', '2026-12-11 14:07:26', '2026-12-11 14:07:26');

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `course_name` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `teacher_id` int(11) DEFAULT NULL,
  `credits` decimal(4,2) DEFAULT 3.00,
  `semester` int(11) NOT NULL,
  `section` varchar(20) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`id`, `course_code`, `course_name`, `description`, `teacher_id`, `credits`, `semester`, `section`, `created_at`) VALUES
(1, 'CSE101', 'Introduction to Programming', 'Learn basics of programming using C language', 1, 3.00, 1, 'C', '2026-12-04 07:24:47'),
(2, 'CSE201', 'Database Management Systems', 'Relational databases, SQL, normalization, transactions', 1, 3.00, 3, 'C', '2026-12-04 07:24:47'),
(3, 'MATH101', 'Calculus I', 'Limits, derivatives, and integrals', 1, 3.00, 2, 'B', '2026-12-04 07:24:47'),
(4, 'CSE301', 'Data Structures', 'Arrays, linked lists, trees, and graphs', 1, 3.00, 2, 'A', '2026-12-04 07:24:47'),
(5, 'CSE322', 'DBMS', 'DBMS', 1, 2.00, 0, '', '2026-12-10 13:42:29'),
(6, 'EEE111', 'Intro to EE', 'Intro to EE Class', 1, 3.00, 4, 'B', '2026-12-11 06:37:23'),
(7, 'EEE112', 'IEEL', 'EE Lab class', 1, 1.50, 4, 'B', '2026-12-11 06:37:46'),
(8, 'EEE112', 'IEEL', 'EE Lab for C', 1, 1.50, 4, 'C', '2026-12-11 06:38:24');

-- --------------------------------------------------------

--
-- Table structure for table `course_materials`
--

CREATE TABLE `course_materials` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `teacher_id` int(11) NOT NULL,
  `type` enum('video','pdf','notice') NOT NULL,
  `priority` enum('Final Exam','Mid','Class Test','Assignment','Report','Other') DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `content` text DEFAULT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `course_materials`
--

INSERT INTO `course_materials` (`id`, `course_id`, `teacher_id`, `type`, `priority`, `title`, `content`, `file_path`, `created_at`) VALUES
(1, 1, 1, 'notice', NULL, 'Welcome to CSE101', 'Welcome everyone! Classes start this Monday at 9:00 AM in Room 301.', NULL, '2026-12-04 07:24:47'),
(2, 1, 1, 'video', NULL, 'Lecture 1 - Hello World in C', 'https://www.youtube.com/watch?v=KJgsSFOSQv0', NULL, '2026-12-04 07:24:47'),
(3, 2, 1, 'notice', NULL, 'DBMS Syllabus Posted', 'The complete syllabus covers ER diagrams, SQL, normalization up to BCNF.', NULL, '2026-12-04 07:24:47'),
(4, 3, 2, 'video', NULL, 'Calculus Introduction', 'https://www.youtube.com/watch?v=WUvTyaaNkzM', NULL, '2026-12-04 07:24:47'),
(5, 1, 1, 'notice', NULL, 'Mid', 'Your mid is postponed', NULL, '2026-12-04 08:27:24'),
(6, 1, 1, 'video', NULL, 'lec 1', 'https://www.youtube.com/watch?v=p9pwEB9Cl_8', NULL, '2026-12-04 08:33:49'),
(7, 4, 1, 'pdf', NULL, 'Lec 1', '', 'uploads/pdfs/1796386470_EX_1 — Lamenting the Days Gone By.pdf', '2026-12-04 12:14:30'),
(9, 1, 1, 'pdf', NULL, 'Lect 6', '', 'uploads/pdfs/1796388836_lec6-7_CPU1.pdf', '2026-12-04 12:53:56'),
(10, 1, 1, 'notice', 'Mid', 'About Mid', 'Mid exam starts from 6th Dec', NULL, '2026-12-04 12:54:17'),
(11, 2, 1, 'notice', 'Final Exam', 'EXam rescheduled', 'Final exam reschedules, next week', NULL, '2026-12-10 14:59:27'),
(12, 4, 1, 'video', NULL, 'DB', 'https://www.youtube.com/watch?v=wR0jg0eQsZA', NULL, '2026-12-10 15:02:35'),
(14, 4, 1, 'video', NULL, 'DB_VIDEO', 'www.youtube.com', NULL, '2026-12-10 15:03:08'),
(15, 2, 1, 'video', NULL, 'DB Test', 'Dnc.com', NULL, '2026-12-10 15:03:38'),
(16, 1, 1, 'pdf', NULL, 'Lec 3', '', 'uploads/pdfs/99ea22b1b4a41db0e32dd956.pdf', '2026-12-10 15:22:27'),
(17, 4, 1, 'notice', 'Final Exam', 'fdf', 'fgdgd', NULL, '2026-12-10 15:40:42');

-- --------------------------------------------------------

--
-- Table structure for table `enrollments`
--

CREATE TABLE `enrollments` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `status` enum('pending','approved','declined') DEFAULT 'pending',
  `requested_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `enrollments`
--

INSERT INTO `enrollments` (`id`, `student_id`, `course_id`, `status`, `requested_at`, `updated_at`) VALUES
(1, 1, 1, 'approved', '2026-12-04 07:24:47', '2026-12-04 07:24:47'),
(2, 1, 2, 'declined', '2026-12-04 07:24:47', '2026-12-04 07:42:16'),
(3, 2, 3, 'approved', '2026-12-04 07:24:47', '2026-12-04 07:24:47'),
(4, 3, 1, 'approved', '2026-12-04 07:24:47', '2026-12-04 07:24:47'),
(5, 3, 2, 'declined', '2026-12-04 07:24:47', '2026-12-04 07:24:47'),
(6, 1, 3, 'declined', '2026-12-04 12:55:39', '2026-12-04 12:57:20'),
(7, 1, 4, 'approved', '2026-12-04 12:55:40', '2026-12-04 12:57:16'),
(8, 1, 5, 'approved', '2026-12-10 13:42:48', '2026-12-11 06:32:59');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `conversation_id` int(11) DEFAULT NULL,
  `sender_type` enum('student','teacher') NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_type` enum('student','teacher') NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `subject` varchar(200) DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`id`, `conversation_id`, `sender_type`, `sender_id`, `receiver_type`, `receiver_id`, `subject`, `message`, `is_read`, `created_at`) VALUES
(1, NULL, 'student', 1, 'teacher', 1, 'Question about Assignment 1', 'Dear Sir, I have a doubt in the pointer section. Can you explain at next class?', 1, '2026-12-04 07:24:47'),
(2, NULL, 'teacher', 1, 'student', 1, 'Re: Question about Assignment 1', 'Sure Rahim! Come to office hours on Wednesday 2-4 PM. Room 205.', 1, '2026-12-04 07:24:47'),
(3, NULL, 'teacher', 1, 'student', 1, 'Did not get your assignment', 'I did not get your assignment, submit ASAP', 1, '2026-12-04 12:54:51'),
(4, 1, 'teacher', 1, 'student', 1, 'Mid Failed', 'U failed mid exam', 1, '2026-12-11 12:40:14'),
(5, NULL, 'teacher', 1, 'student', 1, 'Final failed', 'U failed final too', 1, '2026-12-11 12:41:37'),
(6, NULL, 'teacher', 1, 'student', 1, 'Final failed', 'U failed final too', 1, '2026-12-11 12:41:59'),
(7, 1, 'teacher', 1, 'student', 1, 'Attendance is zero', 'Your attendance is zero', 1, '2026-12-11 12:53:28'),
(8, 1, 'teacher', 1, 'student', 1, 'Dropout', 'About dropping out', 1, '2026-12-11 12:55:09'),
(9, 4, 'teacher', 1, 'student', 1, 'DBMS Assignment', 'Where assignment?', 1, '2026-12-11 12:57:59'),
(10, 4, 'student', 1, 'teacher', 1, NULL, 'Sir, assignment got lost', 0, '2026-12-11 14:06:35'),
(11, 4, 'student', 1, 'teacher', 1, NULL, 'Can I resubmit next week?', 0, '2026-12-11 14:06:43'),
(12, 5, 'student', 1, 'teacher', 1, 'Report on lab', 'Will I write new report?', 0, '2026-12-11 14:07:26'),
(13, 4, 'student', 1, 'teacher', 1, 'DSL Lab report', 'DSL lab report deadline ?', 0, '2026-12-11 14:07:53');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `student_id`, `name`, `email`, `password`, `phone`, `department`, `created_at`) VALUES
(1, 'STU001', 'Rahim Ahmed', 'rahim@student.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '01711000001', 'Computer Science', '2026-12-04 07:24:47'),
(2, 'STU002', 'Karim Hassan', 'karim@student.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '01711000002', 'Mathematics', '2026-12-04 07:24:47'),
(3, 'STU003', 'Fatema Begum', 'fatema@student.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '01711000003', 'Physics', '2026-12-04 07:24:47');

-- --------------------------------------------------------

--
-- Table structure for table `teachers`
--

CREATE TABLE `teachers` (
  `id` int(11) NOT NULL,
  `teacher_id` varchar(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `teachers`
--

INSERT INTO `teachers` (`id`, `teacher_id`, `name`, `email`, `password`, `phone`, `department`, `created_at`) VALUES
(1, 'TCH001', 'Dr. Anwar Hossain', 'anwar@teacher.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '01811000001', 'Computer Science', '2026-12-04 07:24:47'),
(2, 'TCH002', 'Prof. Nasima Islam', 'nasima@teacher.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '01811000002', 'Mathematics', '2026-12-04 07:24:47');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `conversations`
--
ALTER TABLE `conversations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_course_conversation` (`course_id`,`teacher_id`,`student_id`),
  ADD KEY `teacher_id` (`teacher_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_course_offering` (`course_code`,`semester`,`section`),
  ADD KEY `teacher_id` (`teacher_id`);

--
-- Indexes for table `course_materials`
--
ALTER TABLE `course_materials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `teacher_id` (`teacher_id`);

--
-- Indexes for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_enroll` (`student_id`,`course_id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_conversation_id` (`conversation_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `student_id` (`student_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `teachers`
--
ALTER TABLE `teachers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `teacher_id` (`teacher_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `conversations`
--
ALTER TABLE `conversations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `course_materials`
--
ALTER TABLE `course_materials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `enrollments`
--
ALTER TABLE `enrollments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `teachers`
--
ALTER TABLE `teachers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `conversations`
--
ALTER TABLE `conversations`
  ADD CONSTRAINT `conversations_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `conversations_ibfk_2` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `conversations_ibfk_3` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `courses`
--
ALTER TABLE `courses`
  ADD CONSTRAINT `courses_ibfk_1` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `course_materials`
--
ALTER TABLE `course_materials`
  ADD CONSTRAINT `course_materials_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `course_materials_ibfk_2` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD CONSTRAINT `enrollments_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `enrollments_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `fk_message_conversation` FOREIGN KEY (`conversation_id`) REFERENCES `conversations` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
