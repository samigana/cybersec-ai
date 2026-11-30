-- =====================================================================
-- CYBERSEC AI — Migration 002: participant accounts
--
-- Adds a password to registrations so that each registrant gets a
-- personal account (log in, see the status of their registration).
-- NULL = registration created before accounts existed (no password yet;
-- set one with setup/set_participant_password.php).
--
-- Idempotent and non-destructive. Run as an administrative MySQL user:
--   C:\xampp\mysql\bin\mysql.exe -u root -p cybersec2027 < database\migrations\002_participant_accounts.sql
-- =====================================================================

ALTER TABLE inscriptions
  ADD COLUMN IF NOT EXISTS password_hash VARCHAR(255) NULL AFTER conditions_acceptees;
