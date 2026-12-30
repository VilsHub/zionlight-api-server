-- Table name:apitokens
CREATE TABLE `apitokens` (
    `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `user_id`       VARCHAR(64) NOT NULL,
    `name`          VARCHAR(100) NOT NULL,
    `can`           TEXT NOT NULL,
    `hash`          CHAR(64) NOT NULL,
    `added_at`      BIGINT NOT NULL,
    `ends_at`       BIGINT NULL,
    `used_at`       BIGINT NULL,
    KEY `user` (`user_id`),
    KEY `ends` (`ends_at`)
) DEFAULT CHARSET = utf8mb4