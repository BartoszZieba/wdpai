-- MaturaKorki — Lab 12: audyt prób logowania i limitowanie prób.
-- Na świeżej bazie tabela jest również w 001_schema.sql; ten plik pozwala
-- bezpiecznie zastosować zmianę na istniejącej bazie.

CREATE TABLE IF NOT EXISTS login_attempts (
    id           BIGSERIAL PRIMARY KEY,
    email        VARCHAR(255) NOT NULL DEFAULT '',
    ip_address   VARCHAR(45) NOT NULL DEFAULT '',
    success      BOOLEAN NOT NULL DEFAULT FALSE,
    attempted_at TIMESTAMPTZ NOT NULL DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE login_attempts
    ALTER COLUMN email TYPE VARCHAR(255);

CREATE INDEX IF NOT EXISTS idx_login_attempts_email_time
    ON login_attempts (LOWER(email), attempted_at DESC);

CREATE INDEX IF NOT EXISTS idx_login_attempts_ip_time
    ON login_attempts (ip_address, attempted_at DESC);

CREATE INDEX IF NOT EXISTS idx_login_attempts_time
    ON login_attempts (attempted_at DESC);
