START TRANSACTION;

-- Deduplicate system_settings by keeping the latest updated_at per key
CREATE TEMPORARY TABLE tmp_system_settings AS
SELECT s.setting_key,
       SUBSTRING_INDEX(GROUP_CONCAT(s.setting_value ORDER BY s.updated_at DESC SEPARATOR '|||'), '|||', 1) AS setting_value,
       MAX(s.updated_at) AS updated_at
FROM system_settings s
GROUP BY s.setting_key;

DELETE FROM system_settings;

INSERT INTO system_settings(setting_key, setting_value, updated_at)
SELECT setting_key, setting_value, updated_at FROM tmp_system_settings;

DROP TEMPORARY TABLE tmp_system_settings;

-- Add unique index on setting_key
ALTER TABLE system_settings ADD UNIQUE KEY uniq_setting_key (setting_key);

COMMIT;
