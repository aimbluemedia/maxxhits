-- ============================================================
--  MIGRATION: Daily reports module (safe on a live database —
--  creates three new tables, touches nothing else).
--  Fresh installs get these from sql/maxxhits-schema.sql.
-- ============================================================

CREATE TABLE IF NOT EXISTS report_channels (
  id         VARCHAR(36)  NOT NULL,
  brand_id   VARCHAR(36)  NOT NULL,
  title      VARCHAR(100) NOT NULL COMMENT 'Platform / channel name, e.g. Instagram',
  account    VARCHAR(255) NOT NULL COMMENT 'Account or handle',
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_channel (brand_id, title, account),
  CONSTRAINT fk_repch_brand FOREIGN KEY (brand_id) REFERENCES brands (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS report_channel_days (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  channel_id  VARCHAR(36)  NOT NULL,
  report_date DATE         NOT NULL,
  views       BIGINT UNSIGNED DEFAULT NULL,
  likes       BIGINT UNSIGNED DEFAULT NULL,
  comments    BIGINT UNSIGNED DEFAULT NULL,
  shares      BIGINT UNSIGNED DEFAULT NULL,
  clicks      BIGINT UNSIGNED DEFAULT NULL,
  followers   BIGINT UNSIGNED DEFAULT NULL,
  source      VARCHAR(50)  NOT NULL DEFAULT 'manual',
  updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_channel_day (channel_id, report_date),
  CONSTRAINT fk_repday_channel FOREIGN KEY (channel_id) REFERENCES report_channels (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS report_posts (
  id          VARCHAR(36)  NOT NULL,
  channel_id  VARCHAR(36)  NOT NULL,
  report_date DATE         NOT NULL,
  title       VARCHAR(500) NOT NULL,
  ref         VARCHAR(190) NOT NULL COMMENT 'Post URL or external ID',
  views       BIGINT UNSIGNED DEFAULT NULL,
  likes       BIGINT UNSIGNED DEFAULT NULL,
  comments    BIGINT UNSIGNED DEFAULT NULL,
  shares      BIGINT UNSIGNED DEFAULT NULL,
  clicks      BIGINT UNSIGNED DEFAULT NULL,
  source      VARCHAR(50)  NOT NULL DEFAULT 'manual',
  updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_post_day (channel_id, report_date, ref),
  CONSTRAINT fk_reppost_channel FOREIGN KEY (channel_id) REFERENCES report_channels (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
