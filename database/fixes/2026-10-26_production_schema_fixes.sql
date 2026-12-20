-- =====================================================================
-- MahaMaintain Pro: production schema fixes (2026-10-26)
-- Target: digitrix_maha_maintain_pro (MariaDB 10.11)
--
-- All changes are additive (new columns / one extra ENUM value).
-- No rows are deleted. Take a backup before running.
-- Run section 1 first and check the output, then sections 2-4.
-- =====================================================================

USE `digitrix_maha_maintain_pro`;

-- ---------------------------------------------------------------------
-- 1. PREVIEW (read-only)
-- ---------------------------------------------------------------------

-- 1a. individuals with an empty status (these came from create-individual.php,
--     which inserts status='active', a value the ENUM does not allow)
SELECT id, created_at, status FROM individuals WHERE status = '';

-- 1b. secretaries_lead rows whose submitted_by_phone has no matching individual
--     (breaks the secretaries_lead_ibfk_2 foreign key; review by hand, not fixed below)
SELECT s.id, s.created_at
FROM secretaries_lead s
LEFT JOIN individuals i ON i.phone = s.submitted_by_phone
WHERE i.phone IS NULL;

-- 1c. confirm the columns the API expects are missing
SHOW COLUMNS FROM society_complaints LIKE '%_at';
SHOW COLUMNS FROM individuals LIKE 'address_count';


-- ---------------------------------------------------------------------
-- 2. society_complaints: add updated_at and resolved_at
--    Fixes: update-complaint-status.php and assign-complaint-vendor.php,
--    which both run "... updated_at = NOW()" and currently fail.
-- ---------------------------------------------------------------------
ALTER TABLE `society_complaints`
  ADD COLUMN IF NOT EXISTS `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp() AFTER `created_at`,
  ADD COLUMN IF NOT EXISTS `resolved_at` datetime DEFAULT NULL AFTER `updated_at`;


-- ---------------------------------------------------------------------
-- 3. individuals.address_count
--    Fixes: save-address.php. It saves the address, then runs
--    "UPDATE individuals SET address_count = address_count + 1"; on PHP 8.1+
--    that throws, so the app gets an error even though the address was saved.
-- ---------------------------------------------------------------------
ALTER TABLE `individuals`
  ADD COLUMN IF NOT EXISTS `address_count` int(11) NOT NULL DEFAULT 0;

-- start the counter from the addresses that already exist
UPDATE individuals i
SET i.address_count = (SELECT COUNT(*) FROM addresses a WHERE a.phone_number = i.phone);


-- ---------------------------------------------------------------------
-- 4. individuals.status: allow 'active'
--    Fixes: create-individual.php inserting 'active' (stored as '' today).
--    Existing values pending/approved/rejected are unchanged.
-- ---------------------------------------------------------------------
ALTER TABLE `individuals`
  MODIFY `status` enum('pending','approved','rejected','active') DEFAULT 'pending';

-- OPTIONAL: repair the rows from 1a. Only run this if you agree those users
-- should be 'active' (i.e. they were created through create-individual.php).
-- UPDATE individuals SET status = 'active' WHERE status = '';


-- ---------------------------------------------------------------------
-- 5. VERIFY
-- ---------------------------------------------------------------------
SHOW COLUMNS FROM society_complaints LIKE '%_at';
SHOW COLUMNS FROM individuals WHERE Field IN ('status', 'address_count');
