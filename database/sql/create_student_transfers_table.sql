-- Student transfers (students who left for another school).
-- Run once on the school database. Equivalent to migration
-- 2026_11_15_000000_create_student_transfers_table.

CREATE TABLE IF NOT EXISTS `student_transfers` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` BIGINT UNSIGNED NOT NULL,
  `class_id` BIGINT UNSIGNED NULL,
  `class_name` VARCHAR(255) NULL,
  `session_id` BIGINT UNSIGNED NULL,
  `term_id` BIGINT UNSIGNED NULL,
  `transfer_date` DATE NOT NULL,
  `destination_school` VARCHAR(255) NULL,
  `reason` TEXT NULL,
  `status` ENUM('transferred','reverted') NOT NULL DEFAULT 'transferred',
  `processed_by` BIGINT UNSIGNED NULL,
  `reverted_by` BIGINT UNSIGNED NULL,
  `reverted_at` TIMESTAMP NULL DEFAULT NULL,
  `revert_reason` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NULL DEFAULT NULL,
  `updated_at` TIMESTAMP NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_transfers_student_id_index` (`student_id`),
  KEY `student_transfers_student_id_status_index` (`student_id`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Only if you create the table with this script (not with `php artisan migrate`),
-- record the migration so artisan doesn't try to create it again later:
-- INSERT INTO `migrations` (`migration`, `batch`)
-- SELECT '2026_11_15_000000_create_student_transfers_table', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`;
