-- =====================================================================
-- Remove the end-to-end test order ORD1792961781726 (AC Jet Service, Rs 649)
-- placed and completed on 2026-10-26 while testing the vendor job flow.
--
-- Deleting the order also deletes, through ON DELETE CASCADE:
--   order_items, order_status (history), job_completion_reports
-- Its 4 resident notifications are deleted separately below.
-- Touches no other order. Run section 1 first and check the counts.
-- =====================================================================

USE `digitrix_maha_maintain_pro`;

-- ---------------------------------------------------------------------
-- 1. PREVIEW (read-only) - expected: 1 order, 1 item, 4 history rows,
--    4 notifications, 0 ratings
-- ---------------------------------------------------------------------
SELECT id, order_id, total_amount, order_status, vendor_id, created_at
FROM orders WHERE order_id = 'ORD1792961781726';

SELECT COUNT(*) AS order_items  FROM order_items  WHERE order_id = 'ORD1792961781726';
SELECT COUNT(*) AS history_rows FROM order_status
WHERE order_id = (SELECT id FROM orders WHERE order_id = 'ORD1792961781726');
SELECT COUNT(*) AS notifications FROM notifications WHERE reference_id = 'ORD1792961781726';
SELECT COUNT(*) AS ratings      FROM ratings      WHERE order_id = 'ORD1792961781726';


-- ---------------------------------------------------------------------
-- 2. DELETE
-- ---------------------------------------------------------------------
START TRANSACTION;

DELETE FROM notifications WHERE reference_id = 'ORD1792961781726';
DELETE FROM ratings       WHERE order_id = 'ORD1792961781726';
DELETE FROM orders        WHERE order_id = 'ORD1792961781726';

COMMIT;


-- ---------------------------------------------------------------------
-- 3. VERIFY - all should be 0
-- ---------------------------------------------------------------------
SELECT
  (SELECT COUNT(*) FROM orders        WHERE order_id = 'ORD1792961781726')     AS orders_left,
  (SELECT COUNT(*) FROM order_items   WHERE order_id = 'ORD1792961781726')     AS items_left,
  (SELECT COUNT(*) FROM notifications WHERE reference_id = 'ORD1792961781726') AS notifications_left;
