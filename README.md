# DWCC QuizGuard

**DWCC QuizGuard** is a responsive web-based quiz administration, anti-cheat proctoring, and academic reporting platform built with **Laravel 13** for **Divine Word College of Calapan (DWCC)**. Accessible from both desktop and mobile web browsers without requiring a separate native mobile app installation, it supports **Admin**, **Teacher**, and **Student** portals with Email OTP verification, mandatory first-time password setup, real-time exam monitoring, SIT-transmuted grading, retake appeals, and automated PDF/Excel/CSV reporting.

> **Mobile Browser Note (Students):** Mobile web browser access is designed for **student** quiz-taking and portal views as a responsive web application. Because proctoring relies on browser APIs (such as full-screen requests, viewport checks, visibility/pagehide events, and window focus checks), proctoring behavior can vary across mobile browsers compared to desktop browsers.

---

## Tech Stack & Local Environment

- **Local Server Stack:** Laragon (Apache / Nginx + PHP 8.3+ + MySQL)
- **Database Manager:** HeidiSQL
- **Backend:** Laravel 13 (`laravel/framework ^13.17`)
- **Frontend:** Blade Templates, Tailwind CSS (CDN), Chart.js (`chartjs-chart-boxplot`)
- **PDF Generation & Parsing:** `barryvdh/laravel-dompdf` (`^3.1`), `smalot/pdfparser` (`^2.13`)
- **Spreadsheets & Document Parsing:** Native PHP `ZipArchive` (`.docx` & `.xlsx` parsing + multi-sheet `.xlsx` OOXML export), `.txt`, Moodle `.gift`, and `.csv`
- **Caching & Notifications:** Laravel Cache (live quiz announcements), SMTP Mail (Email OTP & automated report delivery)
- **Authentication & Security:** Session auth, Email OTP verification, mandatory first-time password replacement (`password_changed`), SQL-safe password complexity enforcement, Role-based middleware (`admin`, `teacher`, `student`)

---

## Key Features

### 1. Admin Portal
- **User Management (`/admin/users`)**: Create, edit, search, filter, and toggle user accounts (`student`, `teacher`, `admin`), with safeguards preventing deactivation of teachers handling active subjects, sections, quizzes, or live sessions.
- **Bulk CSV Import**: Import users with automatic department normalization (`SIT`, `SOA`, `SOE`, `SBHTM`), minimum 5-digit School ID validation, and automatic default passwords (`LASTNAME` + `SCHOOL_ID`, e.g., `TOLENTINO47696`).
- **System Activity Logs (`/admin/logs`)**: Tracks logins, failed logins, account updates, department changes, password updates, grade overrides, retake appeals, auto-submissions, and report exports.
- **Dashboard (`/admin/dashboard`)**: Displays live database latency, active exam sessions, 24-hour security events chart, and mailer status.

### 2. Teacher Portal
- **Subjects, Sections & Roster Import (`/teacher/subjects`, `/teacher/sections`)**:
  - Manage subjects and uppercase-normalized sections without duplicates, lock/unlock rosters, and cascade deactivation cleanly (blocking subject/section deactivation if an active or ongoing quiz exists).
  - Bulk-import enrolled student rosters (`.csv`, `.txt`, `.xlsx` with downloadable CSV template) or enroll students individually.
- **Question Bank Library (`/teacher/question-banks`)**: Upload and manage reusable question banks from `.docx`, `.pdf`, `.txt`, and Moodle `.gift` files with a minimum 10-item requirement and duplicate-upload protection.
- **Quiz Setup & Editing (`/teacher/quizzes`)**:
  - Create quizzes manually or from an existing Question Bank—editing pulled question prompts, choices, answers, and point values directly in the live setup preview—and edit existing quizzes anytime.
  - Enforces **SIT Transmutation Table (No Exam - 65)** point totals (`10, 15, 20, ..., 100` pts; passing at `>= 75%` transmuted).
  - Configurable options: time limit, per-question timing, shuffle questions, shuffle choices, **allow post-quiz answer review**, and **allowed violation limit** (with sequential no-backtracking pacing and a 2-skip limit per question).
- **Live Quiz Monitoring (`/teacher/quizzes/{id}/live`)**:
  - Real-time 3-second polling dashboard identifying students strictly by **School ID**, showing live KPIs (`Taking now`, `Submitted`, `Not started`, `Violations`), Live Leaderboard, Live Violation Feed, announcement broadcasts, and early quiz termination.
- **Quiz Results, Analytics, Grade Override & Appeals (`/teacher/quizzes/{id}/results`)**:
  - Distinct student submission counts (displaying each student's highest-scoring try) with a modal to inspect all tries.
  - Visual **Chart.js** graphs for student scores, per-question accuracy (with percentage tooltips), and a **Score Distribution Box Plot**.
  - Wayground-style question accuracy pills (`2/10 correct`), average time per question, student search, and dynamic violation-count filter.
  - Detailed attempt inspection (`/teacher/attempts/{id}`) showing student answers (`A - Term`), correct answers, violation logs with duration, and **Mark Correct / Mark Wrong** manual grade overrides that automatically update scores, charts, and reports.
  - **Retake Appeals Review**: Inspect student appeals for auto-submitted attempts and approve an exclusive per-student `retake_until` deadline (or reject) without reopening the quiz for the entire class.
- **Bundled Reports & Email Export (`/teacher/reports`)**:
  - Filter teacher quizzes by **Subject**, **Section**, and **Date Range**.
  - Export filtered reports directly to the teacher's email as **exclusively PDF + CSV** (for single quizzes) or **multi-page landscape PDF + multi-sheet `.xlsx` workbook** (one page/sheet per quiz for bundled exports).

### 3. Student Portal
- **Dashboard & Quizzes (`/student/dashboard`, `/student/quizzes`)**: Join quizzes by access code (strictly validated against section enrollment—no self-enrollment), track Available/Upcoming/Completed quizzes, and access teacher-approved personal retake windows.
- **Proctored Exam Room (`/student/attempts/{id}`)**:
  - Enforces full-screen mode (where supported by the browser) and blocks desktop side-panels or mobile split-screen views (keyboard-safe).
  - Detects and logs **tab switching**, **window switching**, **full-screen exit**, **mobile app minimization** (`visibilitychange`, `pagehide`, `freeze`), **floating-app focus loss** (`!document.hasFocus()`), **copy/drag attempts**, and **screenshot/print shortcuts** (`PrintScreen`, `Win+Shift+S`, `Cmd+Shift+3/4/5`, `Ctrl/Cmd+P`, plus `@media print` blocking).
  - **Offline Screen Lock**: Immediately locks/blurs the exam screen when Wi-Fi drops while the timer runs, allowing resume upon reconnection or auto-submitting if time/quiz expires.
  - **Sequential Wayground-Style Pacing**: Non-clickable Question Progress tracker, no backtracking, and a **maximum of 2 skips per question** (must answer once skips are exhausted).
  - Automatically submits and locks the attempt when violations exceed the teacher's allowed limit or when time expires.
- **Practice Reviewer (`/student/reviewer`)**: Ungraded flashcard-style practice mode scoped strictly to enrolled sections for **closed quizzes where the teacher enabled answer review** (raw uploaded question banks stay hidden).
- **Profile, Quiz History, Review & Appeals (`/student/profile`, `/student/attempts/{id}/result`)**:
  - Enforces mandatory first-time custom password replacement (`password_changed`) after Email OTP verification/login via `RoleMiddleware`, with eye toggles, disabled copy/paste, and SQL-safe special character validation.
  - View transmuted quiz history, open an interactive **Answer Review** modal with **Download PDF** and **Email PDF** options (when enabled by the teacher), and submit **Retake Appeals** (e.g., for power outages or connection drops) on auto-submitted attempts.

---

## Limitations

1. **SIT-Specific Grading Transmutation Table:** The automated grade computation relies exclusively on the **School of Information and Technology (SIT)** "No Exam – 65" transmutation scale (requiring 10–100 total points in multiples of 5, with 75% transmuted as passing). While accounts support `SIT`, `SOA`, `SOE`, and `SBHTM`, automated transmuted grading currently follows the SIT standard.
2. **Browser Security Boundaries on Hardware Screenshots & External Devices:** Because DWCC QuizGuard runs in standard web browsers rather than a native mobile app or locked kiosk browser (such as Safe Exam Browser), JavaScript cannot block OS-level hardware screenshots, system screen recording, or external secondary cameras/devices; instead, it uses shortcut interception, `@media print` blocking, copy/drag prevention, viewport checks, and focus/visibility monitoring.
3. **Mobile Browser API Variance:** Mobile proctoring depends on browser-supported APIs (for example, iOS Safari does not support the HTML5 Fullscreen API on document elements, so monitoring relies on `visibilitychange`, `pagehide`, `blur`, `document.hasFocus()`, and viewport checks).
4. **Connectivity & SMTP Dependency:** Live monitoring (3-second polling), offline detection, Email OTP verification, and automated report delivery require active internet connectivity and valid SMTP configuration.

---

## Database Schema Overview

Core tables managed in MySQL (HeidiSQL) across 11 relational tables:
- `users` (includes `password_changed`), `activity_logs`
- `subjects`, `sections`, `section_students`
- `question_banks`, `questions`
- `quizzes`, `attempts` (includes appeal & `retake_until` columns), `student_answers`, `violation_logs`

---


## Local Setup & Installation (Laragon + HeidiSQL)

### 1. Place Project in Laragon
Clone or move the project folder inside Laragon's `www` directory (e.g., `C:\laragon\www\quizguard`):

```bash
cd D:\laragon\www
git clone [https://github.com/jct05/QUIZGUARD.git](https://github.com/jct05/QUIZGUARD.git)
cd QUIZGUARD
```

### 2. Start Laragon Services

Open Laragon and click **Start All** to start Apache/Nginx and MySQL. (Ensure Laragon is using PHP 8.3+.)

### 3. Create Database in HeidiSQL

1. In Laragon, click **Database** to launch HeidiSQL.
2. Connect to your local MySQL server (`127.0.0.1`, port `3306`, user `root`, empty password by default in Laragon).
3. Right-click the connection in the left panel → **Create new** → **Database**.
4. Name it `quizguard` (collation `utf8mb4_unicode_ci`) and click **OK**.

### 4. Install Dependencies & Configure .env

Open Laragon's Terminal inside `D:\laragon\www\QUIZGUARD` (or your project directory):

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```
Update your .env file with your Laragon MySQL and SMTP mail settings (required for OTP verification and emailed PDF/CSV reports):

APP_URL=http://127.0.0.1:8000
APP_TIMEZONE=Asia/Manila

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=quizguard
DB_USERNAME=root
DB_PASSWORD=

SESSION_DRIVER=file

QUEUE_CONNECTION=database

CACHE_STORE=file

MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.gmail.com
MAIL_PORT=465
MAIL_USERNAME=your-dwcc.quizguard@gmail.com
MAIL_PASSWORD="kwsbyfpsbejuetjg"
MAIL_FROM_ADDRESS="dwcc.quizguard@gmail.com"
MAIL_FROM_NAME="Quizguard"

### 5. Run Database Migrations

Ensure your `.env` database settings match the `quizguard` database you created in HeidiSQL, then run:

```bash
php artisan migrate --seed
```

### 6. Run the Application

**Via Artisan server:**

```bash
php artisan serve
```

### 7. Default Admin Credentials

Once the server is running (`php artisan serve`), open your browser and go to **`http://127.0.0.1:8000/login`**, then sign in with the seeded administrator account:

| Field | Value |
| :--- | :--- |
| **Login URL** | `http://127.0.0.1:8000/login` |
| **Email** | `johncarlo.tolentino@dwcc.edu.ph` |
| **Password** | `password` |
| **Role** | `admin` |

> **Note:** From the **Admin Portal (`/admin/users`)**, you can create or bulk-import Teacher and Student accounts, which will receive their 6-digit OTP verification codes via your configured SMTP email.

## Useful Artisan Commands

```bash
# Clear compiled Blade views after editing templates
php artisan view:clear

# Clear configuration cache after editing .env or config files
php artisan config:clear

# Clear application, config, route, and view caches at once
php artisan optimize:clear

# Re-run seeders standalone
php artisan db:seed

# Drop all tables, re-run migrations, and re-seed (destructive: wipes existing data)
php artisan migrate:fresh --seed

# Inspect registered application routes
php artisan route:list
```

## License

Created as an academic project/capstone/coursework output for **Systems Integration** and **Advanced Database** at **Divine Word College of Calapan (DWCC)**.