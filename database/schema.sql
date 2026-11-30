-- =====================================================================
-- CYBERSEC AI — Conference Website
-- Database initialization script (MySQL / MariaDB, InnoDB, utf8mb4)
--
-- Run as an administrative MySQL user, e.g.:
--   C:\xampp\mysql\bin\mysql.exe -u root -p < database\schema.sql
--
-- The script is idempotent: it never drops tables or data.
-- It does NOT create any organizer account: use setup/create_organizer.php.
-- Optional demonstration content: database/demo_data.sql.
-- Upgrading a database created by an older version of this file:
--   database/migrations/001_cybersec_ai.sql
-- =====================================================================

CREATE DATABASE IF NOT EXISTS cybersec2027
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE cybersec2027;

-- ---------------------------------------------------------------------
-- organisateurs
-- Members of the organizing team displayed on the public site (§3.1).
-- A member who has email + password_hash can also log into the
-- organizer area (§3.10). Login accounts are created only via the CLI
-- script setup/create_organizer.php (password_hash()).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS organisateurs (
  id                INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  nom               VARCHAR(100)      NOT NULL,
  prenom            VARCHAR(100)      NOT NULL,
  email             VARCHAR(190)      NULL,
  password_hash     VARCHAR(255)      NULL,
  fonction          VARCHAR(150)      NOT NULL DEFAULT '',
  etablissement     VARCHAR(200)      NOT NULL DEFAULT '',
  photo             VARCHAR(255)      NULL,
  ordre_affichage   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  afficher_sur_site TINYINT(1)        NOT NULL DEFAULT 1,
  est_demo          TINYINT(1)        NOT NULL DEFAULT 0,
  created_at        DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_organisateurs_email (email),
  KEY idx_organisateurs_affichage (afficher_sur_site, ordre_affichage),
  CONSTRAINT chk_organisateurs_login CHECK (password_hash IS NULL OR email IS NOT NULL),
  CONSTRAINT chk_organisateurs_flag  CHECK (afficher_sur_site IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- conference_info
-- Single-row table (id = 1) holding the general conference information
-- editable from the organizer area (§3.10). Its row is also used as the
-- lock (SELECT ... FOR UPDATE) that serializes capacity-sensitive
-- operations (registrations, status changes, waiting-list promotion).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS conference_info (
  id            TINYINT UNSIGNED NOT NULL DEFAULT 1,
  titre         VARCHAR(200)     NOT NULL,
  sous_titre    VARCHAR(200)     NOT NULL DEFAULT '',
  theme         VARCHAR(255)     NOT NULL,
  description   TEXT             NOT NULL,
  contexte      TEXT             NOT NULL,
  objectifs     TEXT             NOT NULL,
  public_cible  TEXT             NOT NULL,
  thematiques   TEXT             NOT NULL,
  date_debut    DATETIME         NULL,
  date_fin      DATETIME         NULL,
  lieu_nom      VARCHAR(200)     NOT NULL DEFAULT '',
  adresse       VARCHAR(255)     NOT NULL DEFAULT '',
  latitude      DECIMAL(9,6)     NULL,
  longitude     DECIMAL(9,6)     NULL,
  capacite_max  INT UNSIGNED     NOT NULL,
  email_contact  VARCHAR(190)    NOT NULL DEFAULT '',
  lien_linkedin  VARCHAR(255)    NOT NULL DEFAULT '',
  lien_x         VARCHAR(255)    NOT NULL DEFAULT '',
  lien_youtube   VARCHAR(255)    NOT NULL DEFAULT '',
  lien_facebook  VARCHAR(255)    NOT NULL DEFAULT '',
  lien_instagram VARCHAR(255)    NOT NULL DEFAULT '',
  updated_at    DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT chk_conf_single_row CHECK (id = 1),
  CONSTRAINT chk_conf_dates      CHECK (date_debut IS NULL OR date_fin IS NULL OR date_fin >= date_debut),
  CONSTRAINT chk_conf_latitude   CHECK (latitude  IS NULL OR latitude  BETWEEN -90  AND 90),
  CONSTRAINT chk_conf_longitude  CHECK (longitude IS NULL OR longitude BETWEEN -180 AND 180),
  CONSTRAINT chk_conf_coords     CHECK ((latitude IS NULL) = (longitude IS NULL)),
  CONSTRAINT chk_conf_capacity   CHECK (capacite_max > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- intervenants (speakers, §3.3)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS intervenants (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom                VARCHAR(100) NOT NULL,
  prenom             VARCHAR(100) NOT NULL,
  fonction           VARCHAR(150) NOT NULL DEFAULT '',
  etablissement      VARCHAR(200) NOT NULL DEFAULT '',
  photo              VARCHAR(255) NULL,
  biographie         TEXT         NOT NULL,
  sujet_intervention VARCHAR(255) NOT NULL,
  est_demo           TINYINT(1)   NOT NULL DEFAULT 0,
  created_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_intervenants_nom (nom, prenom)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- programme (sessions, §3.2)
-- Sessions belong to a conference DAY NUMBER (jour = 1, 2, ...); the
-- calendar date is derived from conference_info.date_debut and copied
-- into date_session by the application (NULL while dates are unknown).
-- Deleting a speaker keeps the session but unlinks the speaker.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS programme (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  jour            TINYINT UNSIGNED NOT NULL DEFAULT 1,
  date_session    DATE         NULL,
  heure_debut     TIME         NOT NULL,
  heure_fin       TIME         NULL,
  titre           VARCHAR(255) NOT NULL,
  type_session    ENUM('keynote','talk','workshop','panel','break','other') NOT NULL DEFAULT 'talk',
  description     TEXT         NULL,
  intervenant_id  INT UNSIGNED NULL,
  salle           VARCHAR(100) NOT NULL,
  est_demo        TINYINT(1)   NOT NULL DEFAULT 0,
  created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_programme_horaire (date_session, heure_debut),
  KEY idx_programme_jour (jour, heure_debut),
  KEY idx_programme_intervenant (intervenant_id),
  CONSTRAINT fk_programme_intervenant
    FOREIGN KEY (intervenant_id) REFERENCES intervenants (id)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT chk_programme_heures CHECK (heure_fin IS NULL OR heure_fin > heure_debut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- inscriptions (registrations, §3.8 / §3.9 / §3.10 / bonus §3.11)
--
-- statut:
--   en_attente    = Pending    (counts toward capacity)
--   confirmee     = Confirmed  (counts toward capacity)
--   refusee       = Rejected   (does NOT count)
--   liste_attente = Waiting list (bonus; does NOT count; ordered by
--                   date_inscription, id)
--   desistee      = Withdrawn  (bonus; does NOT count)
--
-- Remaining places = capacite_max - COUNT(statut IN ('en_attente','confirmee'))
-- certificat_path stores only the relative path of the uploaded file.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS inscriptions (
  id                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom                   VARCHAR(100) NOT NULL,
  prenom                VARCHAR(100) NOT NULL,
  email                 VARCHAR(190) NOT NULL,
  telephone             VARCHAR(30)  NOT NULL,
  organisation          VARCHAR(200) NOT NULL,
  categorie             ENUM('etudiant','professionnel','academique') NOT NULL,
  certificat_path       VARCHAR(255) NULL,
  statut                ENUM('en_attente','confirmee','refusee','liste_attente','desistee')
                          NOT NULL DEFAULT 'en_attente',
  conditions_acceptees  TINYINT(1)   NOT NULL,
  password_hash         VARCHAR(255) NULL,          -- participant account (password_hash()); NULL = no password set yet
  date_inscription      DATETIME(6)  NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
  date_promotion        DATETIME     NULL,
  updated_at            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_inscriptions_email (email),
  KEY idx_inscriptions_statut_date (statut, date_inscription, id),
  KEY idx_inscriptions_date (date_inscription),
  KEY idx_inscriptions_categorie (categorie),
  KEY idx_inscriptions_nom (nom, prenom),
  CONSTRAINT chk_inscriptions_conditions  CHECK (conditions_acceptees = 1),
  CONSTRAINT chk_inscriptions_certificat  CHECK (categorie <> 'etudiant' OR certificat_path IS NOT NULL)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- inscription_sessions (many-to-many: desired sessions, §3.8)
-- Deleting a registration or a session removes the link rows only.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS inscription_sessions (
  inscription_id INT UNSIGNED NOT NULL,
  session_id     INT UNSIGNED NOT NULL,
  PRIMARY KEY (inscription_id, session_id),
  KEY idx_insc_sessions_session (session_id),
  CONSTRAINT fk_insc_sessions_inscription
    FOREIGN KEY (inscription_id) REFERENCES inscriptions (id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT fk_insc_sessions_session
    FOREIGN KEY (session_id) REFERENCES programme (id)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- messages_contact (contact form, §3.7; bonus §3.11)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS messages_contact (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom        VARCHAR(150) NOT NULL,
  email      VARCHAR(190) NOT NULL,
  sujet      VARCHAR(200) NOT NULL,
  message    TEXT         NOT NULL,
  lu         TINYINT(1)   NOT NULL DEFAULT 0,
  date_envoi DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_messages_date (date_envoi),
  KEY idx_messages_lu (lu, date_envoi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Initial configuration: the single conference_info row (new identity).
-- Dates, venue, address and coordinates are unknown: they stay empty and
-- are displayed as "To be announced" until organizers set them.
-- INSERT IGNORE keeps any values already edited by organizers.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO conference_info
  (id, titre, sous_titre, theme, description, contexte, objectifs, public_cible, thematiques,
   date_debut, date_fin, lieu_nom, adresse, latitude, longitude, capacite_max,
   email_contact, lien_linkedin, lien_x, lien_youtube)
VALUES
  (1,
   'CYBERSEC AI',
   'Securing the Digital Future',
   'Cybersecurity in the Age of Artificial Intelligence: Threats, Defense and Digital Trust',
   'CYBERSEC AI is an international conference dedicated to the meeting point of cybersecurity and artificial intelligence. It brings together researchers, security practitioners, educators and students to examine how AI is reshaping both cyber attacks and cyber defense.\nOver keynotes, technical talks, hands-on workshops and panel discussions, participants explore AI-powered threats, machine-learning-based detection, ethical hacking, digital forensics, Zero Trust architectures and the conditions for lasting digital trust.',
   'Artificial intelligence is now used on both sides of the security battle. Attackers automate reconnaissance, generate convincing phishing content and craft evasive malware, while defenders rely on machine learning to detect anomalies, triage alerts and respond faster than ever.\nThis shift raises urgent questions: how can organizations trust AI-driven systems, protect the data these systems learn from, and train the professionals who will secure them? CYBERSEC AI offers a space where academia and industry can share research results, field experience and best practices on these questions.',
   'Present recent research on AI-driven attacks and AI-based defense mechanisms\nShare field experience from security operations, incident response and penetration testing\nAssess the reliability, robustness and ethics of machine learning in security\nTrain students and young professionals through hands-on workshops\nStrengthen collaboration between universities, research labs and industry\nPromote a culture of digital trust, privacy and responsible AI',
   'Researchers and PhD students in cybersecurity and artificial intelligence\nSecurity professionals: SOC analysts, pentesters, architects, CISOs\nLecturers and educators in computer science and networks\nUndergraduate and master''s students in IT and data science\nData protection officers and digital trust specialists\nDecision makers interested in AI and security strategy',
   'Artificial Intelligence in Cybersecurity\nAI-Powered Cyber Threats\nMachine Learning for Threat Detection\nEthical Hacking and Penetration Testing\nNetwork Security\nDigital Forensics and Incident Response\nZero Trust Architecture\nData Privacy and Digital Trust\nCloud Security\nFuture of Cyber Defense',
   NULL, NULL,
   '', '',
   NULL, NULL,
   100,
   '', 'https://www.linkedin.com/', 'https://x.com/', 'https://www.youtube.com/');
