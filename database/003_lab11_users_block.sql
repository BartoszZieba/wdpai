-- MaturaKorki — Lab 11: blokowanie kont użytkowników.
-- Na świeżej bazie kolumna istnieje już w 001_schema.sql; ten plik pozwala
-- bezpiecznie zastosować zmianę również na istniejącej bazie.

ALTER TABLE users
    ADD COLUMN IF NOT EXISTS is_blocked BOOLEAN NOT NULL DEFAULT FALSE;
