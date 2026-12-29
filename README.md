# HireSwipe

A PHP and MySQL-based swipe-style recruitment platform connecting employers and job seekers. Instead of noisy job boards and overflowing CV piles, employers browse one candidate card at a time and job seekers browse one job card at a time — swiping **right to accept** or **left to decline**. When both sides show interest in the same job, or when a job seeker accepts an employer invitation, HireSwipe automatically creates an interview entry with a unique **Jitsi Meet** video-call link.

**Project type:** PHP 8 + MySQL (Core PHP, no React/Node/Laravel)  
**Local project URL (XAMPP):** `http://localhost/Hierswipe-main/` (or `http://localhost/HireSwipe/` if renamed)  
**Deployment status:** Local development project (Phase 1); no public deployment URL is configured.

---

## Client Requirements Compliance (`HireSwipe_Client_Requirements.pdf`)

Every **Must**, **Should**, and **Could** requirement in the Phase 1 Client Requirements Document is implemented and verified:

| Section | Requirement Area | Status | Key Implementation Files |
| --- | --- | --- | --- |
| **6.1 (A1–A7)** | Account sign-up, sign-in, sign-out, role-based routing, inline validation, Dev Test OTP, Google OAuth hook (`A8` Facebook excluded per spec) | Complete | `auth/register.php`, `auth/login.php`, `auth/logout.php`, `auth/verify-phone.php`, `includes/auth.php`, `includes/validation.php` |
| **6.2 (B1–B8)** | Role selection (`Looking for an Employee` / `Looking for Work`) & 8-step Employer Setup Wizard with Leaflet map pin & logo upload (≤ 1 MB) | Complete | `auth/role-select.php`, `setup/employer.php`, `components/map_picker.php` |
| **6.3 (C1–C10)** | 12-step Job Seeker Setup Wizard (`experience < age`, 1–5 tickets + PDFs, multi-select industries, cropped square avatar ≤ 1 MB, PDF CV ≤ 5 MB, optional extras) | Complete | `setup/job-seeker.php`, `shared/edit-profile.php`, `includes/upload.php` |
| **6.4 (D1–D8)** | Job Seeker Home — single job card at a time, Accept/Reject + drag-to-swipe + arrow keys, details modal, empty state | Complete | `job-seeker/home.php`, `assets/js/swipe.js`, `api/swipe.php` |
| **6.5 (E1–E7)** | Job Seeker Apply tab — `Invited` (Accept/Decline with exact messages), `Applied`, `More jobs for you` (debounced search, 10/page) | Complete | `job-seeker/apply.php`, `api/apply.php`, `api/search-jobs.php` |
| **6.6 (F1–F5)** | Employer Home — single candidate card at a time, Accept/Reject + drag-to-swipe, full profile & authorized CV download | Complete | `employer/home.php`, `employer/view-cv.php`, `api/swipe.php` |
| **6.7 (G1–G8)** | Post Job (locked company name, thousand-separator salary preview, map pin), Edit Job Details, soft-delete with confirmation | Complete | `employer/post-job.php`, `employer/edit-job.php`, `api/delete-job.php` |
| **6.8 (H1–H8)** | Employer Search & Manage — `People` (filters + job-picker invite), `Job`, `Invited`, `Applied` (`Show Interest` + CV download) | Complete | `employer/search.php`, `api/search-people.php`, `api/invite.php`, `api/show-interest.php` |
| **6.9 (I1–I4)** | Interviews Schedule — auto-created on mutual interest or accepted invitation with unique Jitsi Meet URL | Complete | `shared/interviews.php`, `includes/helpers.php` (`ensure_interview()`) |
| **6.10 (J1–J4)** | Role-scoped Notifications list + Notification Center with persistent per-user switches & master switch | Complete | `shared/notifications.php`, `shared/notification-settings.php`, `api/notifications.php` |
| **6.11 (K1–K6)** | Profile menu — Edit Profile, Picture/Logo & CV replacement, Switch User (with missing-profile wizard redirect), Sign out | Complete | `shared/profile.php`, `shared/edit-profile.php`, `shared/switch-role.php` |
| **6.12 (L1–L3)** | 14-day free trial + expiry banner, Monthly / Quarterly / Yearly plan selection stored with dates (no real payment in Phase 1) | Complete | `shared/plans.php` |
| **9, 10, 11, 13, 15** | Reference lists (18 industries, 19 preferences, job/workplace/employment types), input rules, PHP 8 + PDO + CSRF + XSS security, responsive 360px+ UI, `database.sql`, Git history & all 13 Acceptance Checklist flows | Complete | `database.sql`, `includes/lang.php`, `assets/css/app.css`, `includes/csrf.php` |

---

## Screenshots and application areas

The screenshots below provide a visual walkthrough of the redesigned **Modern Clean SaaS** UI across public entry pages, the employer hiring workspace, the job seeker experience, shared interview/profile/plan features, and the mobile-responsive layout.

The application uses a clean slate-navy and coral-orange design system with a fixed desktop sidebar, a translucent sticky mobile top header, and a four-tab bottom navigation bar usable down to `360px` phone screens.

### Screenshots

All screenshots referenced by this README are stored in the repository's `images/` directory. Keep this directory in the same location as this README so GitHub can display the images. Select any screenshot on GitHub to open the full-size image.

#### Public entry and authentication

**1. Public landing page**

This is the first page visitors see when they open HireSwipe. It introduces the swipe-style recruitment model, highlights the 14-day free trial, dual-role accounts, and automatic Jitsi video links, and gives visitors direct entry to registration and sign-in.

![HireSwipe public landing page](images/01-landing.png)

**2. Unified sign-in page**

Both employers and job seekers sign in through the same authentication screen. After signing in, HireSwipe routes users automatically based on which profiles exist on their account: employer Home if an employer profile (or both) exist, job seeker Home if only a job seeker profile exists, or Role Selection if neither exists yet. One-click sample account buttons are provided for quick local testing.

![HireSwipe sign-in page with sample demo account shortcuts](images/02-login.png)

#### Employer workspace

**3. Employer home — candidate swipe cards**

Employers view one candidate card at a time showing profile photo, name, age, qualification, employment type, years of experience, expected salary, industries, location, and work tickets. Cards support **drag right to Accept / drag left to Decline** (mouse or touch), quick flick gestures, round **X / Heart** action buttons, keyboard arrow keys, and a **View Full Profile & CV** modal with authorized PDF CV download.

![Employer home displaying swipeable candidate card stack](images/03-employer-home.png)

**4. Search & Manage — candidates, jobs, invitations, and applicants**

Accessible from the **Search & Manage** shortcut on Home and the desktop sidebar, this workspace provides four category pills (**People**, **Job**, **Invited**, **Applied**). Employers can search candidates by name with debounced filtering by industry, minimum experience, and location, download CVs, invite candidates to specific jobs, edit or soft-delete posted jobs, track invitation statuses, and click **Show Interest** on applicants to trigger an instant match.

![Employer search and manage page showing People tab and filters](images/04-employer-search-people.png)

**5. Post a job**

Employers publish new jobs using a form whose company name is locked to their employer profile. Compulsory fields include job title, employment type, job type, workplace type (`On-site`, `Hybrid`, `Remote`), experience required, salary (with live thousand-separator preview), description, and an interactive **Leaflet / OpenStreetMap** map picker that saves address text and latitude/longitude coordinates.

![Employer post a job form with interactive map picker](images/05-employer-post-job.png)

#### Shared features

**6. Interviews schedule**

Whenever both sides show interest in the same job **or** a job seeker accepts an employer invitation, an interview is created automatically under **Schedule** for both accounts. Each entry shows the other party's photo and name/company, the job title, source badge (`Mutual Match` or `Invitation Accepted`), a unique Jitsi Meet room identifier, and a **Join Interview** button opening the video room in a new tab.

![Shared interviews schedule page with Jitsi Meet join button](images/06-interviews-schedule.png)

**7. Subscription plans (Phase 1)**

Every new account starts with a **14-day free trial**. Users can review **Monthly**, **Quarterly**, and **Yearly** plans and click **Get Started** to store the selected plan and active start/end dates in MySQL. Placeholder pricing is shown for Phase 1; no real payment gateway is connected.

![Subscription plans page showing trial and Monthly, Quarterly, Yearly tiers](images/07-subscription-plans.png)

**8. Profile and role switching**

The Profile screen displays the active role's picture/logo, name (or company name), active mode badge, and current subscription status. From here users can open **Edit Profile**, **Push Notification** (Notification Center switches), **Update Plan**, **Phone Verification (Dev Test OTP)**, **Switch User** (toggles between Employer and Job Seeker without logging out), or **Sign out**.

![Shared profile menu with switch user and account settings](images/08-profile.png)

#### Job seeker workspace

**9. Job seeker home — job swipe cards**

Job seekers browse one job card at a time showing company logo, workplace type badge, job title, company name, employment type, experience required, salary, industry, job type, location, and description summary. Swiping **right accepts** (records interest and checks for a match); swiping **left declines** (permanently hides that job for the seeker). Applied and soft-deleted jobs never appear in the deck.

![Job seeker home displaying swipeable job card stack](images/09-seeker-home.png)

**10. Apply tab — More jobs for you**

The Apply screen separates opportunities into **Invited**, **Applied**, and **More jobs for you**. The **More jobs for you** tab lists jobs not yet applied to or declined, loads results in pages of 10, provides a debounced keyword search box, and allows one-click applying directly from the list.

![Job seeker Apply tab showing More jobs for you with keyword search](images/10-seeker-apply-more.png)

**11. Apply tab — Employer invitations**

Invitations sent by employers appear under **Invited** with the company logo, job title, company name, employment type, workplace type, location, and optional message. Accepting displays `"Congratulations! Job accepted!"` and immediately creates an interview with a Jitsi Meet link; declining displays `"Application rejected"`.

![Job seeker invitations tab with Accept and Decline buttons](images/11-seeker-invited.png)

#### Mobile responsive layout

**12. Job seeker home (mobile viewport — 390 × 844)**

On mobile screens, the desktop sidebar collapses into a compact top bar (logo, Search icon, Notification bell with unread badge) and a fixed four-tab bottom navigation bar (**Home**, **Apply**, **Interview**, **Profile** for job seekers; **Home**, **Post Job**, **Interview**, **Profile** for employers).

![Mobile responsive job seeker home view](images/12-seeker-home-mobile.png)

**13. Interviews schedule (mobile viewport — 390 × 844)**

All schedule cards, buttons, badges, and meeting room links reflow cleanly on narrow phone screens without horizontal overflow.

![Mobile responsive interviews schedule view](images/13-interviews-mobile.png)

---

## How the system works

### How an employer hires

1. Registers an account (or signs in) and chooses **Looking for an Employee**.
2. Completes the **8-step Employer Setup Wizard** (Company name → Location with map pin → Industry → Position → Employment type → Salary → Job detail → Square-cropped company logo ≤ 1 MB).
3. Reviews candidates one by one on **Home**, dragging **right to Accept** or **left to Decline** (or using the X/Heart buttons or arrow keys).
4. Publishes roles from **Post Job**, and edits or soft-deletes existing listings from **Search & Manage → Job**.
5. Searches candidates by name and filters by industry, minimum experience, or location under **Search & Manage → People**, inviting candidates to a chosen job.
6. Reviews applicants under **Search & Manage → Applied**, downloads PDF CVs, and clicks **Show Interest** to trigger a match and interview.

### How a job seeker finds work

1. Registers an account (or signs in) and chooses **Looking for Work**.
2. Completes the **12-step Job Seeker Setup Wizard** (Name → Age → Location with map pin → Nationality → Qualification → Tickets 1–5 with optional PDFs → Experience `< age` → Expected salary → Employment type → Multi-select Industries → Square-cropped profile picture ≤ 1 MB → PDF CV ≤ 5 MB).
3. Browses one job card at a time on **Home**, dragging **right to Accept** or **left to Decline**. Declined jobs never reappear.
4. Opens **Apply** to accept/decline employer invitations, track submitted applications, or search and apply from **More jobs for you** (paginated 10 items per page).
5. Updates profile details, optional preferences (`About you`, `Work type`, and multi-select `What I look for in a company`), picture, or CV from **Profile → Edit Profile**.

### How matching and interviews work

1. Job seeker and employer interests are stored separately (`job_swipes`, `candidate_swipes`, and `applications`).
2. Whenever **both sides express interest** for the same job (from swiping or from the employer clicking **Show Interest** on an applicant), HireSwipe sets `is_matched = 1` and automatically calls `ensure_interview()`.
3. Accepting an employer invitation (`invitations.status = 'accepted'`) also creates a match record and calls `ensure_interview()`.
4. `ensure_interview()` generates a unique room name and **Jitsi Meet** URL (`https://meet.jit.si/HireSwipe-Job{id}-{name}-{token}`), inserts a unique record into `interviews`, and dispatches role-scoped notifications to both parties respecting their Notification Center preferences.

### How dual-role switching works

A single user account (`users.id`) can hold one `employer_profiles` record and one `job_seeker_profiles` record. Selecting **Switch User** toggles `active_role` between Employer and Job Seeker without logging out. If the second profile has not been created yet, the user sees a friendly message (`"Please create employer profile first."` or `"Please create employee profile first."`) and is redirected straight into that setup wizard.

---

## Security and data integrity

The PHP implementation includes the following controls:

- **Password hashing:** passwords are stored using PHP `password_hash()` (bcrypt) and checked with `password_verify()`. Plaintext passwords are never stored.
- **SQL injection prevention:** all database queries use **PDO prepared statements** with `PDO::ATTR_EMULATE_PREPARES => false`.
- **XSS prevention:** dynamic HTML output is escaped via `e()` (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`).
- **CSRF protection:** every session generates a random token embedded in a `<meta>` tag and hidden form fields; all state-changing `POST` forms and JSON API requests verify the token with `hash_equals()` and return HTTP `403` on failure.
- **File upload validation:** images are restricted to `JPG`/`PNG` ≤ **1 MB** (checked by `finfo` MIME type + `getimagesize()`, square-cropped/compressed client-side); CVs and ticket attachments are restricted to `PDF` ≤ **5 MB** (checked by extension + `finfo` MIME + `%PDF-` magic header). All files are stored with random generated filenames inside `uploads/`, where `uploads/.htaccess` disables script execution.
- **Authorized file serving:** uploaded avatars/logos are served via `shared/file.php` with strict path allow-listing. PDF CVs are served exclusively through `employer/view-cv.php`, requiring either profile ownership or an active employer profile.
- **Apache hardening:** root `.htaccess` disables directory listing and blocks direct HTTP access to `config/`, `includes/`, `components/`, `database.sql`, and `.md` files.
- **Duplicate prevention & soft deletion:** unique MySQL constraints prevent duplicate swipes, applications, invitations, and interviews. Deleting a job sets `is_deleted = 1` and `deleted_at`, preserving historical applications and interviews.
- **Server-side validation:** enforces email, phone, password match, numeric salary, `experience_years < age` (both PHP and MySQL `CHECK` constraint), minimum 1 and maximum 5 tickets, and safe text length limits.
- **Safe error handling:** `display_errors` is disabled; unexpected PHP/DB errors are logged server-side and users only see friendly messages such as `"Something went wrong please try again later."`.

**Important implementation note:** Phone verification (`auth/verify-phone.php`) uses a clearly labelled **Development Test OTP** displayed on screen so Phase 1 works locally with zero paid SMS providers.

---

## Technology stack

- **PHP 8+** (tested on PHP 8.5.13 in XAMPP)
- **MySQL 8+ / MariaDB 10.4+** (tested on MariaDB 10.11.19)
- **PDO MySQL** (`pdo_mysql`), `fileinfo`, `mbstring`, `openssl`, `session`, `json`
- **HTML5, CSS3, Vanilla JavaScript**
- **Bootstrap 5.3.3** & **Bootstrap Icons 1.11.3** (stored locally in `assets/vendor/`)
- **Leaflet 1.9.4** (stored locally in `assets/vendor/`) + **OpenStreetMap** tiles for location pin picking
- **Jitsi Meet** (`https://meet.jit.si/`) for unique interview video-call URLs
- **Apache** via **XAMPP**

No React, Node.js, Laravel, paid hosting, or paid third-party APIs are required to run the application.

## Requirements

- **XAMPP** (with Apache, PHP 8+, and MariaDB/MySQL)
- PHP extensions enabled: `pdo_mysql`, `fileinfo`, `mbstring`, `openssl`, `session`, `json`
- Modern browser (Chrome, Edge, or Firefox)
- Internet access is only needed for OpenStreetMap map tiles and opening live Jitsi Meet video calls; core application pages and Bootstrap/Leaflet assets load locally.

Check PHP and extensions from PowerShell/terminal:

```bash
php -v
php -m
```

---

## Setup and run

### 1. Place the project in XAMPP

Clone or copy the repository into `C:\xampp\htdocs\HireSwipe\`:

```bash
git clone https://github.com/jainish7-tech/Hierswipe.git C:\xampp\htdocs\HireSwipe
```

### 2. Configure database & app settings

If `config/config.php` does not exist yet (it is listed in `.gitignore` for local overrides), copy `config/config.example.php` to `config/config.php`:

```bat
copy config\config.example.php config\config.php
```

Verify the XAMPP MySQL defaults in `config/config.php`:

```php
'base_url' => '/HireSwipe',
'db' => [
    'host'     => 'localhost',
    'port'     => 3306,
    'name'     => 'hireswipe_db',
    'user'     => 'root',
    'password' => '',
    'charset'  => 'utf8mb4',
],
```

Optional: set `features.google_client_id` to enable live Google Sign-In UI hooks. Facebook login is intentionally excluded in Phase 1.

### 3. Import the database (`database.sql`)

Start **Apache** and **MySQL** from XAMPP Control Panel, then import `database.sql`:

- **Option A — phpMyAdmin:** Open `http://localhost/phpmyadmin` → **Import** → choose `C:\xampp\htdocs\HireSwipe\database.sql` → click **Import**. (`database.sql` creates `hireswipe_db` automatically.)
- **Option B — MySQL CLI:**
  ```powershell
  C:\xampp\mysql\bin\mysql.exe -u root -e "SOURCE C:/xampp/htdocs/HireSwipe/database.sql"
  ```

This creates all **17 normalized tables**, inserts **18 industries** and **19 company preferences**, and loads realistic sample accounts, jobs, applications, invitations, interviews, notifications, and subscriptions.

### 4. Open the application

Visit:

```text
http://localhost/HireSwipe/
```

---

## Sample login credentials

All seeded demo accounts use the password: **`Password123!`**

| Role | Email | Name / Company | Notes |
| --- | --- | --- | --- |
| **Employer** | `employer@hireswipe.demo` | Sarah Jenkins — *HarbourTech Solutions* | ICT employer, 4 active jobs, 1 soft-deleted demo job, Yearly plan |
| **Employer** | `employer2@hireswipe.demo` | Daniel Brooks — *BuildRight Civil Group* | Engineering employer, 4 active jobs |
| **Job Seeker** | `seeker@hireswipe.demo` | Liam Patel | Full-Stack Developer, ICT, 2 tickets, sample PDF CV |
| **Job Seeker** | `seeker2@hireswipe.demo` | Maya Chen | Civil Engineer, 3 tickets, sample PDF CV |
| **Job Seeker** | `seeker3@hireswipe.demo` | Noah Williams | Warehouse Supervisor, 3 tickets, sample PDF CV |
| **Both Roles** | `both@hireswipe.demo` | Priya Sharma — *BrightPath Marketing* | Holds both Employer & Job Seeker profiles (test **Switch User**) |
| **New User** | `newuser@hireswipe.demo` | Alex Rivera | No profile yet — lands on **Role Selection** |

> Convenience tip: the Sign-In page provides one-click buttons to auto-fill these demo emails.

---

## Using the application

### Testing a live mutual match (two-sided flow)

1. Sign in as **Job Seeker** (`seeker2@hireswipe.demo` / `Password123!`).
2. On **Home**, drag **right** on a job posted by **HarbourTech Solutions** (e.g. *Frontend UI Engineer*) to accept.
3. Sign out (or open a second browser profile) and sign in as **Employer** (`employer@hireswipe.demo` / `Password123!`).
4. On **Home**, drag **right** on **Maya Chen** to accept.
5. HireSwipe immediately displays **"It's a Match!"** and adds the interview with a unique **Jitsi Meet** URL to **Interview → Schedule** for both accounts.

### Testing invitations

1. As an **Employer**, open **Search & Manage → People**, search for a candidate, and click **Invite** (choose which job the invitation is for).
2. As that **Job Seeker**, open **Apply → Invited** and click **Accept** (`"Congratulations! Job accepted!"` + interview created) or **Decline** (`"Application rejected"`).

---

## Verification performed

The local build (`http://localhost/HireSwipe/` on PHP 8.5.13 + MariaDB 10.11.19) was verified with:

| Check | Coverage |
| --- | --- |
| PHP Syntax Lint (`php -l`) | All 46 `.php` files checked — **0 syntax errors** |
| Database Import | `database.sql` imported cleanly into `hireswipe_db` — all 17 tables and reference row counts verified |
| Security & Auth Tests | Direct access to `database.sql`, `config/config.php`, `README.md` blocked (`403`); missing CSRF rejected (`403`); invalid login error shown; A4 role redirects verified |
| Functional E2E Flow Tests | Registration validation, `Experience >= Age` refusal, Job create/edit/soft-delete, debounced search APIs, duplicate invite `409` block, rejected job never returning, mutual match → automatic Jitsi interview, invitation accept/decline messages, persistent notification toggles across logout/login, dual-role switching, single-role setup prompt, plan selection, test OTP, and valid PDF CV downloads |
| Visual & Responsive Checks | Desktop (`1280×820`) and mobile (`390×844`) screenshots captured via headless Chrome and reviewed; layout alignment and swipe deck polish verified |

---

## Project structure

```text
HireSwipe/
├── images/                     # README screenshots displayed on GitHub
│   ├── 01-landing.png
│   ├── 02-login.png
│   ├── 03-employer-home.png
│   ├── 04-employer-search-people.png
│   ├── 05-employer-post-job.png
│   ├── 06-interviews-schedule.png
│   ├── 07-subscription-plans.png
│   ├── 08-profile.png
│   ├── 09-seeker-home.png
│   ├── 10-seeker-apply-more.png
│   ├── 11-seeker-invited.png
│   ├── 12-seeker-home-mobile.png
│   └── 13-interviews-mobile.png
├── api/                        # AJAX JSON endpoints (CSRF & role protected)
│   ├── apply.php               # Apply to job + accept/decline invitations
│   ├── delete-job.php          # Soft-delete job
│   ├── invite.php              # Invite candidate (duplicate protected)
│   ├── notifications.php       # Unread count, mark read, toggle switches
│   ├── search-jobs.php         # Debounced paginated job search (10/page)
│   ├── search-people.php       # Debounced paginated candidate search + filters
│   ├── show-interest.php       # Employer shows interest -> match & interview
│   └── swipe.php               # Right/left swipe + auto match & Jitsi interview
├── assets/
│   ├── css/app.css             # HireSwipe Navy (#162A4A) + Orange (#F26B21) theme
│   ├── img/                    # logo.svg, default-avatar.svg, default-company.svg
│   ├── js/                     # app.js, swipe.js, wizard.js, map-picker.js
│   └── vendor/                 # Local Bootstrap 5.3.3, Icons 1.11.3, Leaflet 1.9.4
├── auth/
│   ├── login.php
│   ├── logout.php
│   ├── register.php
│   ├── role-select.php         # "Looking for an Employee" / "Looking for Work"
│   └── verify-phone.php        # Clearly labelled Development Test OTP
├── components/
│   ├── footer.php
│   ├── head.php
│   ├── map_picker.php          # Reusable Leaflet + OpenStreetMap picker
│   ├── modals.php              # Confirm delete & Match celebration modals
│   └── nav.php                 # Desktop sidebar + mobile header & bottom nav
├── config/
│   ├── config.php              # Local DB/app config (git-ignored)
│   └── config.example.php      # Configuration template
├── docs/
│   ├── USER_GUIDE.md
│   └── screenshots/
├── employer/
│   ├── edit-job.php
│   ├── home.php                # Candidate swipe deck
│   ├── post-job.php
│   ├── search.php              # People | Job | Invited | Applied
│   └── view-cv.php             # Authorized PDF CV download
├── includes/
│   ├── auth.php
│   ├── bootstrap.php
│   ├── csrf.php
│   ├── db.php
│   ├── helpers.php
│   ├── lang.php                # Centralized English UI messages
│   ├── upload.php
│   └── validation.php
├── job-seeker/
│   ├── apply.php               # Invited | Applied | More jobs for you
│   └── home.php                # Job swipe deck
├── setup/
│   ├── employer.php            # 8-step setup wizard
│   └── job-seeker.php          # 12-step setup wizard
├── shared/
│   ├── edit-profile.php
│   ├── file.php                # Safe media server for avatars/logos
│   ├── interviews.php          # Schedule + Jitsi Meet links
│   ├── notification-settings.php
│   ├── notifications.php
│   ├── plans.php
│   ├── profile.php
│   └── switch-role.php
├── uploads/
│   ├── .htaccess               # Disables script execution inside uploads/
│   ├── avatars/
│   ├── cvs/
│   ├── logos/
│   └── tickets/
├── .gitignore
├── .htaccess                   # Apache hardening & blocks sensitive files
├── database.sql                # Complete schema + reference + sample data
└── index.php                   # Public landing page (smart redirect if signed in)
```

---

## Troubleshooting

| Problem | What to check |
| --- | --- |
| Page does not open | Confirm Apache is running in XAMPP and the folder is at `C:\xampp\htdocs\HireSwipe\`. |
| Database unavailable screen | Confirm MySQL/MariaDB is running and `database.sql` has been imported into `hireswipe_db`. Check credentials in `config/config.php`. |
| `config/config.php` missing after cloning | Copy `config/config.example.php` to `config/config.php` and update DB settings. |
| Swipe deck feels stale after updates | Hard refresh the browser (`Ctrl+F5`) to load the latest cached `swipe.js` and `app.css`. |
| Map tiles do not load | Confirm internet access is available (Leaflet JS/CSS is local; OpenStreetMap tiles load online). You can still click the map box to pin coordinates. |
| CV/image upload rejected | Images must be `JPG`/`PNG` ≤ 1 MB. CVs and ticket attachments must be valid `PDF` files ≤ 5 MB. |
| Sample CVs missing after clone | Sample CV PDFs live locally in `uploads/cvs/` (git-ignored). Upload a new CV from **Profile → Edit Profile** or copy the sample PDFs. |
| CSRF / session expired error | Refresh the page and ensure cookies are enabled for `localhost`. |

---

## Deployment and production notes

Before deploying outside localhost:

- Store real database credentials and API keys outside source control (`config/config.php` is already git-ignored).
- Enable HTTPS and set `secure => true` for session cookies.
- Use a dedicated MySQL user with least-privilege permissions instead of `root`.
- Move `uploads/` outside the public web root if supported by your host, and keep script execution disabled.
- Keep `debug` set to `false` and `display_errors` off so raw PHP/SQL errors are never exposed.
- Set up regular MySQL backups and replace placeholder subscription pricing with live billing integration if moving to Phase 2.

---

## Current scope and future enhancements

Per the Phase 1 client requirements document, the following items are intentionally out of scope in Phase 1 and reserved for later phases:

- Online payment gateway and invoicing (plans store selection and dates only).
- Built-in video calling (external Jitsi Meet room links are used).
- Direct in-app chat between employer and job seeker.
- Facebook login (Google login configuration hook is optional).
- Languages other than English (strings are centralized in `includes/lang.php` for easy translation later).
- Native mobile app (Phase 1 is a mobile-first responsive web application).
- Administrator panel and analytics dashboard.
- Calendar scheduling and email/SMS reminders.

---

*Built as a complete Core PHP 8 & MySQL implementation of the HireSwipe Phase 1 Client Requirements.*
