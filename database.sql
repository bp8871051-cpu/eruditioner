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
    `icon` VARCHAR(32) NOT NULL DEFAULT '📘',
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

-- Initial Visitor Counter
INSERT IGNORE INTO `visitor_stats` (`id`, `total_visits`, `today_date`, `today_visits`)
VALUES (1, 1240, CURDATE(), 18);

-- Initial 4 Core Subjects
INSERT IGNORE INTO `subjects` (`id`, `name`, `slug`, `icon`, `accent_color`, `description`, `sort_order`, `is_active`) VALUES
(1, 'Java', 'java', '☕', '#f97316', 'Core Java, Object-Oriented Programming, Collections, Multithreading, Spring Boot & Interview Prep.', 1, 1),
(2, 'Python', 'python', '🐍', '#3b82f6', 'Python fundamentals, Data Structures, NumPy, Pandas, Automation & Backend APIs.', 2, 1),
(3, 'Machine Learning', 'machine-learning', '🤖', '#8b5cf6', 'Supervised & Unsupervised Learning, Regression, Neural Networks, Scikit-Learn & Real Projects.', 3, 1),
(4, 'Maths', 'maths', '📐', '#10b981', 'Linear Algebra, Calculus, Probability, Statistics & Discrete Mathematics for Coding and ML.', 4, 1);

-- Default Admin Account (Email: admin@eduverse.local | Password: password - change immediately in Admin -> Settings!)
INSERT IGNORE INTO `users` (`id`, `first_name`, `surname`, `email`, `mobile`, `password_hash`, `role`) VALUES
(1, 'Admin', 'Educator', 'admin@eduverse.local', '9999999999', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Seed AdSense-Ready Starter Blog & Subject Posts
INSERT IGNORE INTO `posts` (`id`, `subject_id`, `category_label`, `title`, `slug`, `excerpt`, `content`, `youtube_url`, `youtube_id`, `status`, `views`) VALUES
(1, 1, 'Java', 'Object-Oriented Programming in Java: Complete Guide with Real-World Examples', 'oop-in-java-complete-guide',
 'Understand the four pillars of OOP in Java—Encapsulation, Inheritance, Polymorphism, and Abstraction—with clear memory diagrams and interview code.',
 '<h2>Why Object-Oriented Programming Matters in Java</h2><p>Java was designed from the ground up around Object-Oriented Programming (OOP). Instead of writing long procedural scripts, OOP models real-world entities as <strong>classes</strong> (blueprints) and <strong>objects</strong> (runtime instances). This makes large enterprise software modular, testable, and easy to maintain.</p><h3>1. Encapsulation</h3><p>Encapsulation bundles data (fields) and behavior (methods) inside a single class while hiding internal state using <code>private</code> access modifiers and controlled getters/setters.</p><pre><code>public class StudentAccount {\n    private double balance;\n    public void deposit(double amount) {\n        if (amount &gt; 0) this.balance += amount;\n    }\n    public double getBalance() { return balance; }\n}</code></pre><h3>2. Inheritance &amp; Code Reuse</h3><p>With the <code>extends</code> keyword, a subclass inherits non-private fields and methods from a parent superclass, enabling clean hierarchical modeling.</p><h3>3. Polymorphism (Compile-Time &amp; Runtime)</h3><p>Method <strong>overloading</strong> happens within the same class with different parameter lists, while method <strong>overriding</strong> lets a child class redefine a parent method at runtime using dynamic method dispatch.</p><h3>4. Abstraction</h3><p>Abstract classes and interfaces define contracts (what an object does) while hiding complex implementation details (how it does it). Practice this topic with our attached notes and take the Java Daily Exam Series to test your mastery.</p>',
 'https://www.youtube.com/watch?v=eIrMbAQSU34', 'eIrMbAQSU34', 'published', 342),

(2, 2, 'Python', 'Python Data Structures Deep Dive: Lists, Tuples, Sets & Dictionaries Explained', 'python-data-structures-deep-dive',
 'Learn when to choose a List vs Tuple vs Set vs Dictionary in Python, including time complexity Big-O comparisons and practical coding patterns.',
 '<h2>Choosing the Right Data Structure in Python</h2><p>Writing clean, fast Python starts with picking the right built-in container. Every structure trades off mutability, ordering, uniqueness, and lookup speed.</p><h3>Lists vs Tuples</h3><p>A <strong>list</strong> (<code>[1, 2, 3]</code>) is dynamic and mutable, making it ideal when items change frequently. A <strong>tuple</strong> (<code>(1, 2, 3)</code>) is immutable, slightly faster, and safe as a dictionary key.</p><h3>Sets &amp; Dictionaries (Hash Tables)</h3><p>Both <code>set</code> and <code>dict</code> use hash tables under the hood, giving <strong>O(1) average-time lookup</strong>. Use a set to remove duplicates or perform mathematical unions/intersections, and use a dictionary for fast key-value mapping.</p><pre><code>scores = {"alice": 94, "bob": 88}\nfor name, mark in scores.items():\n    print(f"{name}: {mark}")</code></pre><h3>Summary Cheat Sheet</h3><ul><li><strong>List</strong>: Ordered, mutable, allows duplicates.</li><li><strong>Tuple</strong>: Ordered, immutable, hashable.</li><li><strong>Set</strong>: Unordered, unique elements, O(1) membership test.</li><li><strong>Dict</strong>: Insertion-ordered key-value pairs, O(1) lookup.</li></ul>',
 'https://www.youtube.com/watch?v=_uQrJ0TkZlc', '_uQrJ0TkZlc', 'published', 289),

(3, 3, 'Machine Learning', 'Linear Regression & Gradient Descent: Mathematical Intuition from Scratch', 'linear-regression-gradient-descent-intuition',
 'Step-by-step guide to how Linear Regression fits the best line through data using Mean Squared Error and Gradient Descent optimization.',
 '<h2>Understanding Supervised Regression</h2><p>Linear Regression is the foundational algorithm of Machine Learning. Given input features <em>X</em> and a continuous target <em>y</em>, our goal is to learn weights <em>w</em> and bias <em>b</em> such that <code>ŷ = wX + b</code> minimizes prediction error.</p><h3>Cost Function: Mean Squared Error (MSE)</h3><p>We measure how wrong our model is across <em>n</em> training samples using Mean Squared Error: squaring each residual penalizes larger mistakes and keeps the loss surface smooth and convex.</p><h3>How Gradient Descent Learns</h3><p>Gradient Descent iteratively updates parameters in the opposite direction of the partial derivative of the loss function, scaled by a learning rate <code>α</code>. If <code>α</code> is too small, convergence is slow; if too large, the loss overshoots and diverges.</p><pre><code># Update rule in Python\nw = w - learning_rate * dw\nb = b - learning_rate * db</code></pre><p>Watch the full video explanation below and download the study worksheet to practice calculating gradients by hand.</p>',
 'https://www.youtube.com/watch?v=i_LwzRVP7bg', 'i_LwzRVP7bg', 'published', 415),

(4, 4, 'Maths', 'Linear Algebra for Machine Learning: Vectors, Matrices & Eigenvalues Made Visual', 'linear-algebra-for-machine-learning',
 'Master dot products, matrix multiplication, transpose rules, and why eigenvalues power PCA and dimensionality reduction.',
 '<h2>Why Linear Algebra Is the Language of Data</h2><p>Every image, dataset table, and neural network weight layer is represented as a vector or matrix. Understanding matrix geometry makes Machine Learning intuitive instead of mysterious.</p><h3>Dot Products &amp; Similarity</h3><p>The dot product between two vectors measures alignment. When normalized by their lengths, it gives <strong>cosine similarity</strong>, widely used in search engines and recommendation systems.</p><h3>Matrix Multiplication</h3><p>Think of multiplying matrix <code>A (m×n)</code> by <code>B (n×p)</code> as applying a linear transformation that maps vectors from an <em>n</em>-dimensional space into an <em>m</em>-dimensional space.</p><h3>Eigenvalues &amp; Eigenvectors</h3><p>An eigenvector of a matrix only scales (by its eigenvalue <code>λ</code>) rather than rotating when transformed. Principal Component Analysis (PCA) uses top eigenvectors of the covariance matrix to compress high-dimensional datasets cleanly.</p>',
 'https://www.youtube.com/watch?v=fNk_zzaMoSs', 'fNk_zzaMoSs', 'published', 260),

(5, NULL, 'General', 'How to Build a 90-Day Study Roadmap for Coding & Data Science Exams', '90-day-study-roadmap-coding-data-science',
 'A practical weekly schedule combining Java/Python practice, Mathematics revision, and weekly mock tests to boost retention and exam speed.',
 '<h2>Consistency Beats Cramming Every Single Time</h2><p>Students often jump straight into advanced Machine Learning frameworks without solid programming fundamentals or mathematical intuition. A structured 90-day plan balances theory, coding, and timed testing.</p><h3>Phase 1 (Days 1–30): Core Programming &amp; Discrete Logic</h3><p>Dedicate 60 minutes daily to Java or Python syntax, loops, functions, and data structures. At the end of each week, take a timed MCQ + Logical exam on our Exam Series page to identify weak areas early.</p><h3>Phase 2 (Days 31–60): Mathematics &amp; Problem Solving</h3><p>Pair Linear Algebra and Probability concepts with small Python simulations. Writing formulas in code cements understanding far better than passive reading.</p><h3>Phase 3 (Days 61–90): Machine Learning &amp; Full Mock Exams</h3><p>Implement classic algorithms from scratch, review our downloadable Study Notes before each weekly test, and analyze every wrong answer explanation.</p>',
 'https://www.youtube.com/watch?v=rfscVS0vtbw', 'rfscVS0vtbw', 'published', 195);

-- Seed Study Notes (Public preview on /notes.php; full open requires login)
INSERT IGNORE INTO `study_notes` (`id`, `subject_id`, `title`, `slug`, `preview_text`, `full_content`, `is_published`) VALUES
(1, 1, 'Java Collections Framework Master Cheat Sheet', 'java-collections-cheat-sheet',
 'Quick-reference summary of List, Set, Queue, Map implementations, thread-safety, and Big-O complexities for exams.',
 '<h3>1. Collection Hierarchy Overview</h3><p>All collection interfaces (except Map) extend <code>java.util.Collection</code>. Choosing the right class is one of the most tested Java exam topics:</p><ul><li><strong>ArrayList</strong>: Dynamic array, O(1) random access, O(n) middle insert/delete.</li><li><strong>LinkedList</strong>: Doubly-linked list, O(1) insert/delete at ends, implements List &amp; Deque.</li><li><strong>HashSet</strong>: Backed by HashMap, unique elements, no ordering, O(1) average add/contains.</li><li><strong>TreeSet</strong>: Red-Black tree, sorted order, O(log n) operations.</li><li><strong>HashMap vs ConcurrentHashMap</strong>: HashMap is non-synchronized and allows 1 null key; ConcurrentHashMap uses bucket-level locking and forbids null keys/values.</li></ul><h3>2. Common Exam Traps</h3><p>Always override both <code>equals()</code> and <code>hashCode()</code> when storing custom objects in HashSet or as HashMap keys!</p>', 1),

(2, 2, 'Python Comprehensions, Decorators & Generators Notes', 'python-comprehensions-decorators-generators',
 'Concise revision notes covering list/dict comprehensions, yield generators, and @decorator wrapper functions.',
 '<h3>1. List &amp; Dict Comprehensions</h3><p>Clean one-line transformations: <code>squares = [x*x for x in range(10) if x % 2 == 0]</code>.</p><h3>2. Generators (Memory-Efficient Iteration)</h3><p>Using <code>yield</code> pauses function state and produces values lazily one at a time, ideal for large files or infinite streams.</p><h3>3. Decorators</h3><p>A decorator wraps a function to add logging, timing, or auth checks without modifying the original function body.</p><pre><code>def logger(fn):\n    def wrapper(*args, **kwargs):\n        print("Calling", fn.__name__)\n        return fn(*args, **kwargs)\n    return wrapper</code></pre>', 1),

(3, 3, 'Machine Learning Bias-Variance Tradeoff & Evaluation Metrics', 'ml-bias-variance-evaluation-metrics',
 'Essential notes on underfitting vs overfitting, Confusion Matrix, Precision, Recall, F1-Score, and ROC-AUC.',
 '<h3>1. Bias vs Variance</h3><ul><li><strong>High Bias (Underfitting)</strong>: Model is too simple; high training and test error. Fix by adding features or increasing model complexity.</li><li><strong>High Variance (Overfitting)</strong>: Model memorizes noise; low training error, high test error. Fix with regularization (L1/L2), more data, or dropout.</li></ul><h3>2. Classification Metrics</h3><p>When classes are imbalanced (e.g., fraud detection), Accuracy is misleading. Use <strong>Precision = TP / (TP + FP)</strong>, <strong>Recall = TP / (TP + FN)</strong>, and <strong>F1 = 2 * P * R / (P + R)</strong>.</p>', 1),

(4, 4, 'Calculus Derivatives, Chain Rule & Probability Formulas', 'calculus-chain-rule-probability-formulas',
 'Formula handbook for partial derivatives, chain rule in backpropagation, Bayes theorem, and standard distributions.',
 '<h3>1. Key Derivative Rules</h3><p>Power Rule: d/dx(x^n) = n*x^(n-1). Chain Rule: d/dx f(g(x)) = f\'(g(x)) * g\'(x) — this is the exact engine behind neural network backpropagation.</p><h3>2. Bayes Theorem</h3><p><code>P(A|B) = [P(B|A) * P(A)] / P(B)</code>. Essential for Naive Bayes classifiers and probabilistic reasoning.</p>', 1);

-- Seed Sample Daily/Weekly Exams
INSERT IGNORE INTO `exams` (`id`, `subject_id`, `title`, `series_type`, `description`, `duration_minutes`, `passing_percent`, `is_active`) VALUES
(1, 1, 'Java Daily Challenge #1: OOP & Core Fundamentals', 'daily', 'Test your Java basics with MCQs, logical output puzzles, and a short descriptive question.', 15, 50, 1),
(2, 2, 'Python Weekly Mock #1: Data Structures & Logic', 'weekly', 'Comprehensive weekly Python assessment with instant automated grading.', 20, 50, 1),
(3, 3, 'ML Daily Quiz #1: Regression & Metrics', 'daily', 'Quick check on Linear Regression, Gradient Descent, and Precision/Recall.', 15, 50, 1),
(4, 4, 'Maths Weekly Test #1: Linear Algebra & Probability', 'weekly', 'Matrices, eigenvalues, and conditional probability problems.', 20, 50, 1);

INSERT IGNORE INTO `exam_questions` (`exam_id`, `question_type`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_answer`, `keywords`, `model_answer`, `explanation`, `marks`, `sort_order`) VALUES
(1, 'mcq', 'What is the size of an int data type in Java?', '2 bytes', '4 bytes', '8 bytes', 'Depends on OS', 'B', NULL, NULL, 'In Java, int is strictly a 32-bit (4-byte) signed two\'s complement integer across all platforms.', 2, 1),
(1, 'mcq', 'Which keyword is used to inherit a class in Java?', 'implements', 'extends', 'inherits', 'super', 'B', NULL, NULL, 'Classes use "extends" to inherit another class, while "implements" is used for interfaces.', 2, 2),
(1, 'logical', 'What will be printed by: System.out.println(10 + 20 + "Java"); ?', NULL, NULL, NULL, NULL, '30Java', NULL, NULL, 'Addition evaluates left-to-right: 10 + 20 = 30, then concatenated with "Java" -> 30Java.', 3, 3),
(1, 'long', 'Explain the difference between Method Overloading and Method Overriding in Java.', NULL, NULL, NULL, NULL, NULL, 'overloading,overriding,compile,runtime,parameters,inheritance', 'Method overloading occurs in the same class with the same method name but different parameters (compile-time polymorphism). Method overriding happens in a subclass redefining a parent class method with the exact same signature (runtime polymorphism).', 'Checked automatically via key technical concepts: overloading, overriding, compile-time, runtime, parameters, inheritance.', 5, 4),

(2, 'mcq', 'Which Python data structure guarantees unique elements and O(1) average lookup?', 'list', 'tuple', 'set', 'string', 'C', NULL, NULL, 'A Python set is hash-table backed and stores only unique hashable items.', 2, 1),
(2, 'logical', 'What is the output of len({1, 2, 2, 3, 3, 3}) in Python?', NULL, NULL, NULL, NULL, '3', NULL, NULL, 'Sets automatically deduplicate values, leaving {1, 2, 3} of length 3.', 2, 2),
(2, 'long', 'Why are tuples used instead of lists in certain Python programs?', NULL, NULL, NULL, NULL, NULL, 'immutable,hashable,faster,dictionary,fixed', 'Tuples are immutable, making them safe from accidental modification, faster to iterate, and hashable so they can serve as dictionary keys or set elements.', 'Scored based on core concepts (immutable, hashable, faster, fixed).', 4, 3),

(3, 'mcq', 'Which optimization algorithm iteratively updates weights using the negative gradient of the loss?', 'K-Means', 'Gradient Descent', 'PCA', 'Random Forest', 'B', NULL, NULL, 'Gradient Descent steps opposite the gradient to minimize the cost function.', 2, 1),
(3, 'logical', 'If TP=40, FP=10, FN=10, what is the Precision (as a decimal like 0.8)?', NULL, NULL, NULL, NULL, '0.8', NULL, NULL, 'Precision = TP / (TP + FP) = 40 / (40 + 10) = 40 / 50 = 0.8.', 3, 2),

(4, 'mcq', 'What is the dot product of vectors [2, 3] and [4, -1]?', '5', '11', '-5', '8', 'A', NULL, NULL, '(2*4) + (3*-1) = 8 - 3 = 5.', 2, 1),
(4, 'logical', 'A fair 6-sided die is rolled once. What is the probability of getting an even number (write as fraction 1/2 or 0.5)?', NULL, NULL, NULL, NULL, '0.5|1/2', NULL, NULL, 'Even numbers are {2, 4, 6}: 3/6 = 1/2 = 0.5.', 2, 2);

-- Seed Sample Study Materials (Free & Chargeable)
INSERT IGNORE INTO `study_materials` (`id`, `subject_id`, `title`, `slug`, `description`, `price`, `is_paid`, `file_name`, `file_path`, `file_type`, `preview_badge`, `is_active`) VALUES
(1, 1, 'Java Core Starter Workbook (Free PDF)', 'java-core-starter-workbook',
 '25-page introductory workbook covering variables, loops, OOP basics, and 20 practice exercises.',
 0.00, 0, 'java-starter-workbook.txt', 'demo-java-starter.txt', 'PDF', 'FREE SAMPLE', 1),
(2, 1, 'Complete Java Interview & DSA Master Pack (250+ Q&A)', 'complete-java-interview-dsa-pack',
 'Premium structured PDF + code repository covering Collections, Multithreading, JVM Internals, and 250 solved company interview questions.',
 199.00, 1, 'java-master-pack.txt', 'demo-java-master.txt', 'PDF', 'BESTSELLER', 1),
(3, 2, 'Python Data Science & Automation Handbook', 'python-data-science-handbook',
 'Complete printable handbook for NumPy, Pandas, file automation, and API scripting with 40 solved mini-projects.',
 149.00, 1, 'python-handbook.txt', 'demo-python-handbook.txt', 'PDF', 'POPULAR', 1),
(4, 3, 'Machine Learning Math & Algorithms Formula Book', 'ml-math-algorithms-formula-book',
 'Visual cheat sheets for Linear Regression, Logistic Regression, SVM, Decision Trees, Neural Networks & Evaluation Metrics.',
 249.00, 1, 'ml-formula-book.txt', 'demo-ml-formula.txt', 'PDF', 'PREMIUM', 1),
(5, 4, 'Applied Engineering Mathematics Solved Question Bank', 'engineering-maths-question-bank',
 'Step-by-step solved problems on Matrices, Eigenvalues, Partial Derivatives, and Probability.',
 0.00, 0, 'maths-question-bank.txt', 'demo-maths-bank.txt', 'PDF', 'FREE RESOURCE', 1);

SET FOREIGN_KEY_CHECKS = 1;
