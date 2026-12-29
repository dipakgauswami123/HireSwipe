# HireSwipe — Phase 1 User Guide

Welcome to **HireSwipe** (*Efficient recruitment processes*). This short guide walks through the major Employer and Job Seeker workflows with screenshots captured from the live local application (`http://localhost/HireSwipe/`).

---

## 1. Landing Page & Authentication

Visitors arrive at a clean landing page highlighting HireSwipe's swipe-style recruitment model, dual-role accounts, and automatic Jitsi video interview rooms.

![HireSwipe Landing Page](screenshots/01_landing.png)

New users register with **email, phone, password, and confirm password** (receiving an automatic **14-day free trial**). Returning users sign in from the unified Sign-In screen (which also includes quick-fill demo account buttons for testing).

![HireSwipe Sign In Page](screenshots/02_login.png)

> **Phone Verification (Dev):** A clearly labelled Development Test OTP flow is available at `auth/verify-phone.php` without requiring a paid SMS gateway.

---

## 2. Role Selection & Setup Wizards

After registration, users without a profile see two big choices:
- **Looking for an Employee** → Launches the **8-step Employer Setup Wizard** (Company name → Location with Leaflet/OpenStreetMap pin → Industry → Position → Employment type → Salary → Job detail → Square-cropped Company logo ≤ 1 MB).
- **Looking for Work** → Launches the **12-step Job Seeker Setup Wizard** (Name → Age → Location with Map → Nationality → Qualification → Tickets 1–5 with optional PDFs → Experience `< age` → Expected salary → Employment type → Multi-select Industries → Profile picture ≤ 1 MB → PDF CV ≤ 5 MB).

---

## 3. Employer Workflows

### Discover Candidates (Home)
Employers see one candidate card at a time showing photo, name, age, qualification, industry, employment type, experience, expected salary, and tickets. Drag right/left or click **Accept / Reject** (or use arrow keys). Tapping **Info / View Full Profile & CV** opens full details and an authorized PDF CV download link.

![Employer Home Candidate Swipe Cards](screenshots/03_employer_home.png)

### Search & Manage (People / Job / Invited / Applied)
Accessible from the **Search & Manage** shortcut on Home (and desktop sidebar), employers can:
- **People:** Debounced keyword search by name, filter by industry/experience/location, download CVs, and **Invite** candidates to a specific job.
- **Job:** View, edit (`Edit Job Details` → `Update Job`), and soft-delete posted jobs.
- **Invited:** Track sent invitations (`pending`, `accepted`, `declined`).
- **Applied:** View job applicants, download CVs, and click **Show Interest** to instantly trigger a match and interview.

![Employer Search People](screenshots/04_employer_search_people.png)

### Post a Job
The company name is pre-filled and locked from the employer profile. Employers choose Employment Type, Job Type, Workplace Type (`On-site`, `Hybrid`, `Remote`), Experience Required, Salary (with thousand-separator preview), Description, and pin the exact **Job Location** on an interactive OpenStreetMap map.

![Employer Post Job](screenshots/05_employer_post_job.png)

---

## 4. Job Seeker Workflows

### Find Your Next Job (Home)
Job seekers browse one job card at a time with company logo, title, workplace badge, employment type, experience required, salary, and full job details modal. Rejected, applied, or soft-deleted jobs never reappear.

![Job Seeker Home Job Cards](screenshots/09_seeker_home.png)

### Apply Tab (Invited / Applied / More jobs for you)
- **Invited:** Accept (shows `"Congratulations! Job accepted!"` and creates an interview) or Decline (`"Application rejected"`).
- **Applied:** Track submitted applications and jump directly to interviews once matched.
- **More jobs for you:** Debounced keyword search + paginated results (10 per page) with one-click **Apply**.

![Job Seeker Invitations](screenshots/11_seeker_invited.png)

![Job Seeker More Jobs Search](screenshots/10_seeker_apply_more.png)

---

## 5. Interviews, Profile & Subscription Plans

### Schedule & Jitsi Video Interviews
Whenever both sides express interest in the same job **or** a job seeker accepts an invitation, HireSwipe automatically creates an interview entry under **Schedule** with a unique **Jitsi Meet** room URL and a **Join Interview** button.

![Interviews Schedule](screenshots/06_interviews_schedule.png)

### Profile, Switch User & Notification Center
From **Profile**, users can edit their basic details, replace their photo/logo or CV, configure persistent **Notification Center** toggles (master switch + role-specific switches), update their subscription plan, **Switch User** between Employer and Job Seeker without logging out, or sign out.

![Profile Screen](screenshots/08_profile.png)

### Subscription Plans (Phase 1)
Every new user receives a **14-day free trial**. Choosing **Monthly, Quarterly, or Yearly** records the selected plan and active date range in MySQL (no real payments in Phase 1).

![Subscription Plans](screenshots/07_subscription_plans.png)

---

## 6. Mobile Responsive Design

HireSwipe is designed mobile-first with a compact top header (Search + Notifications bell) and a fixed 4-tab bottom navigation bar usable cleanly down to `360px` phone screens.

| Job Seeker Home (Mobile) | Interviews (Mobile) |
| :---: | :---: |
| ![Mobile Job Seeker Home](screenshots/12_seeker_home_mobile.png) | ![Mobile Interviews](screenshots/13_interviews_mobile.png) |
