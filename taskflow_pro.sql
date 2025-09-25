-- --------------------------------------------------------
-- قاعدة بيانات نظام TaskFlow Pro (كاملة)
-- الإصدار: 2.0.0 - 2024
-- --------------------------------------------------------

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- إنشاء قاعدة البيانات
CREATE DATABASE IF NOT EXISTS `taskflow_pro` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `taskflow_pro`;

-- جدول الأدوار
CREATE TABLE `roles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL UNIQUE,
  `description` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول الصلاحيات
CREATE TABLE `permissions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `description` TEXT,
  `category` VARCHAR(50),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول ربط الأدوار بالصلاحيات
CREATE TABLE `role_permissions` (
  `role_id` INT NOT NULL,
  `permission_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`role_id`, `permission_id`),
  FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`permission_id`) REFERENCES `permissions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول المستخدمين
CREATE TABLE `users` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(255) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role_id` INT DEFAULT 1,
  `avatar` VARCHAR(500) DEFAULT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `department` VARCHAR(100) DEFAULT NULL,
  `status` ENUM('active','inactive','suspended') DEFAULT 'active',
  `last_login` DATETIME DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول استعادة كلمة المرور
CREATE TABLE `password_resets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `email` VARCHAR(255) NOT NULL,
  `token` VARCHAR(255) NOT NULL UNIQUE,
  `expires_at` DATETIME NOT NULL,
  `used` BOOLEAN DEFAULT FALSE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (`token`),
  INDEX (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول الفرق
CREATE TABLE `teams` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT,
  `leader_id` INT NOT NULL,
  `created_by` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`leader_id`) REFERENCES `users`(`id`),
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول أعضاء الفريق
CREATE TABLE `team_members` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `team_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `role` ENUM('leader','member') DEFAULT 'member',
  `joined_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `added_by` INT NOT NULL,
  UNIQUE KEY `unique_team_member` (`team_id`, `user_id`),
  FOREIGN KEY (`team_id`) REFERENCES `teams`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`),
  FOREIGN KEY (`added_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول المشاريع
CREATE TABLE `projects` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(200) NOT NULL,
  `description` TEXT,
  `team_id` INT DEFAULT NULL,
  `status` ENUM('planned','active','on_hold','completed','cancelled') DEFAULT 'planned',
  `priority` ENUM('low','medium','high') DEFAULT 'medium',
  `start_date` DATE DEFAULT NULL,
  `end_date` DATE DEFAULT NULL,
  `budget` DECIMAL(15,2) DEFAULT NULL,
  `progress` INT DEFAULT 0,
  `created_by` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`team_id`) REFERENCES `teams`(`id`),
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول المهام
CREATE TABLE `tasks` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `project_id` INT NOT NULL,
  `assigned_to` INT,
  `status` ENUM('pending','in-progress','review','completed','cancelled') DEFAULT 'pending',
  `priority` ENUM('low','medium','high') DEFAULT 'medium',
  `start_date` DATE DEFAULT NULL,
  `due_date` DATE DEFAULT NULL,
  `estimated_hours` DECIMAL(5,2) DEFAULT NULL,
  `actual_hours` DECIMAL(5,2) DEFAULT NULL,
  `completion_percentage` INT DEFAULT 0,
  `created_by` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`project_id`) REFERENCES `projects`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`assigned_to`) REFERENCES `users`(`id`),
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول المرفقات
CREATE TABLE `attachments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `filename` VARCHAR(255) NOT NULL,
  `original_name` VARCHAR(255) NOT NULL,
  `file_path` VARCHAR(500) NOT NULL,
  `file_size` INT NOT NULL,
  `file_type` VARCHAR(100) NOT NULL,
  `related_type` ENUM('task','project','user') NOT NULL,
  `related_id` INT NOT NULL,
  `uploaded_by` INT NOT NULL,
  `description` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`uploaded_by`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX (`related_type`, `related_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول التعليقات
CREATE TABLE `comments` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `content` TEXT NOT NULL,
  `related_type` ENUM('task','project') NOT NULL,
  `related_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `parent_id` INT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`parent_id`) REFERENCES `comments`(`id`) ON DELETE CASCADE,
  INDEX (`related_type`, `related_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول الإشعارات
CREATE TABLE `notifications` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT NOT NULL,
  `title` VARCHAR(255) NOT NULL,
  `message` TEXT NOT NULL,
  `type` ENUM('info','success','warning','error') DEFAULT 'info',
  `related_type` ENUM('task','project','user','system') DEFAULT 'system',
  `related_id` INT DEFAULT NULL,
  `is_read` BOOLEAN DEFAULT FALSE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  INDEX (`user_id`, `is_read`),
  INDEX (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول سجل النشاط
CREATE TABLE `activity_logs` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `description` TEXT NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` TEXT,
  `related_type` ENUM('task','project','user','team','system') DEFAULT 'system',
  `related_id` INT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX (`user_id`, `action`),
  INDEX (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول الإعدادات
CREATE TABLE `settings` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT,
  `setting_group` VARCHAR(50) DEFAULT 'general',
  `data_type` ENUM('string','integer','boolean','json') DEFAULT 'string',
  `description` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول اللغات
CREATE TABLE `languages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `code` VARCHAR(10) NOT NULL UNIQUE,
  `name` VARCHAR(50) NOT NULL,
  `native_name` VARCHAR(50) NOT NULL,
  `direction` ENUM('ltr','rtl') DEFAULT 'ltr',
  `is_default` BOOLEAN DEFAULT FALSE,
  `is_active` BOOLEAN DEFAULT TRUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول الترجمات
CREATE TABLE `translations` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `language_code` VARCHAR(10) NOT NULL,
  `key_name` VARCHAR(200) NOT NULL,
  `translation` TEXT NOT NULL,
  `page` VARCHAR(100),
  `context` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_language_key` (`language_code`, `key_name`),
  FOREIGN KEY (`language_code`) REFERENCES `languages`(`code`) ON DELETE CASCADE,
  INDEX (`key_name`),
  INDEX (`page`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول التصنيفات (اختياري)
CREATE TABLE `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT,
  `color` VARCHAR(7) DEFAULT '#007bff',
  `created_by` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول الوسوم (اختياري)
CREATE TABLE `tags` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(50) NOT NULL UNIQUE,
  `color` VARCHAR(7) DEFAULT '#6c757d',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول ربط المهام بالوسوم
CREATE TABLE `task_tags` (
  `task_id` INT NOT NULL,
  `tag_id` INT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`task_id`, `tag_id`),
  FOREIGN KEY (`task_id`) REFERENCES `tasks`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`tag_id`) REFERENCES `tags`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول تتبع الوقت
CREATE TABLE `time_entries` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `task_id` INT NOT NULL,
  `user_id` INT NOT NULL,
  `start_time` DATETIME NOT NULL,
  `end_time` DATETIME DEFAULT NULL,
  `duration` INT DEFAULT NULL,
  `description` TEXT,
  `billable` BOOLEAN DEFAULT TRUE,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`task_id`) REFERENCES `tasks`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`),
  INDEX (`user_id`, `task_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- بيانات الأدوار الأساسية
INSERT IGNORE INTO `roles` (`id`, `name`, `description`) VALUES
(1, 'super_admin', 'مدير النظام - صلاحيات كاملة'),
(2, 'admin', 'مدير - صلاحيات إدارية'),
(3, 'manager', 'مدير مشاريع - إدارة المشاريع والفريق'),
(4, 'user', 'مستخدم عادي - صلاحيات محدودة');

-- بيانات الصلاحيات الأساسية
INSERT IGNORE INTO `permissions` (`name`, `description`, `category`) VALUES
('view_users', 'عرض المستخدمين', 'users'),
('create_users', 'إضافة مستخدمين', 'users'),
('edit_users', 'تعديل المستخدمين', 'users'),
('delete_users', 'حذف المستخدمين', 'users'),
('view_projects', 'عرض المشاريع', 'projects'),
('create_projects', 'إضافة مشاريع', 'projects'),
('edit_projects', 'تعديل المشاريع', 'projects'),
('delete_projects', 'حذف المشاريع', 'projects'),
('assign_projects', 'تعيين مشاريع', 'projects'),
('view_tasks', 'عرض المهام', 'tasks'),
('create_tasks', 'إضافة مهام', 'tasks'),
('edit_tasks', 'تعديل المهام', 'tasks'),
('delete_tasks', 'حذف المهام', 'tasks'),
('assign_tasks', 'تعيين مهام', 'tasks'),
('view_teams', 'عرض الفرق', 'teams'),
('create_teams', 'إضافة فرق', 'teams'),
('edit_teams', 'تعديل الفرق', 'teams'),
('delete_teams', 'حذف الفرق', 'teams'),
('view_reports', 'عرض التقارير', 'reports'),
('export_reports', 'تصدير التقارير', 'reports'),
('manage_settings', 'إدارة إعدادات النظام', 'settings');

-- تعيين الصلاحيات للأدوار (مثال: سوبر أدمن جميع الصلاحيات، أدمن معظمها...)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 1, id FROM `permissions`; -- سوبر أدمن كل الصلاحيات
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 2, id FROM `permissions` WHERE name != 'manage_settings'; -- أدمن بدون إعدادات النظام
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 3, id FROM `permissions` WHERE name IN (
  'view_users','view_projects','create_projects','edit_projects',
  'view_tasks','create_tasks','edit_tasks','assign_tasks',
  'view_teams','create_teams','edit_teams','view_reports'
);
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 4, id FROM `permissions` WHERE name IN (
  'view_projects','view_tasks','edit_tasks'
);

-- مستخدمين افتراضيين للاختبار
INSERT IGNORE INTO `users` (`username`, `name`, `email`, `password`, `role_id`)
VALUES
('admin', 'المسؤول', 'admin@taskflow.com', '$2y$10$YHKEc6U9fP4bA7OQy3XrWuW2oW9rK9lTuR7x5B/2LK1H5Z3JwP6vO', 1),
('manager1', 'مدير مشاريع', 'manager1@taskflow.com', '$2y$10$YHKEc6U9fP4bA7OQy3XrWuW2oW9rK9lTuR7x5B/2LK1H5Z3JwP6vO', 3),
('user1', 'مستخدم عادي', 'user1@taskflow.com', '$2y$10$YHKEc6U9fP4bA7OQy3XrWuW2oW9rK9lTuR7x5B/2LK1H5Z3JwP6vO', 4);

-- كلمة السر الافتراضية هي: password

-- إعدادات النظام الافتراضية
INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`, `setting_group`, `data_type`, `description`)
VALUES
('site_name', 'TaskFlow Pro', 'general', 'string', 'اسم الموقع'),
('site_description', 'نظام إدارة المهام والمشاريع المتكامل', 'general', 'string', 'وصف الموقع'),
('site_language', 'ar', 'general', 'string', 'لغة الموقع'),
('timezone', 'Asia/Riyadh', 'general', 'string', 'المنطقة الزمنية'),
('items_per_page', '20', 'system', 'integer', 'عدد العناصر في كل صفحة'),
('enable_registration', '0', 'system', 'boolean', 'تفعيل التسجيل للمستخدمين الجدد');

-- لغات النظام
INSERT IGNORE INTO `languages` (`code`, `name`, `native_name`, `direction`, `is_default`, `is_active`)
VALUES
('ar', 'Arabic', 'العربية', 'rtl', TRUE, TRUE),
('en', 'English', 'English', 'ltr', FALSE, TRUE);

-- عينات ترجمات عربية وإنجليزية
INSERT IGNORE INTO `translations` (`language_code`, `key_name`, `translation`, `page`)
VALUES
('ar', 'site_name', 'تاسك فلو برو', 'general'),
('ar', 'dashboard', 'لوحة التحكم', 'general'),
('ar', 'projects', 'المشاريع', 'general'),
('ar', 'tasks', 'المهام', 'general'),
('ar', 'teams', 'الفرق', 'general'),
('ar', 'users', 'المستخدمين', 'general'),
('ar', 'reports', 'التقارير', 'general'),
('ar', 'settings', 'الإعدادات', 'general'),
('ar', 'profile', 'الملف الشخصي', 'general'),
('ar', 'logout', 'تسجيل الخروج', 'general'),
('ar', 'save', 'حفظ', 'general'),
('ar', 'cancel', 'إلغاء', 'general'),
('ar', 'delete', 'حذف', 'general'),
('ar', 'edit', 'تعديل', 'general'),
('ar', 'add', 'إضافة', 'general'),
('ar', 'search', 'بحث', 'general'),
('ar', 'filter', 'تصفية', 'general'),
('en', 'site_name', 'TaskFlow Pro', 'general'),
('en', 'dashboard', 'Dashboard', 'general'),
('en', 'projects', 'Projects', 'general'),
('en', 'tasks', 'Tasks', 'general'),
('en', 'teams', 'Teams', 'general'),
('en', 'users', 'Users', 'general'),
('en', 'reports', 'Reports', 'general'),
('en', 'settings', 'Settings', 'general'),
('en', 'profile', 'Profile', 'general'),
('en', 'logout', 'Logout', 'general'),
('en', 'save', 'Save', 'general'),
('en', 'cancel', 'Cancel', 'general'),
('en', 'delete', 'Delete', 'general'),
('en', 'edit', 'Edit', 'general'),
('en', 'add', 'Add', 'general'),
('en', 'search', 'Search', 'general'),
('en', 'filter', 'Filter', 'general');

COMMIT;