# CyberSec 2027 — Conference Website

Mini-project (Web Development): a conference website with a public part that
presents the conference and collects registrations, and a secure organizer area
to manage the content and the registrants.

**Technologies:** HTML, CSS, JavaScript, jQuery 3.7.1 (local copy), PHP 8 (PDO),
SQL (MySQL / MariaDB), Git. No framework, no other dependency.

---

## 1. Requirements

- XAMPP (Apache + PHP ≥ 8.1 + MariaDB/MySQL). Developed and tested with
  PHP 8.3 and MariaDB 10.11.
- PHP extensions: `pdo_mysql`, `fileinfo`, `mbstring` (all enabled in XAMPP).
- Apache must allow `.htaccess` files in `htdocs` (`AllowOverride All`, the XAMPP
  default). **The `.htaccess` files protect the configuration, the setup script
  and the uploaded certificates: do not disable them.**

## 2. Installation (XAMPP on Windows)

1. **Copy the project** to `C:\xampp\htdocs\CyberSec2027` (or clone the Git repository there).
2. **Start Apache and MySQL** in the XAMPP Control Panel.
3. **Create the database** (tables, relations, indexes and the initial conference row):

   ```
   C:\xampp\mysql\bin\mysql.exe -u root -p < C:\xampp\htdocs\CyberSec2027\database\schema.sql
   ```

   (Leave the password empty if your `root` account has none.) Alternatively, use
   phpMyAdmin → *Import* → `database/schema.sql`. The script is idempotent: running
   it again never deletes data.

4. **Create a dedicated MySQL account** for the application (least privilege:
   no `DROP`, `CREATE` or `ALTER`). Choose your own strong password:

   ```sql
   CREATE USER 'cybersec_app'@'localhost' IDENTIFIED BY 'choose-a-strong-password';
   CREATE USER 'cybersec_app'@'127.0.0.1' IDENTIFIED BY 'choose-a-strong-password';
   GRANT SELECT, INSERT, UPDATE, DELETE ON cybersec2027.* TO 'cybersec_app'@'localhost';
   GRANT SELECT, INSERT, UPDATE, DELETE ON cybersec2027.* TO 'cybersec_app'@'127.0.0.1';
   ```

5. **Configure the application:** copy `includes/config.example.php` to
   `includes/config.php` and set at least `db.pass`. Check `app.base_url`
   (`/CyberSec2027` if the folder is `htdocs/CyberSec2027`) and `app.timezone`
   (used by the countdown and the dates). `includes/config.php` is excluded from
   Git and blocked from the web.

6. **Create the first organizer account** (command line only; the password is
   typed hidden and stored with `password_hash()`):

   ```
   C:\xampp\php\php.exe C:\xampp\htdocs\CyberSec2027\setup\create_organizer.php
   ```

   Run the same command with an existing e-mail to reset that organizer's password.
   Passwords need at least 10 characters with letters and digits.

7. **Open the site:**
   - Public site: <http://localhost/CyberSec2027/>
   - Organizer area: <http://localhost/CyberSec2027/admin/login.php>
     (also linked in the footer of every page)

## 3. First steps for the organizers

The database starts with clearly marked **[Placeholder]** content. Replace it:

| What | Where |
|---|---|
| Title, theme, description, context, objectives, target audience, topics, dates, venue, address, map coordinates, capacity | Organizer area → **Conference** |
| Organizing team (names, roles, institutions, photos) | Organizer area → **Organizing team** (login accounts are hidden from the site until you add a role and tick *Show on the public site*) |
| Speakers | Organizer area → **Speakers** |
| Program sessions | Organizer area → **Program** |
| Gallery photos and captions (static files, as allowed by §3.6) | copy the photos to `assets/img/gallery/` and edit the list at the top of `galerie.php` |
| Official social media links | `social` section of `includes/config.php` |
| FAQ answers marked [Placeholder] (fees, refunds, transport, catering) and the full terms of use | `faq.php` and the *Terms of use* block in `inscription.php` |

## 4. Features (mapping to the specification)

### Public site (visitor)
| § | Feature | File |
|---|---|---|
| 3.1 | Title, theme, dates, venue, description; dynamic countdown (days / hours / minutes); context, objectives, target audience, topics; organizing team | `index.php`, `assets/js/countdown.js` |
| 3.2 | Program by day and time (title, speaker, room) | `programme.php` |
| 3.3 | Speakers (photo, name, biography, talk topic) | `intervenants.php` |
| 3.4 | Venue name, full address, OpenStreetMap map from the stored coordinates | `lieu.php` |
| 3.5 | FAQ accordion (fees, cancellation, access, catering) | `faq.php`, `assets/js/accordion.js` |
| 3.6 | Responsive photo grid with captions | `galerie.php` |
| 3.7 | Contact form (validated) + social media links; messages saved in `messages_contact` | `contact.php` |
| 3.8 | Registration form: all fields, category list, multiple session choice, certificate upload shown only for students, mandatory terms, HTML5 + jQuery validation, visual confirmation, remaining places | `inscription.php`, `assets/js/forms.js`, `assets/js/inscription.js` |
| 3.9 | Server-side validation of every field, sanitizing, PDO prepared statements, e-mail check, certificate type/size check, dedicated folder, path only in DB | `includes/validation.php`, `includes/upload.php`, `includes/registration.php` |

**Remaining places = maximum capacity − (confirmed + pending registrations).**
Rejected (and, for the bonus, waiting-list and withdrawn) registrations do not count.

### Organizer area (§3.10)
| Feature | File |
|---|---|
| Secure login (e-mail + password), logout | `admin/login.php`, `admin/logout.php` |
| Statistics dashboard: total, confirmed, pending, rejected, remaining places, latest registrations | `admin/index.php` |
| Edit the conference information (all fields of §3.10) | `admin/conference.php` |
| Organizing team presentation (role, institution, photo) | `admin/equipe.php` |
| Program: add / edit / delete sessions | `admin/programme.php` |
| Speakers: add / edit / delete (name, photo, biography, topic) | `admin/intervenants.php` |
| Registrations: list with search and filters, clear status badges, details, authorized edits, pending / confirmed / rejected, deletion | `admin/inscriptions.php`, `admin/inscription.php` |
| Viewing a student's certificate (organizers only) | `admin/certificat.php` |

### Bonus features (§3.11) — all implemented
1. **Automatic waiting list with automatic promotion.** When the conference is
   full, new registrations get the *Waiting list* status (ordered by arrival).
   When a place is freed — participant *withdrawn* (organizer action), registration
   rejected or deleted, or capacity increased — the next person in line is promoted
   to *Pending* automatically, inside the same locked transaction, exactly one
   person per free place. Positions are shown to the registrant and to organizers.
2. **CSV export** of the registrants (`admin/export_csv.php`), following the active
   search/filters; UTF-8 with BOM for Excel; protected against formula injection.
3. **Contact messages** viewer (`admin/messages.php`).

## 5. Database (`database/schema.sql`)

| Table | Content |
|---|---|
| `organisateurs` | Organizing team shown on the site; members with e-mail + password hash can log in |
| `conference_info` | One row (id = 1): all general conference information and the capacity |
| `intervenants` | Speakers |
| `programme` | Sessions → `intervenants` (ON DELETE SET NULL: deleting a speaker keeps the session) |
| `inscriptions` | Registrations; `statut` ∈ en_attente (pending), confirmee (confirmed), refusee (rejected), liste_attente (waiting list, bonus), desistee (withdrawn, bonus); `certificat_path` stores only the file path |
| `inscription_sessions` | Registration ↔ session (many-to-many, ON DELETE CASCADE on both sides) |
| `messages_contact` | Contact form messages |

Integrity is enforced in the database too: unique e-mails, foreign keys, and CHECK
constraints (a student must have a certificate, terms accepted, coordinates in range,
end after start, capacity > 0, single conference row).

**Concurrency:** every operation that changes the number of occupied places runs in a
transaction that first locks the `conference_info` row (`SELECT … FOR UPDATE`), so two
simultaneous registrations can never take the same last place and a freed place is
never given to two people.

## 6. Security measures

- **SQL injection:** PDO with real prepared statements everywhere (emulation disabled), strict SQL mode, least-privilege DB account.
- **XSS:** free text is sanitized on input (tags and control characters removed) and every output is escaped with `htmlspecialchars` (`e()`); Content-Security-Policy without inline scripts.
- **CSRF:** token on every form (public and organizer), checked with `hash_equals`; organizer actions are POST-only.
- **Uploads:** real type detected from the content (`finfo` + PDF signature / image parsing), size limits (certificates 5 MB, photos 2 MB), random file names, no PHP execution in upload folders, certificates not web-accessible (served only to logged-in organizers).
- **Authentication:** `password_hash()` / `password_verify()`, session ID regenerated at login, idle timeout (30 min), session bound to the browser, login throttling (5 failures → 5 min lockout), generic error messages, `HttpOnly` + `SameSite=Lax` cookies, strict session mode, no caching of organizer pages.
- **Configuration:** credentials outside Git, errors logged but never displayed, `.htaccess` blocks `includes/`, `database/`, `setup/`, hidden files (`.git`) and documents.

## 7. Project structure

```
index.php, programme.php, intervenants.php, lieu.php, faq.php,
galerie.php, contact.php, inscription.php     public pages
admin/                                         organizer area
includes/                                      configuration, PDO, security, validation,
                                               uploads, registrations/capacity, auth, layouts
assets/css/  style.css (public), admin.css     stylesheets
assets/js/   main, countdown, accordion, forms, inscription, admin + vendor/jQuery
assets/img/gallery/                            static gallery photos
uploads/certificats/                           student certificates (no web access)
uploads/photos/                                speaker / team photos (no script execution)
database/schema.sql                            database creation script
setup/create_organizer.php                     organizer account creation (CLI only)
```

## 8. Known limitations

- Placeholder content (conference details, FAQ answers, terms of use, gallery photos,
  social links) must be replaced with the real information — see section 3.
- No e-mails are sent (not required); organizers contact participants directly
  (reply links are provided). Promoted waiting-list registrants are not notified automatically.
- Withdrawal is recorded by an organizer (e.g. after a participant's message); there is no participant account.
- Login throttling is per browser session.
- Students must select their certificate again if the form is re-displayed with errors (browsers cannot keep file inputs).
- The site is served over HTTP locally; in production, enable HTTPS (session cookies then become `Secure` automatically).
