-- =====================================================================
-- CYBERSEC AI — Migration 003: confirmed event details
--
-- * Dates: 6–7 December 2026 (Day 1 opens 08:30, Day 2 closes 16:30).
-- * Venue: Université Constantine 2 – Abdelhamid Mehri, with its address
--   and map coordinates (OpenStreetMap way 198095065).
-- * Organizing team: the demo members are replaced by the real team
--   (Sami GANA, Youcef KAABI, Ayoub AOUMAR). Organizer login accounts
--   (afficher_sur_site = 0) are not touched.
--
-- Run as an administrative MySQL user:
--   C:\xampp\mysql\bin\mysql.exe -u root -p cybersec2027 < database\migrations\003_event_details.sql
-- =====================================================================

SET NAMES utf8mb4;

UPDATE conference_info
   SET date_debut = '2026-12-06 08:30:00',
       date_fin   = '2026-12-07 16:30:00',
       lieu_nom   = 'Université Constantine 2 – Abdelhamid Mehri',
       adresse    = 'Nouvelle ville Ali Mendjeli, BP 67A\nLa Nouvelle Ville Ali Mendjeli, 25016 Constantine\nAlgérie',
       latitude   = 36.245614,
       longitude  = 6.568909
 WHERE id = 1;

-- Session dates are derived from the conference start (same rule as
-- sync_session_dates() in includes/functions.php).
UPDATE programme p CROSS JOIN conference_info c
   SET p.date_session = IF(c.date_debut IS NULL, NULL,
                           DATE_ADD(DATE(c.date_debut), INTERVAL (p.jour - 1) DAY))
 WHERE c.id = 1;

-- Organizing team shown on the site.
DELETE FROM organisateurs WHERE est_demo = 1;

INSERT INTO organisateurs (nom, prenom, fonction, etablissement, ordre_affichage, afficher_sur_site, est_demo)
SELECT * FROM (
          SELECT 'GANA' AS nom, 'Sami' AS prenom, 'Organizing Committee' AS fonction,
                 'Université Constantine 2 – Abdelhamid Mehri' AS etablissement, 1 AS ordre, 1 AS shown, 0 AS demo
UNION ALL SELECT 'KAABI', 'Youcef', 'Organizing Committee', 'Université Constantine 2 – Abdelhamid Mehri', 2, 1, 0
UNION ALL SELECT 'AOUMAR', 'Ayoub', 'Organizing Committee', 'Université Constantine 2 – Abdelhamid Mehri', 3, 1, 0
) AS t
WHERE NOT EXISTS (SELECT 1 FROM organisateurs o
                   WHERE o.nom = t.nom AND o.prenom = t.prenom AND o.afficher_sur_site = 1);
