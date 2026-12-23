ALTER TABLE `user_spreadsheets`
    DROP INDEX `user_spreadsheets_spreadsheet_id_unique`,
    ADD UNIQUE INDEX `user_spreadsheets_user_id_spreadsheet_id_unique` (`user_id`, `spreadsheet_id`);

INSERT INTO `migrations` (`migration`, `batch`)
SELECT
    '2026_12_18_170000_allow_spreadsheets_to_be_shared',
    COALESCE(MAX(`batch`), 0) + 1
FROM `migrations`
WHERE NOT EXISTS (
    SELECT 1
    FROM `migrations`
    WHERE `migration` = '2026_12_18_170000_allow_spreadsheets_to_be_shared'
);
