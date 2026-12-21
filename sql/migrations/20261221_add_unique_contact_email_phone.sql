-- Periksa dan selesaikan duplikasi per akun sebelum menjalankan ALTER TABLE.
SELECT user_id, email, COUNT(*) AS duplicate_count
FROM contacts
GROUP BY user_id, email
HAVING COUNT(*) > 1;

SELECT user_id, phone, COUNT(*) AS duplicate_count
FROM contacts
GROUP BY user_id, phone
HAVING COUNT(*) > 1;

SET @email_duplicate_groups = (
  SELECT COUNT(*)
  FROM (
    SELECT user_id, email
    FROM contacts
    GROUP BY user_id, email
    HAVING COUNT(*) > 1
  ) email_duplicates
);
SET @phone_duplicate_groups = (
  SELECT COUNT(*)
  FROM (
    SELECT user_id, phone
    FROM contacts
    GROUP BY user_id, phone
    HAVING COUNT(*) > 1
  ) phone_duplicates
);
SET @migration_blocked = (@email_duplicate_groups + @phone_duplicate_groups) > 0;

SET @migration_sql = IF(
  @migration_blocked,
  'SELECT ''Migration skipped: resolve duplicate contacts first'' AS migration_status',
  IF(
    (SELECT COUNT(*) FROM information_schema.statistics
     WHERE table_schema = DATABASE()
       AND table_name = 'contacts'
       AND index_name = 'uq_contacts_user_email') = 0,
    'ALTER TABLE contacts ADD UNIQUE KEY uq_contacts_user_email (user_id, email)',
    'SELECT ''Unique email index is already present'''
  )
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  @migration_blocked,
  'SELECT ''Migration skipped: resolve duplicate contacts first'' AS migration_status',
  IF(
    (SELECT COUNT(*) FROM information_schema.statistics
     WHERE table_schema = DATABASE()
       AND table_name = 'contacts'
       AND index_name = 'uq_contacts_user_phone') = 0,
    'ALTER TABLE contacts ADD UNIQUE KEY uq_contacts_user_phone (user_id, phone)',
    'SELECT ''Unique phone index is already present'''
  )
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  @migration_blocked,
  'SELECT ''Migration skipped: resolve duplicate contacts first'' AS migration_status',
  IF(
    (SELECT COUNT(*) FROM information_schema.statistics
     WHERE table_schema = DATABASE()
       AND table_name = 'contacts'
       AND index_name = 'idx_contacts_user_email') > 0,
    'ALTER TABLE contacts DROP INDEX idx_contacts_user_email',
    'SELECT ''Legacy email index is already absent'''
  )
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;

SET @migration_sql = IF(
  @migration_blocked,
  'SELECT ''Migration skipped: resolve duplicate contacts first'' AS migration_status',
  IF(
    (SELECT COUNT(*) FROM information_schema.statistics
     WHERE table_schema = DATABASE()
       AND table_name = 'contacts'
       AND index_name = 'idx_contacts_user_phone') > 0,
    'ALTER TABLE contacts DROP INDEX idx_contacts_user_phone',
    'SELECT ''Legacy phone index is already absent'''
  )
);
PREPARE migration_stmt FROM @migration_sql;
EXECUTE migration_stmt;
DEALLOCATE PREPARE migration_stmt;
