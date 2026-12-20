-- =====================================================================
-- MahaMaintain Pro: home banners table (2026-11-01)
-- Target: digitrix_maha_maintain_pro (MariaDB 10.11)
--
-- Creates the table that api/get-banners.php reads (it currently returns
-- HTTP 500 because the table is missing). Adds nothing else and deletes nothing.
-- Take a backup first. Run section 1 (check) before section 2.
-- =====================================================================

USE `digitrix_maha_maintain_pro`;

-- ---------------------------------------------------------------------
-- 1. CHECK (read-only): this should return 0 rows before you run section 2
-- ---------------------------------------------------------------------
SELECT COUNT(*) AS banners_table_exists
FROM information_schema.tables
WHERE table_schema = 'digitrix_maha_maintain_pro' AND table_name = 'banners';


-- ---------------------------------------------------------------------
-- 2. CREATE
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `banners` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `image_path` varchar(500) DEFAULT NULL COMMENT 'Full URL of the poster image',
  `link_type` varchar(50) DEFAULT NULL COMMENT 'e.g. category, service, none',
  `link_value` varchar(255) DEFAULT NULL COMMENT 'category or service id the banner opens',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_banners_active_sort` (`is_active`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ---------------------------------------------------------------------
-- 3. VERIFY (should show 1 row for the table, 0 banners until the admin adds some)
-- ---------------------------------------------------------------------
SHOW TABLES LIKE 'banners';
SELECT COUNT(*) AS banners FROM banners;

-- OPTIONAL: add the three banners the app shows today, so the home screen
-- looks the same before the admin panel is ready. Uncomment to run.
-- INSERT INTO banners (title, sort_order, is_active) VALUES
--   ('50% Off Cleaning Services', 1, 1),
--   ('Book Expert Plumber', 2, 1),
--   ('Free AC Maintenance Check', 3, 1);
