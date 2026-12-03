-- Migrasi idempotent untuk instalasi lama; skema baru sudah memiliki kolom ini.
SET @has_content_key = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'books' AND COLUMN_NAME = 'content_key'
);
SET @sql = IF(@has_content_key = 0,
  'ALTER TABLE books ADD COLUMN content_key VARCHAR(255) NULL AFTER cover_key',
  'SELECT 1');
PREPARE migration_stmt FROM @sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @has_content_size = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'books' AND COLUMN_NAME = 'content_size'
);
SET @sql = IF(@has_content_size = 0,
  'ALTER TABLE books ADD COLUMN content_size BIGINT UNSIGNED NULL AFTER content_key',
  'SELECT 1');
PREPARE migration_stmt FROM @sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;
