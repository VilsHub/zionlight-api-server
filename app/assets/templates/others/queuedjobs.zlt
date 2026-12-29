-- Table name:queuedjobs
CREATE TABLE `queuedjobs` (
    `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `job`           VARCHAR(100) NOT NULL,
    `data`          MEDIUMTEXT NOT NULL,
    `max_tries`     INT UNSIGNED NOT NULL,
    `wait`          INT UNSIGNED NOT NULL,
    `timeout`       INT UNSIGNED NOT NULL,
    `tries`         INT UNSIGNED NOT NULL DEFAULT 0,
    `added_at`      BIGINT NOT NULL,
    `run_at`        BIGINT NOT NULL,
    `taken_by`      CHAR(32) NULL,
    `failed_at`     BIGINT NULL,
    `error`         TEXT NULL,
    KEY `waiting` (`failed_at`, `run_at`),
    KEY `taken` (`taken_by`)
) DEFAULT CHARSET = utf8mb4