-- ─────────────────────────────────────────────────────────────────
--  AcadCode — MySQL Schema
--  Run this ONCE in your InfinityFree phpMyAdmin to set up the DB.
--  phpMyAdmin → select your database → SQL tab → paste & run.
-- ─────────────────────────────────────────────────────────────────

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ─── users ───────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `username`      VARCHAR(24)     NOT NULL,
  `email`         VARCHAR(160)    NOT NULL,
  `password_hash` VARCHAR(255)    NOT NULL,
  `streak`        SMALLINT        NOT NULL DEFAULT 0,
  `created_at`    DATETIME        NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_username` (`username`),
  UNIQUE KEY `uq_email`    (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─── sessions ────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `sessions` (
  `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED  NOT NULL,
  `token`      CHAR(64)      NOT NULL,
  `expires_at` DATETIME      NOT NULL,
  `created_at` DATETIME      NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_token`  (`token`),
  KEY        `idx_uid`   (`user_id`),
  CONSTRAINT `fk_sess_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─── scores ──────────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `scores` (
  `id`               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`          INT UNSIGNED  NOT NULL,
  `score`            TINYINT       NOT NULL,
  `total_questions`  TINYINT       NOT NULL DEFAULT 10,
  `submitted_at`     DATETIME      NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_user_date` (`user_id`, `submitted_at`),
  CONSTRAINT `fk_score_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;
