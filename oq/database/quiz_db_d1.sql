-- Cloudflare D1 (SQLite) schema & seed data migrated from quiz_db.sql

CREATE TABLE IF NOT EXISTS `answers` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `user_id` INTEGER NOT NULL,
  `quiz_id` INTEGER NOT NULL,
  `question_id` INTEGER NOT NULL,
  `option_id` INTEGER NOT NULL,
  `is_right` INTEGER NOT NULL,
  `date_updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO `answers` (`id`, `user_id`, `quiz_id`, `question_id`, `option_id`, `is_right`, `date_updated`) VALUES
(5, 12, 2, 4, 32, 1, '2020-09-07 16:59:14'),
(6, 12, 2, 5, 38, 1, '2020-09-07 16:59:14');

CREATE TABLE IF NOT EXISTS `faculty` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `user_id` INTEGER NOT NULL,
  `subject` TEXT NOT NULL,
  `date_updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO `faculty` (`id`, `user_id`, `subject`, `date_updated`) VALUES
(2, 6, 'Math', '2020-09-07 12:02:08');

CREATE TABLE IF NOT EXISTS `history` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `quiz_id` INTEGER NOT NULL,
  `user_id` INTEGER NOT NULL,
  `score` INTEGER NOT NULL,
  `total_score` INTEGER NOT NULL,
  `date_updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO `history` (`id`, `quiz_id`, `user_id`, `score`, `total_score`, `date_updated`) VALUES
(3, 2, 12, 4, 4, '2020-09-07 16:59:14');

CREATE TABLE IF NOT EXISTS `questions` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `question` TEXT NOT NULL,
  `qid` INTEGER NOT NULL,
  `order_by` INTEGER NOT NULL DEFAULT 0,
  `date_updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO `questions` (`id`, `question`, `qid`, `order_by`, `date_updated`) VALUES
(4, 'asdasd ads ads f ddfg dfgg', 2, 0, '2020-09-07 14:32:18'),
(5, 'Sample Question', 2, 0, '2020-09-07 14:00:39');

CREATE TABLE IF NOT EXISTS `question_opt` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `option_txt` TEXT NOT NULL,
  `question_id` INTEGER NOT NULL,
  `is_right` INTEGER NOT NULL DEFAULT 0,
  `date_updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO `question_opt` (`id`, `option_txt`, `question_id`, `is_right`, `date_updated`) VALUES
(29, 'dsfsf sdf', 4, 0, '2020-09-07 14:40:57'),
(30, 'dfdf', 4, 0, '2020-09-07 14:40:57'),
(31, ' dfd', 4, 0, '2020-09-07 14:40:57'),
(32, 'dsfsd', 4, 1, '2020-09-07 14:40:57'),
(37, 'Wrong', 5, 0, '2020-09-07 14:41:32'),
(38, 'Right', 5, 1, '2020-09-07 14:41:32'),
(39, 'Wrong', 5, 0, '2020-09-07 14:41:32'),
(40, 'Wrong', 5, 0, '2020-09-07 14:41:32');

CREATE TABLE IF NOT EXISTS `quiz_list` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `title` TEXT NOT NULL,
  `qpoints` INTEGER NOT NULL DEFAULT 1,
  `user_id` INTEGER NOT NULL,
  `date_updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO `quiz_list` (`id`, `title`, `qpoints`, `user_id`, `date_updated`) VALUES
(2, 'Pre-Test (Math)', 2, 6, '2020-09-07 13:21:27');

CREATE TABLE IF NOT EXISTS `quiz_student_list` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `quiz_id` INTEGER NOT NULL,
  `user_id` INTEGER NOT NULL,
  `date_updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO `quiz_student_list` (`id`, `quiz_id`, `user_id`, `date_updated`) VALUES
(5, 2, 12, '2020-09-07 15:05:58'),
(6, 2, 13, '2020-09-07 15:05:58');

CREATE TABLE IF NOT EXISTS `students` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `user_id` INTEGER NOT NULL,
  `level_section` TEXT NOT NULL,
  `date_updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO `students` (`id`, `user_id`, `level_section`, `date_updated`) VALUES
(3, 12, '2-C', '2020-09-07 14:51:25'),
(4, 13, '2-C', '2020-09-07 14:54:28');

CREATE TABLE IF NOT EXISTS `users` (
  `id` INTEGER PRIMARY KEY AUTOINCREMENT,
  `name` TEXT NOT NULL,
  `user_type` INTEGER NOT NULL DEFAULT 1,
  `username` TEXT NOT NULL,
  `password` TEXT NOT NULL,
  `status` INTEGER NOT NULL DEFAULT 1,
  `date_updated` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT OR IGNORE INTO `users` (`id`, `name`, `user_type`, `username`, `password`, `status`, `date_updated`) VALUES
(1, 'Administrator', 1, 'admin', 'admin123', 1, '2020-09-07 09:10:49'),
(6, 'John Smith', 2, 'jsmith', 'admin123', 1, '2020-09-07 10:23:30'),
(12, 'Sample Student', 3, 'sstudent', 'admin123', 1, '2020-09-07 14:51:25'),
(13, 'Claire Blake', 3, 'cblake', 'admin123', 1, '2020-09-07 14:54:28');
