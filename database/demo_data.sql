-- =====================================================================
-- CYBERSEC AI — Demonstration content (optional)
--
-- Fills the site with SAMPLE speakers, organizing-team profiles and a
-- two-day program so the website can be demonstrated before the
-- official content is known.
--
--   * Every row is flagged est_demo = 1 and shown on the public site
--     with a visible "Demo profile" / "Demonstration program" label.
--   * People and institutions are FICTIONAL. No real dates or venue are
--     invented: sessions use day numbers (Day 1, Day 2) and their dates
--     appear only once organizers set the official conference dates.
--   * Organizers replace or delete this content from the organizer area
--     (unticking "Demonstration content" removes the label).
--
-- Idempotent: each row is inserted only if it does not exist yet.
--   C:\xampp\mysql\bin\mysql.exe -u root -p cybersec2027 < database\demo_data.sql
-- =====================================================================

SET NAMES utf8mb4;

-- ---------------------------------------------------------------- Speakers
INSERT INTO intervenants (prenom, nom, fonction, etablissement, sujet_intervention, biographie, est_demo)
SELECT * FROM (
  SELECT 'Amina' AS prenom, 'Rahal' AS nom, 'Professor of Computer Science' AS fonction,
         'Example University — AI Security Lab' AS etablissement,
         'AI-Powered Cyber Threats: How Attackers Weaponize Machine Learning' AS sujet,
         'Amina Rahal leads a research group on adversarial machine learning and the security of AI systems. Her work studies how generative models are used to automate phishing, evade malware detection and poison training data.\nShe teaches network security and applied cryptography and supervises doctoral research on robust AI.' AS bio, 1 AS demo
  UNION ALL SELECT 'Daniel', 'Mercer', 'Head of Threat Intelligence', 'Sample Cyber Labs',
         'Machine Learning for Real-Time Threat Detection',
         'Daniel Mercer has spent fifteen years in security operations centers, from analyst to head of threat intelligence. He designs detection pipelines that combine behavioral analytics, anomaly detection and human expertise.\nHis talk shares lessons learned from deploying ML-based detection at scale, including false-positive management.', 1
  UNION ALL SELECT 'Leila', 'Haddad', 'Lead Penetration Tester', 'Demo Offensive Security Group',
         'Ethical Hacking in the Age of AI Assistants',
         'Leila Haddad leads red-team engagements for public and private organizations. She holds several offensive security certifications and mentors students preparing for capture-the-flag competitions.\nShe will show how AI assistants change reconnaissance, exploitation and reporting — and where human judgment remains essential.', 1
  UNION ALL SELECT 'Marc', 'Olsen', 'Cloud Security Architect', 'Example Cloud Services',
         'Securing Cloud-Native Workloads: From Misconfiguration to Detection',
         'Marc Olsen designs security architectures for multi-cloud environments. His focus areas are identity, infrastructure-as-code scanning and runtime protection for containers.\nHe regularly speaks about the most common cloud misconfigurations and how to prevent them automatically.', 1
  UNION ALL SELECT 'Sofia', 'Benali', 'Digital Forensics Researcher', 'Sample Institute of Digital Investigation',
         'Digital Forensics and Incident Response for AI-Enabled Attacks',
         'Sofia Benali works on memory forensics, log analysis and incident response methodology. She has contributed to open-source triage tools and trains incident responders.\nHer session walks through the investigation of an attack that used AI-generated content at several stages.', 1
  UNION ALL SELECT 'Thomas', 'Keller', 'Zero Trust Program Lead', 'Demo Enterprise Security Office',
         'Zero Trust Architecture in Practice: A Migration Roadmap',
         'Thomas Keller coordinates the transition of a large organization towards a Zero Trust model: strong identity, device posture, micro-segmentation and continuous verification.\nHe presents a pragmatic roadmap, the pitfalls encountered and the metrics used to measure progress.', 1
  UNION ALL SELECT 'Nadia', 'Ferhat', 'Data Protection Officer', 'Example Digital Trust Agency',
         'Data Privacy and Digital Trust in AI Systems',
         'Nadia Ferhat advises organizations on data protection, privacy by design and the governance of AI projects. She has a background in both law and information security.\nHer talk addresses training-data privacy, transparency obligations and how to build systems users can trust.', 1
  UNION ALL SELECT 'Youssef', 'Amrani', 'PhD Candidate in Network Security', 'Example University — Networks Department',
         'Graph Neural Networks for Network Intrusion Detection',
         'Youssef Amrani is preparing a PhD on intrusion detection using graph-based deep learning. His research models network traffic as evolving graphs to detect lateral movement.\nHe will present his experimental results and the open datasets used to evaluate them.', 1
) AS demo
WHERE NOT EXISTS (
  SELECT 1 FROM intervenants i WHERE i.prenom = demo.prenom AND i.nom = demo.nom
);

-- ---------------------------------------------------------- Organizing team
INSERT INTO organisateurs (prenom, nom, fonction, etablissement, ordre_affichage, afficher_sur_site, est_demo)
SELECT * FROM (
  SELECT 'Karim' AS prenom, 'Saidi' AS nom, 'General Chair' AS fonction, 'Example University' AS etablissement, 1 AS ordre, 1 AS afficher, 1 AS demo
  UNION ALL SELECT 'Elena', 'Novak', 'Program Committee Chair', 'Sample Research Institute', 2, 1, 1
  UNION ALL SELECT 'Ines', 'Moreau', 'Workshops & Training Coordinator', 'Demo Cyber Academy', 3, 1, 1
  UNION ALL SELECT 'Omar', 'Belkacem', 'Registration & Logistics', 'Example University', 4, 1, 1
  UNION ALL SELECT 'Hana', 'Kim', 'Communication & Partnerships', 'Sample Cyber Labs', 5, 1, 1
) AS demo
WHERE NOT EXISTS (
  SELECT 1 FROM organisateurs o WHERE o.prenom = demo.prenom AND o.nom = demo.nom
);

-- ------------------------------------------------------------------ Program
-- Speakers are looked up by name; day numbers instead of invented dates.
INSERT INTO programme (jour, heure_debut, heure_fin, titre, type_session, description, intervenant_id, salle, est_demo)
SELECT demo.jour, demo.debut, demo.fin, demo.titre, demo.type, demo.descr,
       (SELECT i.id FROM intervenants i WHERE CONCAT(i.prenom, ' ', i.nom) = demo.speaker LIMIT 1),
       demo.salle, 1
FROM (
  SELECT 1 AS jour, '08:30:00' AS debut, '09:15:00' AS fin, 'Welcome, Registration and Coffee' AS titre, 'break' AS type,
         'Badge collection at the registration desk, welcome coffee and networking.' AS descr, NULL AS speaker, 'Main Hall' AS salle
  UNION ALL SELECT 1, '09:15:00', '09:45:00', 'Opening Ceremony', 'other',
         'Welcome address by the organizing committee and presentation of the conference program.', NULL, 'Main Auditorium'
  UNION ALL SELECT 1, '09:45:00', '10:45:00', 'Keynote — AI-Powered Cyber Threats: How Attackers Weaponize Machine Learning', 'keynote',
         'An overview of how generative AI and machine learning are used offensively today, and what this means for defenders.', 'Amina Rahal', 'Main Auditorium'
  UNION ALL SELECT 1, '10:45:00', '11:15:00', 'Coffee Break', 'break', 'Networking and poster area.', NULL, 'Main Hall'
  UNION ALL SELECT 1, '11:15:00', '12:15:00', 'Machine Learning for Real-Time Threat Detection', 'talk',
         'Designing, evaluating and operating ML-based detection in a security operations center.', 'Daniel Mercer', 'Main Auditorium'
  UNION ALL SELECT 1, '12:15:00', '13:30:00', 'Lunch Break', 'break', 'Lunch and networking.', NULL, 'Main Hall'
  UNION ALL SELECT 1, '13:30:00', '15:00:00', 'Workshop — Ethical Hacking in the Age of AI Assistants', 'workshop',
         'Hands-on workshop in an isolated lab environment: reconnaissance, exploitation and reporting with and without AI assistance. Bring a laptop.', 'Leila Haddad', 'Lab 1'
  UNION ALL SELECT 1, '13:30:00', '14:30:00', 'Graph Neural Networks for Network Intrusion Detection', 'talk',
         'Research talk on modeling network traffic as graphs to detect lateral movement.', 'Youssef Amrani', 'Room A'
  UNION ALL SELECT 1, '15:30:00', '16:30:00', 'Panel — Can We Trust AI to Defend Us?', 'panel',
         'Researchers and practitioners debate automation, accountability and the limits of AI in cyber defense.', NULL, 'Main Auditorium'
  UNION ALL SELECT 2, '09:00:00', '10:00:00', 'Keynote — Zero Trust Architecture in Practice: A Migration Roadmap', 'keynote',
         'From principles to deployment: identity, device posture, micro-segmentation and continuous verification.', 'Thomas Keller', 'Main Auditorium'
  UNION ALL SELECT 2, '10:00:00', '11:00:00', 'Securing Cloud-Native Workloads', 'talk',
         'Preventing misconfigurations with policy-as-code and detecting threats at runtime in container platforms.', 'Marc Olsen', 'Room A'
  UNION ALL SELECT 2, '11:00:00', '11:30:00', 'Coffee Break', 'break', 'Networking and poster area.', NULL, 'Main Hall'
  UNION ALL SELECT 2, '11:30:00', '12:30:00', 'Digital Forensics and Incident Response for AI-Enabled Attacks', 'talk',
         'Step-by-step investigation of an incident in which AI-generated content was used at several stages.', 'Sofia Benali', 'Main Auditorium'
  UNION ALL SELECT 2, '12:30:00', '13:45:00', 'Lunch Break', 'break', 'Lunch and networking.', NULL, 'Main Hall'
  UNION ALL SELECT 2, '13:45:00', '14:45:00', 'Data Privacy and Digital Trust in AI Systems', 'talk',
         'Training-data privacy, transparency and governance: building AI systems users can trust.', 'Nadia Ferhat', 'Main Auditorium'
  UNION ALL SELECT 2, '15:00:00', '16:00:00', 'Panel — The Future of Cyber Defense', 'panel',
         'What skills, tools and cooperation will tomorrow''s defenders need? Open discussion with the audience.', NULL, 'Main Auditorium'
  UNION ALL SELECT 2, '16:00:00', '16:30:00', 'Closing Session and Certificates', 'other',
         'Conference wrap-up, acknowledgements and distribution of attendance certificates.', NULL, 'Main Auditorium'
) AS demo
WHERE NOT EXISTS (
  SELECT 1 FROM programme p WHERE p.jour = demo.jour AND p.heure_debut = demo.debut AND p.titre = demo.titre
);
