-- =====================================================================
-- MahaMaintain Pro: original price (MRP) for services (2026-11-02)
-- Target: digitrix_maha_maintain_pro (MariaDB 10.11)
--
-- Adds one optional column. The app shows `mrp` crossed out and `price` as the
-- price the customer pays. Existing rows stay as they are (mrp = NULL means
-- "no crossed-out price"). Nothing is deleted.
-- =====================================================================

USE `digitrix_maha_maintain_pro`;

-- 1. CHECK (read-only): should return 0 before you run section 2
SELECT COUNT(*) AS mrp_column_exists
FROM information_schema.columns
WHERE table_schema = 'digitrix_maha_maintain_pro' AND table_name = 'services' AND column_name = 'mrp';

-- 2. ADD the column (safe to run once)
ALTER TABLE `services`
  ADD COLUMN IF NOT EXISTS `mrp` INT(11) NULL DEFAULT NULL AFTER `price`;

-- 3. VERIFY: shows the new column
SHOW COLUMNS FROM `services` LIKE 'mrp';
