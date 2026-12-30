-- Custom sanitization queries.
--
-- Runs after 'drush sql:sanitize', which replaces account emails and passwords
-- and empties the sessions table.

-- Block the super user.
UPDATE `users_field_data` SET `status` = '0' WHERE `uid` = '1' AND `langcode` = 'en';

-- Remove content API keys, which are stored in clear text.
UPDATE `users_field_data` SET `api_key` = NULL;

-- Remove the private key. Drupal generates a new one when it is missing.
DELETE FROM `key_value` WHERE `collection` = 'state' AND `name` = 'system.private_key';

-- Remove the cached copy of the private key. Drupal caches state values in this
-- table when the database is the cache backend, and creates it on first write.
SET @query = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'cache_bootstrap') > 0, 'TRUNCATE TABLE `cache_bootstrap`', 'DO 0');
PREPARE statement FROM @query;
EXECUTE statement;
DEALLOCATE PREPARE statement;

-- Empty the tables that hold IP addresses or preview tokens. A dump can predate
-- the module that owns a table, so each table is emptied only when it exists.
SET @query = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'login_history') > 0, 'TRUNCATE TABLE `login_history`', 'DO 0');
PREPARE statement FROM @query;
EXECUTE statement;
DEALLOCATE PREPARE statement;

SET @query = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'admin_audit_trail') > 0, 'TRUNCATE TABLE `admin_audit_trail`', 'DO 0');
PREPARE statement FROM @query;
EXECUTE statement;
DEALLOCATE PREPARE statement;

SET @query = IF((SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'preview_link') > 0, 'TRUNCATE TABLE `preview_link`', 'DO 0');
PREPARE statement FROM @query;
EXECUTE statement;
DEALLOCATE PREPARE statement;
