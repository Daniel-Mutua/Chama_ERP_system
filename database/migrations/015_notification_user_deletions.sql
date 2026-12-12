USE chama;

CREATE TABLE IF NOT EXISTS notification_deletions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    notification_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    chama_id BIGINT UNSIGNED NOT NULL,
    deleted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_notification_deletions_user_notification (notification_id, user_id),
    KEY idx_notification_deletions_user_chama (user_id, chama_id, deleted_at),
    CONSTRAINT fk_notification_deletions_notification FOREIGN KEY (notification_id) REFERENCES notifications(id) ON DELETE CASCADE,
    CONSTRAINT fk_notification_deletions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_notification_deletions_chama FOREIGN KEY (chama_id) REFERENCES chamas(id) ON DELETE CASCADE
);
