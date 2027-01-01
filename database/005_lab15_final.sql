-- MaturaKorki — Lab 15: upload avatara i przypomnienia CRON.
-- Na świeżej bazie kolumny są również w 001_schema.sql; migracja jest
-- bezpieczna do uruchomienia na istniejącej bazie.

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS avatar_path VARCHAR(255);

ALTER TABLE bookings
    ADD COLUMN IF NOT EXISTS scheduled_at TIMESTAMPTZ;

ALTER TABLE bookings
    ADD COLUMN IF NOT EXISTS reminder_sent_at TIMESTAMPTZ;

CREATE INDEX IF NOT EXISTS idx_bookings_reminder
    ON bookings (scheduled_at)
    WHERE reminder_sent_at IS NULL;
