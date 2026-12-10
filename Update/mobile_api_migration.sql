-- Vermont Resto mobile API: additive tables only (prefix mob_).
-- Idempotent: safe to run more than once. Never alters a CI3 table.
-- Live servers: run through the one-time PHP runner (see vermont-restro-2 deploy notes),
-- a copy lives at vermont-restro-2/Update/mobile_api_migration.sql.

CREATE TABLE IF NOT EXISTS mob_devices (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id INT NOT NULL,
  device_id VARCHAR(64) NOT NULL,
  name VARCHAR(100) NULL,
  platform VARCHAR(16) NOT NULL,
  status VARCHAR(16) NOT NULL DEFAULT 'active',
  paired_by INT NOT NULL,
  last_seen_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_mob_devices_company_device (company_id, device_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mob_refresh_tokens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  company_id INT NOT NULL,
  device_id VARCHAR(64) NOT NULL,
  family_id CHAR(36) NOT NULL,
  token_hash CHAR(64) NOT NULL,
  outlet_id INT NULL,
  counter_id INT NULL,
  expires_at DATETIME NOT NULL,
  revoked_at DATETIME NULL,
  replaced_by BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_mob_refresh_hash (token_hash),
  KEY ix_mob_refresh_user (user_id),
  KEY ix_mob_refresh_family (family_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mob_login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  identifier VARCHAR(100) NOT NULL,
  device_id VARCHAR(64) NULL,
  ip VARCHAR(45) NULL,
  success TINYINT(1) NOT NULL,
  created_at DATETIME NOT NULL,
  KEY ix_mob_login_ident_time (identifier, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mob_idempotency_keys (
  idem_key CHAR(36) NOT NULL,
  user_id INT NOT NULL,
  endpoint VARCHAR(100) NOT NULL,
  request_hash CHAR(64) NOT NULL,
  status VARCHAR(16) NOT NULL,
  response_code SMALLINT NULL,
  response_body MEDIUMTEXT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (idem_key, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mob_schema_migrations (
  name VARCHAR(100) NOT NULL PRIMARY KEY,
  applied_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
