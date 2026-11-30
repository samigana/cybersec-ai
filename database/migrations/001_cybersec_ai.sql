-- =====================================================================
-- CYBERSEC AI — Migration 001
--
-- Upgrades an existing database created with the first version of
-- database/schema.sql. Safe to run several times (idempotent) and
-- non-destructive: it only ADDS columns/indexes, relaxes one NOT NULL
-- constraint, and rebrands text that still holds the original seeded
-- placeholder values. Values already edited by organizers are kept.
--
-- Run as an administrative MySQL user (ALTER privilege required):
--   C:\xampp\mysql\bin\mysql.exe -u root -p cybersec2027 < database\migrations\001_cybersec_ai.sql
-- =====================================================================

-- ---------------------------------------------------------------------
-- conference_info: subtitle, public contact e-mail, social media links
-- (editable from the organizer area instead of the config file).
-- ---------------------------------------------------------------------
ALTER TABLE conference_info
  ADD COLUMN IF NOT EXISTS sous_titre     VARCHAR(200) NOT NULL DEFAULT '' AFTER titre,
  ADD COLUMN IF NOT EXISTS email_contact  VARCHAR(190) NOT NULL DEFAULT '' AFTER capacite_max,
  ADD COLUMN IF NOT EXISTS lien_linkedin  VARCHAR(255) NOT NULL DEFAULT '' AFTER email_contact,
  ADD COLUMN IF NOT EXISTS lien_x         VARCHAR(255) NOT NULL DEFAULT '' AFTER lien_linkedin,
  ADD COLUMN IF NOT EXISTS lien_youtube   VARCHAR(255) NOT NULL DEFAULT '' AFTER lien_x,
  ADD COLUMN IF NOT EXISTS lien_facebook  VARCHAR(255) NOT NULL DEFAULT '' AFTER lien_youtube,
  ADD COLUMN IF NOT EXISTS lien_instagram VARCHAR(255) NOT NULL DEFAULT '' AFTER lien_facebook;

-- ---------------------------------------------------------------------
-- intervenants: professional role, institution, demonstration flag.
-- ---------------------------------------------------------------------
ALTER TABLE intervenants
  ADD COLUMN IF NOT EXISTS fonction      VARCHAR(150) NOT NULL DEFAULT '' AFTER prenom,
  ADD COLUMN IF NOT EXISTS etablissement VARCHAR(200) NOT NULL DEFAULT '' AFTER fonction,
  ADD COLUMN IF NOT EXISTS est_demo      TINYINT(1)   NOT NULL DEFAULT 0 AFTER sujet_intervention;

-- ---------------------------------------------------------------------
-- organisateurs: demonstration flag for sample team profiles.
-- ---------------------------------------------------------------------
ALTER TABLE organisateurs
  ADD COLUMN IF NOT EXISTS est_demo TINYINT(1) NOT NULL DEFAULT 0 AFTER afficher_sur_site;

-- ---------------------------------------------------------------------
-- programme: sessions are attached to a conference DAY NUMBER (1, 2, ...).
-- The calendar date is derived from the conference start date, so the
-- program can be prepared before the official dates are announced.
-- date_session is kept (nullable) and synchronized by the application.
-- ---------------------------------------------------------------------
ALTER TABLE programme
  ADD COLUMN IF NOT EXISTS jour         TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER id,
  ADD COLUMN IF NOT EXISTS type_session ENUM('keynote','talk','workshop','panel','break','other')
                                        NOT NULL DEFAULT 'talk' AFTER titre,
  ADD COLUMN IF NOT EXISTS description  TEXT NULL AFTER type_session,
  ADD COLUMN IF NOT EXISTS est_demo     TINYINT(1) NOT NULL DEFAULT 0 AFTER salle,
  MODIFY COLUMN date_session DATE NULL;

-- Existing sessions (if any): day number = rank of their date.
UPDATE programme p
  JOIN (SELECT d.date_session, ROW_NUMBER() OVER (ORDER BY d.date_session) AS n
          FROM (SELECT DISTINCT date_session FROM programme WHERE date_session IS NOT NULL) d) r
    ON r.date_session = p.date_session
   SET p.jour = r.n
 WHERE p.jour = 1;

CREATE INDEX IF NOT EXISTS idx_programme_jour ON programme (jour, heure_debut);

-- ---------------------------------------------------------------------
-- messages_contact: read / unread management.
-- ---------------------------------------------------------------------
ALTER TABLE messages_contact
  ADD COLUMN IF NOT EXISTS lu TINYINT(1) NOT NULL DEFAULT 0 AFTER message;
CREATE INDEX IF NOT EXISTS idx_messages_lu ON messages_contact (lu, date_envoi);

-- ---------------------------------------------------------------------
-- New identity. Only fields still holding the ORIGINAL seeded values
-- are replaced; anything already edited by organizers is left alone.
-- Dates, venue and coordinates stay unknown ("To be announced").
-- ---------------------------------------------------------------------
UPDATE conference_info SET titre = 'CYBERSEC AI'
 WHERE id = 1 AND titre IN ('CyberSec 2027', 'CYBERSEC 2027', 'CyberSec2027');

UPDATE conference_info SET sous_titre = 'Securing the Digital Future'
 WHERE id = 1 AND sous_titre = '';

UPDATE conference_info
   SET theme = 'Cybersecurity in the Age of Artificial Intelligence: Threats, Defense and Digital Trust'
 WHERE id = 1 AND theme LIKE '[Placeholder]%';

UPDATE conference_info SET description = CONCAT(
  'CYBERSEC AI is an international conference dedicated to the meeting point of cybersecurity and artificial intelligence. It brings together researchers, security practitioners, educators and students to examine how AI is reshaping both cyber attacks and cyber defense.\n',
  'Over keynotes, technical talks, hands-on workshops and panel discussions, participants explore AI-powered threats, machine-learning-based detection, ethical hacking, digital forensics, Zero Trust architectures and the conditions for lasting digital trust.')
 WHERE id = 1 AND description LIKE '[Placeholder]%';

UPDATE conference_info SET contexte = CONCAT(
  'Artificial intelligence is now used on both sides of the security battle. Attackers automate reconnaissance, generate convincing phishing content and craft evasive malware, while defenders rely on machine learning to detect anomalies, triage alerts and respond faster than ever.\n',
  'This shift raises urgent questions: how can organizations trust AI-driven systems, protect the data these systems learn from, and train the professionals who will secure them? CYBERSEC AI offers a space where academia and industry can share research results, field experience and best practices on these questions.')
 WHERE id = 1 AND contexte LIKE '[Placeholder]%';

UPDATE conference_info SET objectifs = CONCAT(
  'Present recent research on AI-driven attacks and AI-based defense mechanisms\n',
  'Share field experience from security operations, incident response and penetration testing\n',
  'Assess the reliability, robustness and ethics of machine learning in security\n',
  'Train students and young professionals through hands-on workshops\n',
  'Strengthen collaboration between universities, research labs and industry\n',
  'Promote a culture of digital trust, privacy and responsible AI')
 WHERE id = 1 AND objectifs LIKE '[Placeholder]%';

UPDATE conference_info SET public_cible = CONCAT(
  'Researchers and PhD students in cybersecurity and artificial intelligence\n',
  'Security professionals: SOC analysts, pentesters, architects, CISOs\n',
  'Lecturers and educators in computer science and networks\n',
  'Undergraduate and master''s students in IT and data science\n',
  'Data protection officers and digital trust specialists\n',
  'Decision makers interested in AI and security strategy')
 WHERE id = 1 AND public_cible LIKE '[Placeholder]%';

UPDATE conference_info SET thematiques = CONCAT(
  'Artificial Intelligence in Cybersecurity\n',
  'AI-Powered Cyber Threats\n',
  'Machine Learning for Threat Detection\n',
  'Ethical Hacking and Penetration Testing\n',
  'Network Security\n',
  'Digital Forensics and Incident Response\n',
  'Zero Trust Architecture\n',
  'Data Privacy and Digital Trust\n',
  'Cloud Security\n',
  'Future of Cyber Defense')
 WHERE id = 1 AND thematiques LIKE '[Placeholder]%';

-- Unknown venue: empty values are displayed as "To be announced".
UPDATE conference_info SET lieu_nom = '' WHERE id = 1 AND lieu_nom LIKE '[Placeholder]%';
UPDATE conference_info SET adresse  = '' WHERE id = 1 AND adresse  LIKE '[Placeholder]%';

-- Social links: generic platform pages until the official accounts exist.
UPDATE conference_info
   SET lien_linkedin = 'https://www.linkedin.com/',
       lien_x        = 'https://x.com/',
       lien_youtube  = 'https://www.youtube.com/'
 WHERE id = 1 AND lien_linkedin = '' AND lien_x = '' AND lien_youtube = ''
   AND lien_facebook = '' AND lien_instagram = '';
