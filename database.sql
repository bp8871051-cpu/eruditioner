-- EduVerse Combined Educational Blog, Study Notes, Exam Series & E-Commerce Platform
-- Compatible with MySQL 5.7+ / 8.0+ / MariaDB (Hostinger Standard)

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `site_settings` (
    `setting_key` VARCHAR(100) PRIMARY KEY,
    `setting_value` LONGTEXT NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `first_name` VARCHAR(80) NOT NULL,
    `surname` VARCHAR(80) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `mobile` VARCHAR(25) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('student', 'admin') NOT NULL DEFAULT 'student',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `subjects` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(120) NOT NULL UNIQUE,
    `icon` VARCHAR(32) NOT NULL DEFAULT 'ðŸ“˜',
    `accent_color` VARCHAR(20) NOT NULL DEFAULT '#6366f1',
    `description` TEXT NULL,
    `sort_order` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `posts` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `subject_id` INT NULL,
    `category_label` VARCHAR(80) NOT NULL DEFAULT 'General',
    `title` VARCHAR(220) NOT NULL,
    `slug` VARCHAR(240) NOT NULL UNIQUE,
    `excerpt` TEXT NULL,
    `content` LONGTEXT NOT NULL,
    `youtube_url` VARCHAR(255) NULL,
    `youtube_id` VARCHAR(32) NULL,
    `cover_image` VARCHAR(255) NULL,
    `status` ENUM('published', 'draft') NOT NULL DEFAULT 'published',
    `views` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_posts_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `post_attachments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `post_id` INT NOT NULL,
    `original_name` VARCHAR(255) NOT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `file_type` VARCHAR(20) NOT NULL,
    `file_size` INT NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_attach_post` FOREIGN KEY (`post_id`) REFERENCES `posts`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `study_notes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `subject_id` INT NULL,
    `title` VARCHAR(220) NOT NULL,
    `slug` VARCHAR(240) NOT NULL UNIQUE,
    `preview_text` TEXT NULL,
    `full_content` LONGTEXT NOT NULL,
    `file_name` VARCHAR(255) NULL,
    `file_path` VARCHAR(255) NULL,
    `file_type` VARCHAR(20) NULL,
    `is_published` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_notes_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `exams` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `subject_id` INT NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `series_type` ENUM('daily', 'weekly') NOT NULL DEFAULT 'daily',
    `description` TEXT NULL,
    `duration_minutes` INT NOT NULL DEFAULT 20,
    `passing_percent` INT NOT NULL DEFAULT 40,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_exams_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `exam_questions` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `exam_id` INT NOT NULL,
    `question_type` ENUM('mcq', 'logical', 'long', 'image') NOT NULL DEFAULT 'mcq',
    `question_text` TEXT NOT NULL,
    `image_path` VARCHAR(255) NULL,
    `option_a` VARCHAR(500) NULL,
    `option_b` VARCHAR(500) NULL,
    `option_c` VARCHAR(500) NULL,
    `option_d` VARCHAR(500) NULL,
    `correct_answer` TEXT NULL,
    `keywords` TEXT NULL,
    `model_answer` TEXT NULL,
    `explanation` TEXT NULL,
    `marks` INT NOT NULL DEFAULT 1,
    `sort_order` INT NOT NULL DEFAULT 0,
    CONSTRAINT `fk_q_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `exam_attempts` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `exam_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `total_marks` INT NOT NULL DEFAULT 0,
    `obtained_marks` DECIMAL(6,2) NOT NULL DEFAULT 0,
    `percentage` DECIMAL(5,2) NOT NULL DEFAULT 0,
    `passed` TINYINT(1) NOT NULL DEFAULT 0,
    `time_taken_seconds` INT NOT NULL DEFAULT 0,
    `submitted_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_attempt_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_attempt_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `exam_answers` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `attempt_id` INT NOT NULL,
    `question_id` INT NOT NULL,
    `user_answer` TEXT NULL,
    `is_correct` TINYINT(1) NOT NULL DEFAULT 0,
    `marks_awarded` DECIMAL(6,2) NOT NULL DEFAULT 0,
    `feedback` TEXT NULL,
    CONSTRAINT `fk_ans_attempt` FOREIGN KEY (`attempt_id`) REFERENCES `exam_attempts`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_ans_question` FOREIGN KEY (`question_id`) REFERENCES `exam_questions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `study_materials` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `subject_id` INT NULL,
    `title` VARCHAR(200) NOT NULL,
    `slug` VARCHAR(220) NOT NULL UNIQUE,
    `description` TEXT NULL,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `is_paid` TINYINT(1) NOT NULL DEFAULT 0,
    `file_name` VARCHAR(255) NOT NULL,
    `file_path` VARCHAR(255) NOT NULL,
    `file_type` VARCHAR(20) NOT NULL,
    `preview_badge` VARCHAR(60) NULL,
    `downloads_count` INT NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_mat_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_number` VARCHAR(40) NOT NULL UNIQUE,
    `user_id` INT NOT NULL,
    `total_amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `payment_gateway` VARCHAR(30) NOT NULL DEFAULT 'demo',
    `payment_id` VARCHAR(120) NULL,
    `payment_status` ENUM('pending', 'paid', 'failed') NOT NULL DEFAULT 'pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_order_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT NOT NULL,
    `material_id` INT NOT NULL,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    CONSTRAINT `fk_item_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_item_material` FOREIGN KEY (`material_id`) REFERENCES `study_materials`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_messages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `subject` VARCHAR(220) NOT NULL,
    `body` TEXT NOT NULL,
    `channel` ENUM('message', 'email', 'both') NOT NULL DEFAULT 'both',
    `email_status` VARCHAR(40) NOT NULL DEFAULT 'n/a',
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_msg_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `contact_messages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `subject` VARCHAR(200) NOT NULL,
    `message` TEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `visitor_stats` (
    `id` INT PRIMARY KEY,
    `total_visits` BIGINT NOT NULL DEFAULT 1,
    `today_date` DATE NOT NULL,
    `today_visits` INT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Default Site Settings & Admin Profile
INSERT IGNORE INTO `site_settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'EduVerse Academy'),
('site_tagline', 'Master Java, Python, Machine Learning & Mathematics with Structured Notes, Video Lessons & Weekly Exam Series'),
('site_email', 'admin@eduverse-academy.com'),
('admin_name', 'Prof. Alex Sharma'),
('admin_title', 'Founder & Lead Educator (Java, Python, ML & Maths)'),
('admin_bio', 'Computer Science educator and software engineer with 8+ years of experience teaching Java, Python, Machine Learning, and Applied Mathematics. Dedicated to helping students crack technical interviews and university exams with clear visual explanations and structured practice.'),
('admin_avatar', ''),
('admin_youtube', 'https://youtube.com'),
('admin_linkedin', 'https://linkedin.com'),
('adsense_enabled', '0'),
('adsense_pub_id', ''),
('adsense_head_code', ''),
('ads_txt_content', '# Add your Google AdSense publisher line below once approved:\n# google.com, pub-0000000000000000, DIRECT, f08c47fec0942fa0'),
('payment_mode', 'demo'),
('razorpay_key_id', ''),
('razorpay_key_secret', ''),
('stripe_pub_key', ''),
('stripe_secret_key', ''),
('smtp_host', ''),
('smtp_port', '587'),
('smtp_user', ''),
('smtp_pass', ''),
('smtp_from_name', 'EduVerse Academy');

-- Default Admin Account (Email: admin@eduverse.local | Password: password - change immediately in Admin -> Settings!)
INSERT IGNORE INTO `users` (`id`, `first_name`, `surname`, `email`, `mobile`, `password_hash`, `role`) VALUES
(1, 'Admin', 'Educator', 'admin@eduverse.local', '9999999999', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
 'Learn when to choose a List vs Tuple vs Set vs Dictionary in Python, including time complexity Big-O comparisons and practical coding patterns.',
 '<h2>Choosing the Right Data Structure in Python</h2><p>Writing clean, fast Python starts with picking the right built-in container. Every structure trades off mutability, ordering, uniqueness, and lookup speed.</p><h3>Lists vs Tuples</h3><p>A <strong>list</strong> (<code>[1, 2, 3]</code>) is dynamic and mutable, making it ideal when items change frequently. A <strong>tuple</strong> (<code>(1, 2, 3)</code>) is immutable, slightly faster, and safe as a dictionary key.</p><h3>Sets &amp; Dictionaries (Hash Tables)</h3><p>Both <code>set</code> and <code>dict</code> use hash tables under the hood, giving <strong>O(1) average-time lookup</strong>. Use a set to remove duplicates or perform mathematical unions/intersections, and use a dictionary for fast key-value mapping.</p><pre><code>scores = {"alice": 94, "bob": 88}\nfor name, mark in scores.items():\n    print(f"{name}: {mark}")</code></pre><h3>Summary Cheat Sheet</h3><ul><li><strong>List</strong>: Ordered, mutable, allows duplicates.</li><li><strong>Tuple</strong>: Ordered, immutable, hashable.</li><li><strong>Set</strong>: Unordered, unique elements, O(1) membership test.</li><li><strong>Dict</strong>: Insertion-ordered key-value pairs, O(1) lookup.</li></ul>',
