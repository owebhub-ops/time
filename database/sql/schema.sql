-- ============================================================================
-- OWH Time — MySQL 8 / MariaDB 10.6+ schema
-- Strict, explicit, no implicit defaults for critical tz data.
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------------
-- cities
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cities` (
    `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug`             VARCHAR(64)  NOT NULL,
    `name`             VARCHAR(128) NOT NULL,
    `country_code`     CHAR(2)      NOT NULL,
    `country_name`     VARCHAR(128) NOT NULL,
    `iana_timezone`    VARCHAR(64)  NOT NULL,
    `latitude`         DECIMAL(9,6)     NULL DEFAULT NULL,
    `longitude`        DECIMAL(9,6)     NULL DEFAULT NULL,
    `population`       INT UNSIGNED     NULL DEFAULT NULL,
    `is_featured`      TINYINT(1)   NOT NULL DEFAULT 0,
    `business_start`   TINYINT UNSIGNED NOT NULL DEFAULT 9,
    `business_end`     TINYINT UNSIGNED NOT NULL DEFAULT 18,
    `created_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                    ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_cities_slug` (`slug`),
    UNIQUE KEY `uq_cities_name_country` (`name`, `country_code`),
    KEY `idx_cities_iana` (`iana_timezone`),
    KEY `idx_cities_country` (`country_code`),
    KEY `idx_cities_featured` (`is_featured`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- timezones (mirror of PHP DateTimeZone::listIdentifiers())
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `timezones` (
    `id`                        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `iana_name`                 VARCHAR(64)  NOT NULL,
    `abbreviation`              VARCHAR(16)      NULL DEFAULT NULL,
    `current_utc_offset_minutes` SMALLINT     NOT NULL DEFAULT 0,
    `observes_dst`              TINYINT(1)   NOT NULL DEFAULT 0,
    `region`                    VARCHAR(32)  NOT NULL DEFAULT '',
    `updated_at`                DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                             ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_timezones_iana` (`iana_name`),
    KEY `idx_timezones_region` (`region`),
    KEY `idx_timezones_dst` (`observes_dst`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- timezone_abbreviations (historical; populated from tz db, v1.1)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `timezone_abbreviations` (
    `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `timezone_iana`      VARCHAR(64)  NOT NULL,
    `abbreviation`       VARCHAR(16)  NOT NULL,
    `is_dst`             TINYINT(1)   NOT NULL DEFAULT 0,
    `utc_offset_minutes` SMALLINT     NOT NULL,
    `valid_from`         DATETIME         NULL DEFAULT NULL,
    `valid_to`           DATETIME         NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_tzabbr_iana` (`timezone_iana`),
    KEY `idx_tzabbr_valid` (`valid_from`, `valid_to`),
    CONSTRAINT `fk_tzabbr_tz`
        FOREIGN KEY (`timezone_iana`)
        REFERENCES `timezones` (`iana_name`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- users (extends framework's existing users table — add columns if absent)
-- NOTE: framework may already provide `users`. This is a safe extension.
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `email`          VARCHAR(190) NOT NULL,
    `password_hash`  VARCHAR(255) NOT NULL,
    `name`           VARCHAR(128)     NULL DEFAULT NULL,
    `role`           ENUM('user','pro','admin') NOT NULL DEFAULT 'user',
    `is_active`      TINYINT(1)   NOT NULL DEFAULT 1,
    `email_verified_at` DATETIME      NULL DEFAULT NULL,
    `email_verify_token_hash` CHAR(64) NULL DEFAULT NULL,
    `email_verify_expires_at` DATETIME NULL DEFAULT NULL,
    `last_login_at`  DATETIME         NULL DEFAULT NULL,
    `remember_token` VARCHAR(100)     NULL DEFAULT NULL,
    `created_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                   ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Framework AuthService: brute-force lockout + remember-me tokens.
CREATE TABLE IF NOT EXISTS `login_attempts` (
    `id`           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `email`        VARCHAR(190) NOT NULL DEFAULT '',
    `ip`           VARCHAR(45)  NOT NULL DEFAULT '',
    `success`      TINYINT(1)   NOT NULL DEFAULT 0,
    `attempted_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_login_attempts_email_time` (`email`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `remember_tokens` (
    `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`       INT UNSIGNED NOT NULL,
    `token_hash`    CHAR(64)     NOT NULL,
    `expires_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_at`    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_remember_token_hash` (`token_hash`),
    KEY `idx_remember_user` (`user_id`),
    CONSTRAINT `fk_remember_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- NOTE for upgrades of an older `users` table: add is_active TINYINT(1) NOT NULL DEFAULT 1,
-- last_login_at DATETIME NULL, email_verify_token_hash CHAR(64) NULL,
-- email_verify_expires_at DATETIME NULL (MySQL has no ADD COLUMN IF NOT EXISTS).

CREATE TABLE IF NOT EXISTS `password_resets` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `email`      VARCHAR(190) NOT NULL,
    `token_hash` CHAR(64)     NOT NULL,   -- sha256 of token
    `expires_at` DATETIME     NOT NULL,
    `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_pr_email` (`email`),
    KEY `idx_pr_expires` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- saved_plans (guest plans allowed → nullable user_id, short slug)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `saved_plans` (
    `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`      INT UNSIGNED     NULL DEFAULT NULL,
    `slug`         VARCHAR(32)  NOT NULL,
    `cities_json`  JSON         NOT NULL,
    `hours_start`  TINYINT UNSIGNED NOT NULL DEFAULT 9,
    `hours_end`    TINYINT UNSIGNED NOT NULL DEFAULT 18,
    `notes`        VARCHAR(500)     NULL DEFAULT NULL,
    `created_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `expires_at`   DATETIME         NULL DEFAULT NULL,   -- NULL = never
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_saved_plans_slug` (`slug`),
    KEY `idx_saved_plans_user` (`user_id`),
    KEY `idx_saved_plans_expires` (`expires_at`),
    CONSTRAINT `fk_saved_plans_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- saved_clocks (per-user timezone lists)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `saved_clocks` (
    `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`            INT UNSIGNED NOT NULL,
    `label`              VARCHAR(64)  NOT NULL DEFAULT 'Default',
    `cities_json`        JSON         NOT NULL,
    `display_format_12h` TINYINT(1)   NOT NULL DEFAULT 1,
    `created_at`         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                     ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_saved_clocks_user` (`user_id`),
    CONSTRAINT `fk_saved_clocks_user`
        FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- conversion_events (anonymized analytics)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `conversion_events` (
    `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `from_iana`      VARCHAR(64)  NOT NULL,
    `to_ianas_json`  JSON         NOT NULL,
    `source_ts`      DATETIME         NULL DEFAULT NULL,
    `ip_hash`        CHAR(64)         NULL DEFAULT NULL,
    `user_agent_hash` CHAR(64)        NULL DEFAULT NULL,
    `created_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_conv_from` (`from_iana`),
    KEY `idx_conv_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- plan_events (analytics for planner)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `plan_events` (
    `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug`           VARCHAR(32)      NULL DEFAULT NULL,
    `cities_json`    JSON         NOT NULL,
    `slots_suggested` JSON            NULL DEFAULT NULL,
    `created_at`     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_plan_events_created` (`created_at`),
    KEY `idx_plan_events_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- optional: holidays per country (v1.1)
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `holidays` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `country_code`  CHAR(2)      NOT NULL,
    `holiday_date`  DATE         NOT NULL,
    `name`          VARCHAR(128) NOT NULL,
    `is_optional`   TINYINT(1)   NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `idx_holidays_cc_date` (`country_code`, `holiday_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;