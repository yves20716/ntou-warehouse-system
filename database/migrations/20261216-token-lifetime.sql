-- Stop web and CLI writers first. Run from a fresh mysql session without --force.
SET time_zone = '+08:00';
DELIMITER //
DROP PROCEDURE IF EXISTS migrate_token_lifetime_20261216//
CREATE PROCEDURE migrate_token_lifetime_20261216()
BEGIN
    IF NOT EXISTS (SELECT 1 FROM information_schema.columns
                   WHERE table_schema=DATABASE() AND table_name='account_tokens'
                     AND column_name='created_at' AND data_type='datetime'
                     AND is_nullable='NO' AND column_default='CURRENT_TIMESTAMP') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Check account_tokens.created_at before upgrading';
    END IF;
    IF EXISTS (SELECT 1 FROM information_schema.columns
               WHERE table_schema=DATABASE() AND table_name='account_tokens' AND column_name='expires_at') THEN
        -- Preserve all existing use/revocation timestamps. Never round a shorter lifetime up.
        UPDATE account_tokens AS t
        JOIN users AS u ON u.id=t.user_id
        LEFT JOIN employees AS e ON e.id=u.employee_id
        SET t.used_at=CURRENT_TIMESTAMP
        WHERE t.used_at IS NULL AND (
            t.expires_at IS NULL OR t.expires_at <= CURRENT_TIMESTAMP
            OR t.created_at > CURRENT_TIMESTAMP
            OR DATE_ADD(t.created_at, INTERVAL 30 MINUTE) IS NULL
            OR t.expires_at < DATE_ADD(t.created_at, INTERVAL 30 MINUTE)
            OR t.auth_version <> u.auth_version
            OR (u.employee_id IS NOT NULL AND NOT (e.employment_status <=> 'active'))
            OR NOT ((t.purpose='activate' AND u.status='pending' AND u.password_set_at IS NULL)
                 OR (t.purpose='reset' AND u.status='active' AND u.password_set_at IS NOT NULL))
        );
        -- ALTER implicitly commits the preceding revocations, even if the DDL fails.
        ALTER TABLE account_tokens DROP COLUMN expires_at;
    END IF;
END//
CALL migrate_token_lifetime_20261216()//
DROP PROCEDURE migrate_token_lifetime_20261216//
DELIMITER ;
