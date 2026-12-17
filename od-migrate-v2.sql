-- Migration script: converts an existing database to the "v2" schema.
-- Written for MariaDB ("ADD COLUMN IF NOT EXISTS" makes it safe to run twice).
-- It only adds columns, so the data already present is kept as is.
-- The database is the one given in the command (no database's name is written here):
--     mysql -u <user> -p <database> < od-migrate-v2.sql
-- It can also be imported from phpMyAdmin, after selecting the database.

-- Sessions: indicates whether a statistician will be present.
ALTER TABLE sessions
    ADD COLUMN IF NOT EXISTS statistician BOOLEAN NOT NULL DEFAULT FALSE;

-- Appointments:
--   - requests for a microscopist and/or a statistician,
--   - index of the Redmine ticket associated with the visit,
--   - username of the engineer who confirmed the presence of the user.
ALTER TABLE appointments
    ADD COLUMN IF NOT EXISTS want_microscopist BOOLEAN      NOT NULL DEFAULT FALSE,
    ADD COLUMN IF NOT EXISTS want_statistician BOOLEAN      NOT NULL DEFAULT FALSE,
    ADD COLUMN IF NOT EXISTS redmine_ticket    INT UNSIGNED          DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS validated_by      VARCHAR(100)          DEFAULT NULL;

-- New appointments are not considered as "present" until an engineer confirms it.
ALTER TABLE appointments
    ALTER COLUMN has_come SET DEFAULT FALSE;

-- Presences confirmed before this migration have no known validator.
UPDATE appointments
    SET validated_by = 'unknown'
    WHERE has_come = TRUE AND canceled = FALSE AND validated_by IS NULL
      AND session_id <= CURDATE();

-- Appointments of sessions that didn't take place yet can't have been confirmed:
-- if they are marked as present, it comes from the old default value (TRUE).
UPDATE appointments
    SET has_come = FALSE
    WHERE has_come = TRUE AND validated_by IS NULL
      AND session_id > CURDATE();
