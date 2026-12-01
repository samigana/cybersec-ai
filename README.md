# CYBERSEC AI — Securing the Digital Future

**Official theme:** *Cybersecurity in the Age of Artificial Intelligence: Threats, Defense and Digital Trust.*

Mini-project (Web Development): the website of an international cybersecurity
conference, with a public part that presents the conference and collects
registrations, and a secure organizer area to manage the content and the registrants.

**Technologies:** HTML5, CSS3, JavaScript, jQuery 3.7.1 (local copy), PHP 8 (PDO),
SQL (MySQL / MariaDB), Git. No framework, no other dependency, no external assets
(all images are local SVG files).

---

## 1. Requirements

- XAMPP (Apache + PHP ≥ 8.1 + MariaDB ≥ 10.5). Developed and tested with PHP 8.3 and MariaDB 10.11.
- PHP extensions: `pdo_mysql`, `fileinfo`, `mbstring` (enabled in XAMPP).
- Apache must allow `.htaccess` files (`AllowOverride All`, the XAMPP default). **The
  `.htaccess` files protect the configuration, the setup script and the uploaded
  certificates: do not disable them.**

## 2. Installation (XAMPP on Windows)

1. **Start Apache and MySQL** in the XAMPP Control Panel.
2. **Project folder:** `C:\xampp\htdocs\CyberSec2027` (the folder name only appears in the URL;
   to change it, rename the folder and update `app.base_url` in `includes/config.php`).
3. **Database** — run in a terminal (leave the password empty if `root` has none):

   *New installation:*
   ```
   C:\xampp\mysql\bin\mysql.exe -u root -p < C:\xampp\htdocs\CyberSec2027\database\schema.sql
   C:\xampp\mysql\bin\mysql.exe -u root -p cybersec2027 < C:\xampp\htdocs\CyberSec2027\database\demo_data.sql
   ```
   *Existing database from the previous version* (adds the new columns, keeps all data):
   ```
   C:\xampp\mysql\bin\mysql.exe -u root -p cybersec2027 < C:\xampp\htdocs\CyberSec2027\database\migrations\001_cybersec_ai.sql
   C:\xampp\mysql\bin\mysql.exe -u root -p cybersec2027 < C:\xampp\htdocs\CyberSec2027\database\migrations\002_participant_accounts.sql
   C:\xampp\mysql\bin\mysql.exe -u root -p cybersec2027 < C:\xampp\htdocs\CyberSec2027\database\migrations\003_event_details.sql
   C:\xampp\mysql\bin\mysql.exe -u root -p cybersec2027 < C:\xampp\htdocs\CyberSec2027\database\demo_data.sql
   ```
   All three scripts are idempotent and never delete data. `demo_data.sql` is optional.
   (phpMyAdmin → *Import* works too.)
4. **Dedicated MySQL account** (least privilege — no `DROP`/`CREATE`/`ALTER`):
   ```sql
   CREATE USER 'cybersec_app'@'localhost' IDENTIFIED BY 'choose-a-strong-password';
   CREATE USER 'cybersec_app'@'127.0.0.1' IDENTIFIED BY 'choose-a-strong-password';
   GRANT SELECT, INSERT, UPDATE, DELETE ON cybersec2027.* TO 'cybersec_app'@'localhost';
   GRANT SELECT, INSERT, UPDATE, DELETE ON cybersec2027.* TO 'cybersec_app'@'127.0.0.1';
   ```
5. **Configuration:** copy `includes/config.example.php` to `includes/config.php` and set
   `db.pass`. `includes/config.php` is excluded from Git and blocked from the web.
6. **Organizer account** (command line only; the password is typed hidden and stored with
   `password_hash()`; ≥ 10 characters with letters and digits):
   ```
   C:\xampp\php\php.exe C:\xampp\htdocs\CyberSec2027\setup\create_organizer.php
   ```
   Running it again with an existing e-mail resets that organizer's password.
7. **Open the site:**
   - Public site: <http://localhost/CyberSec2027/>
   - Organizer area: <http://localhost/CyberSec2027/admin/login.php> (also linked in the footer)

## 3. Content: official vs. demonstration

No dates, venue or speakers are invented: the dates, venue and organizing team are official (migration 003); speakers and program are still demo content.

| Content | Until official information is known | Where to edit |
|---|---|---|
| Dates | **Official:** 6–7 December 2026 (Day 1 from 08:30, Day 2 until 16:30); the countdown targets the start | Organizer area → **Conference** |
| Venue, address, map | **Official:** Université Constantine 2 – Abdelhamid Mehri, Nouvelle ville Ali Mendjeli, BP 67A, 25016 Constantine; map at 36.245614, 6.568909 | **Conference** |
| Speakers | 8 **fictional** profiles labelled “Demo profile” | **Speakers** (untick *Demonstration profile*, or delete) |
| Program | 2-day sample program labelled “Demo”, organized by **day number** (Day 1, Day 2) — calendar dates appear automatically once the conference dates are set | **Program** |
| Organizing team | **Official:** Sami GANA, Youcef KAABI, Ayoub AOUMAR | **Organizing team** |
| Title, subtitle, theme, description, context, objectives, audience, topics, capacity, contact e-mail, social links | Final CYBERSEC AI identity | **Conference** |
| FAQ, terms of use, gallery captions | Static text (dynamic values such as capacity, dates and venue are inserted automatically) | `faq.php`, `inscription.php`, `galerie.php` |

A notice explains the demonstration content on the Program and Speakers pages and in the footer;
it disappears automatically when no demonstration rows remain.

## 4. Features (mapping to the specification)

### Public site
| § | Feature | File |
|---|---|---|
| 3.1 | Hero (title, subtitle, theme, dates, venue, *Register now* / *View program*), dynamic countdown, highlights, about, context, objectives, target audience, topics, formats, featured speakers, organizing team, call to action | `index.php`, `assets/js/countdown.js` |
| 3.2 | Program by day and time: format, title, description, speaker (role, institution), room | `programme.php` |
| 3.3 | Speakers: photo (or generated avatar), name, role, institution, biography, talk topic, sessions | `intervenants.php` |
| 3.4 | Venue name, address, dates, OpenStreetMap interactive map, directions link | `lieu.php` |
| 3.5 | FAQ accordion: registration, categories, fees, cancellation, certificates, access, catering, program, contact | `faq.php`, `assets/js/accordion.js` |
| 3.6 | Responsive gallery with captions, category filter and accessible lightbox (keyboard, focus trap) | `galerie.php`, `assets/js/gallery.js` |
| 3.7 | Contact form (HTML5 + jQuery + PHP validation, saved in DB) + configurable social links | `contact.php` |
| 3.8 | Registration: all fields, category list, multiple session choice (breaks excluded), certificate upload shown only for students, mandatory terms, HTML5 + jQuery validation, confirmation with reference and status, remaining places | `inscription.php`, `assets/js/forms.js`, `assets/js/inscription.js` |
| 3.9 | Server-side validation and sanitizing, PDO prepared statements, real file-type and size check, dedicated folder, path only in DB, duplicate e-mails refused | `includes/validation.php`, `includes/upload.php`, `includes/registration.php` |

**Remaining places = maximum capacity − (pending + confirmed registrations).** Rejected,
waiting-list and withdrawn registrations do not count. When no place is left, nobody can take
a place: new registrations go to the waiting list (bonus §3.11).

### Participant accounts (extra)
Each registration is also a personal account. The registration form asks for a password
(min. 8 characters, letters and digits, stored with `password_hash()`); after registering the
participant is logged in automatically. While logged in, every "Register now" button is replaced
by **My account / My registration**, and the registration form redirects to the account page.

| Feature | File |
|---|---|
| Participant login (e-mail + password, throttled) | `connexion.php` |
| My account: status (pending / confirmed / rejected / waiting list position), details, sessions | `compte.php` |
| Logout (POST + CSRF) | `deconnexion.php` |
| Set or reset a participant's password (registrations made before accounts existed, forgotten password) | `setup/set_participant_password.php` (CLI only) |

### Organizer area (§3.10)
| Feature | File |
|---|---|
| Secure login / logout | `admin/login.php`, `admin/logout.php` |
| Dashboard: total, confirmed, pending, rejected, remaining places, waiting list, unread messages; charts (status, category, last 14 days, most requested sessions); latest registrations and messages | `admin/index.php` |
| Conference information (title, subtitle, theme, description, context, objectives, audience, topics, dates, venue, address, coordinates, capacity, contact e-mail, social links) | `admin/conference.php` |
| Organizing team (role, institution, photo, order, visibility, demo flag) | `admin/equipe.php` |
| Program: add / edit / delete sessions (day, times, title, format, description, speaker, room, demo flag) | `admin/programme.php` |
| Speakers: add / edit / delete (name, role, institution, photo, biography, topic, demo flag) | `admin/intervenants.php` |
| Registrations: search, filters (status, category, session), details, authorized edits, confirm / reject / back to pending / withdrawn, delete, certificate viewing | `admin/inscriptions.php`, `admin/inscription.php`, `admin/certificat.php` |

### Bonus features (§3.11) — all implemented
1. **Automatic waiting list with automatic promotion** (withdrawal, rejection, deletion or capacity increase frees a place → next in line becomes *Pending*, inside a locked transaction).
2. **CSV export** of the registrants following the active filters (UTF-8 BOM, formula-injection safe) — `admin/export_csv.php`.
3. **Contact messages**: list, unread/read filter, mark read/unread, mark all read, reply by e-mail, delete — `admin/messages.php`.

## 5. Database

| Table | Content |
|---|---|
| `organisateurs` | Organizing team shown on the site; members with e-mail + password hash can log in |
| `conference_info` | One row (id = 1): all conference information, capacity, contact e-mail, social links |
| `intervenants` | Speakers (role, institution, photo, biography, topic, demo flag) |
| `programme` | Sessions: day number, times, format, description, room, demo flag → `intervenants` (ON DELETE SET NULL) |
| `inscriptions` | Registrations; `statut` ∈ en_attente, confirmee, refusee, liste_attente, desistee; certificate path only |
| `inscription_sessions` | Registration ↔ session (many-to-many, ON DELETE CASCADE) |
| `messages_contact` | Contact messages (with read flag) |

Integrity is enforced in the database: unique e-mails, foreign keys, indexes and CHECK constraints.
Every capacity-changing operation locks the `conference_info` row (`SELECT … FOR UPDATE`).

## 6. Security measures

- **SQL injection:** PDO real prepared statements, strict SQL mode, least-privilege DB account.
- **XSS:** free text sanitized on input, every output escaped with `htmlspecialchars` (`e()`); Content-Security-Policy without inline scripts or styles.
- **CSRF:** token on every form, checked with `hash_equals`; organizer actions are POST-only.
- **Uploads:** real type detected from content, size limits (certificates 5 MB, photos 2 MB), random names, no PHP execution in upload folders, certificates served only to logged-in organizers.
- **Authentication:** `password_hash()` / `password_verify()`, session ID regeneration, 30-min idle timeout, login throttling, `HttpOnly` + `SameSite=Lax` cookies, strict session mode.
- **Configuration:** credentials outside Git and blocked from the web; errors logged, never displayed.

## 7. Testing guide

1. **Home** — hero, “Dates/Venue to be announced”, highlights, topics, featured speakers, team.
2. **Program / Speakers** — sessions grouped by Day 1 / Day 2, demo labels, links between speakers and sessions.
3. **Registration** — choose *Student*: the certificate field appears; submit a PDF → confirmation with *Pending* badge; the remaining places decrease by 1. Try the same e-mail again → refused. Try a non-PDF renamed `.pdf` → refused.
4. **Contact** — send a message → success; it appears under *Messages* (unread) in the organizer area.
5. **Organizer area** — log in; check the dashboard numbers and charts; confirm / reject / return to pending a registration and watch the remaining places; export CSV; edit a speaker and a session; set conference dates → the countdown appears and the program shows calendar dates; set coordinates → the map appears.
6. **Capacity** — set the capacity to the number of places taken → new registrations join the waiting list; increase it → the first person on the waiting list is promoted automatically.

## 8. Project structure

```
index.php, programme.php, intervenants.php, lieu.php, faq.php,
galerie.php, contact.php, inscription.php     public pages
admin/                                         organizer area
includes/                                      configuration, PDO, security, validation,
                                               uploads, registrations/capacity, auth, layouts
assets/css/  style.css (public), admin.css     stylesheets (dark navy / cyan design system)
assets/js/   main, countdown, accordion, forms, inscription, gallery, admin + vendor/jQuery
assets/img/                                    logo, hero, map placeholder, gallery (SVG)
uploads/certificats/                           student certificates (no web access)
uploads/photos/                                speaker / team photos (no script execution)
database/schema.sql                            database creation script
database/migrations/001_cybersec_ai.sql        upgrade of an existing database
database/migrations/002_participant_accounts.sql  adds participant account passwords
database/migrations/003_event_details.sql      official dates, venue, map and organizing team
database/demo_data.sql                         optional demonstration content
setup/create_organizer.php                     organizer account creation (CLI only)
setup/set_participant_password.php             participant account password (CLI only)
```

## 9. Known limitations

- No e-mails are sent; organizers reply through the provided `mailto:` links. Promoted waiting-list registrants are not notified automatically.
- Withdrawal is recorded by an organizer (after a participant's message); there is no participant account.
- Students must select their certificate again if the form is re-displayed with errors (browsers cannot keep file inputs).
- Served over HTTP locally; in production enable HTTPS (cookies then become `Secure` automatically).
