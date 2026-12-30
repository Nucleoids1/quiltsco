-- MySQL 8.4, existing QuiltsCo installations only.
-- Select the site's database before running. No rows are changed.
-- Each index is added online and can be skipped on subsequent runs.
-- Run during a quiet period to limit the I/O cost of the initial builds.
-- Older tables have zero timestamp defaults. Allow those defaults for this session only.
SET @quiltsco_original_mode = @@SESSION.sql_mode;
SET SESSION sql_mode = TRIM(BOTH ',' FROM REPLACE(REPLACE(CONCAT(',', @@SESSION.sql_mode, ','),
    ',NO_ZERO_DATE,', ','), ',NO_ZERO_IN_DATE,', ','));

SET @quiltsco_ddl = IF(
    EXISTS(SELECT 1 FROM information_schema.statistics
           WHERE table_schema = DATABASE() AND table_name = 'tiles' AND index_name = 'tiles_by_artist'),
    'DO 0',
    'ALTER TABLE `tiles` ADD INDEX `tiles_by_artist` (`user_id`,`deleted`,`tile_id`), ALGORITHM=INPLACE, LOCK=NONE'
);
PREPARE quiltsco_index FROM @quiltsco_ddl;
EXECUTE quiltsco_index;
DEALLOCATE PREPARE quiltsco_index;

SET @quiltsco_ddl = IF(
    EXISTS(SELECT 1 FROM information_schema.statistics
           WHERE table_schema = DATABASE() AND table_name = 'tiles_pending' AND index_name = 'pending_expiry'),
    'DO 0',
    'ALTER TABLE `tiles_pending` ADD INDEX `pending_expiry` (`due_date`), ALGORITHM=INPLACE, LOCK=NONE'
);
PREPARE quiltsco_index FROM @quiltsco_ddl;
EXECUTE quiltsco_index;
DEALLOCATE PREPARE quiltsco_index;

SET @quiltsco_ddl = IF(
    EXISTS(SELECT 1 FROM information_schema.statistics
           WHERE table_schema = DATABASE() AND table_name = 'messages' AND index_name = 'inbox_unread'),
    'DO 0',
    'ALTER TABLE `messages` ADD INDEX `inbox_unread` (`recipiant_id`,`viewed`), ALGORITHM=INPLACE, LOCK=NONE'
);
PREPARE quiltsco_index FROM @quiltsco_ddl;
EXECUTE quiltsco_index;
DEALLOCATE PREPARE quiltsco_index;

SET @quiltsco_ddl = IF(
    EXISTS(SELECT 1 FROM information_schema.statistics
           WHERE table_schema = DATABASE() AND table_name = 'messages_index' AND index_name = 'inbox_pair'),
    'DO 0',
    'ALTER TABLE `messages_index` ADD INDEX `inbox_pair` (`receiver_id`,`sender_id`), ALGORITHM=INPLACE, LOCK=NONE'
);
PREPARE quiltsco_index FROM @quiltsco_ddl;
EXECUTE quiltsco_index;
DEALLOCATE PREPARE quiltsco_index;

SET @quiltsco_ddl = IF(
    EXISTS(SELECT 1 FROM information_schema.statistics
           WHERE table_schema = DATABASE() AND table_name = 'images_hashes' AND index_name = 'upload_thumb'),
    'DO 0',
    'ALTER TABLE `images_hashes` ADD INDEX `upload_thumb` (`thumb_hash`,`thumb_size`), ALGORITHM=INPLACE, LOCK=NONE'
);
PREPARE quiltsco_index FROM @quiltsco_ddl;
EXECUTE quiltsco_index;
DEALLOCATE PREPARE quiltsco_index;

SET @quiltsco_ddl = IF(
    EXISTS(SELECT 1 FROM information_schema.statistics
           WHERE table_schema = DATABASE() AND table_name = 'images_hashes' AND index_name = 'upload_original'),
    'DO 0',
    'ALTER TABLE `images_hashes` ADD INDEX `upload_original` (`original_hash`,`original_size`), ALGORITHM=INPLACE, LOCK=NONE'
);
PREPARE quiltsco_index FROM @quiltsco_ddl;
EXECUTE quiltsco_index;
DEALLOCATE PREPARE quiltsco_index;

SET @quiltsco_ddl = IF(
    EXISTS(SELECT 1 FROM information_schema.statistics
           WHERE table_schema = DATABASE() AND table_name = 'images' AND index_name = 'gallery_recent'),
    'DO 0',
    'ALTER TABLE `images` ADD INDEX `gallery_recent` (`posted_on`,`id`), ALGORITHM=INPLACE, LOCK=NONE'
);
PREPARE quiltsco_index FROM @quiltsco_ddl;
EXECUTE quiltsco_index;
DEALLOCATE PREPARE quiltsco_index;

SET @quiltsco_ddl = IF(
    EXISTS(SELECT 1 FROM information_schema.statistics
           WHERE table_schema = DATABASE() AND table_name = 'quilts' AND index_name = 'quilts_by_status'),
    'DO 0',
    'ALTER TABLE `quilts` ADD INDEX `quilts_by_status` (`finished`,`modified_on`,`id`), ALGORITHM=INPLACE, LOCK=NONE'
);
PREPARE quiltsco_index FROM @quiltsco_ddl;
EXECUTE quiltsco_index;
DEALLOCATE PREPARE quiltsco_index;
SET @quiltsco_ddl = NULL;
SET SESSION sql_mode = @quiltsco_original_mode;
SET @quiltsco_original_mode = NULL;
