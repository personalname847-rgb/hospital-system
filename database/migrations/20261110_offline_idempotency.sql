-- Idempotency records for safe replay of offline reception and nursing requests.
-- Run once against an existing, valid hospital_system database.

CREATE TABLE IF NOT EXISTS api_idempotency (
    user_id INT UNSIGNED NOT NULL,
    endpoint VARCHAR(100) NOT NULL,
    idempotency_key CHAR(36) NOT NULL,
    request_hash CHAR(64) NOT NULL,
    response_status SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    resource_id BIGINT UNSIGNED NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, endpoint, idempotency_key),
    KEY idx_api_idempotency_created_at (created_at),
    CONSTRAINT fk_api_idempotency_user
        FOREIGN KEY (user_id) REFERENCES users (user_id)
        ON DELETE CASCADE
) ENGINE=InnoDB;
