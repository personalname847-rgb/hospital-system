-- Repeatable compatibility migration for the specialist acceptance timestamp.
-- Safe to run more than once.

SET @missing = (
    SELECT COUNT(*)
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE()
      AND TABLE_NAME = 'specialist_referrals'
      AND COLUMN_NAME = 'accepted_at'
);

SET @ddl = IF(
    @missing = 0,
    'ALTER TABLE specialist_referrals ADD COLUMN accepted_at DATETIME NULL AFTER status',
    'SELECT 1'
);

PREPARE specialist_acceptance_compat FROM @ddl;
EXECUTE specialist_acceptance_compat;
DEALLOCATE PREPARE specialist_acceptance_compat;
