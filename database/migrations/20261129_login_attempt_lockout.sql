-- Login attempt throttling for the 10-minute username/IP lockout.
-- Apply once after database/hosp.sql.

CREATE TABLE IF NOT EXISTS login_attempts (
    attempt_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(80) NOT NULL,
    ip_address VARCHAR(45) NOT NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (attempt_id),
    KEY idx_login_attempts_lookup (username, ip_address, attempted_at)
) ENGINE=InnoDB;
