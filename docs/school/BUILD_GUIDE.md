# Vibe Coding Build Guide

> **Reverse-engineered from existing repo shahbzshah/school on 2026-12-29 — verify before trusting.**

## 1. The Complete Workflow  
**IDEA → RESEARCH → DEFINE USER → PRD → TECH STACK → ARCHITECTURE → DESIGN → PROJECT RULES → TASK BREAKDOWN → SETUP → DEVELOPMENT → TESTING → SECURITY REVIEW → CODE REVIEW → PREVIEW DEPLOY → QA → PRODUCTION → MONITORING → ITERATION**  
Never jump from *IDEA* straight to AI‑generated code; always pass through the preceding gates.

---

## 2. Define What to Build  

| # | Question | Expected Answer for *School* |
|---|----------|------------------------------|
| 1 | What problem are you solving? | Fragmented school administration (student records, attendance, grades, payments) that currently requires multiple disconnected tools. |
| 2 | Who is the user? | School administrators, teachers, students, and parents who need a single web portal to manage academic and financial data. |
| 3 | What is the main outcome? | A functional Laravel‑based portal where users can log in, view/manage courses, record attendance, assign grades, and process payments. |
| 4 | What is the MVP – core features only? | • User authentication (Laravel Sanctum/Passport)  • Student & teacher CRUD  • Course creation & enrollment  • Attendance logging  • Grade entry & report view  • Basic payment integration (MercadoPago/PayPal). |
| 5 | What is explicitly OUT of scope for v1? | • Mobile native apps (iOS/Android)  • Advanced analytics dashboards  • Multi‑school federation  • API for third‑party LMS integration  • Internationalization (i18n). |

---

## 3. Research Before Coding  

- **User research** – Interview a small sample of school admins and teachers to confirm the need for a unified portal and to prioritize the MVP features listed above.  
- **Competitor analysis** – Real‑world competitors: *InfixEdu* (the original repo), *Fedena*, *OpenSIS*, *SchoolTime*. Document each competitor’s core modules, UI style, pricing tier, and noted weaknesses (e.g., steep learning curve, limited payment gateways).  
- **Technical feasibility** – Verify that all required Laravel packages (passport, sanctum, laravel‑modules, omnipay, mercadopago, paypal) are compatible with PHP 8.x. Check hosting options that support Laravel (e.g., Laravel Forge, Vapor, or a VPS with Apache/Nginx + MySQL). Estimate monthly cost for a small‑to‑medium school (≈ $30‑$50 for VPS, plus optional SSL).  
- **Documentation sources** – Use official Laravel docs, Laravel‑Modules docs, and the vendor package READMEs; avoid community blog snippets unless they reference official docs.

---

## 4. Choose Your AI Coding Tool  

| Tool | Strengths for this repo | Why it fits *School* |
|------|------------------------|----------------------|
| **Replit** | Browser IDE, instant Laravel starter templates, live preview | Quick prototyping of Blade views without local install. |
| **Cursor** | Works on existing Git repos, can navigate large PHP codebases, offers inline suggestions | Ideal for refactoring the imported repo and adding new modules. |
| **Claude Code** | Terminal‑style, can run Composer commands, respects .gitignore | Good for batch tasks (e.g., running migrations, generating models). |
| **Recommended** | **Cursor** – because the project already exists on GitHub, Cursor can clone the repo, understand the Laravel structure, and let the developer iterate safely with version control. |

---

## 5. Environment Setup  

| Tool | Install Command | Version Check |
|------|----------------|---------------|
| **Git** | `git --version` (install from https://git-scm.com) | ≥ 2.30 |
| **PHP** | `php -v` (install via https://php.net) | 8.1 or higher |
| **Composer** | `curl -sS https://getcomposer.org/installer \| php && mv composer.phar /usr/local/bin/composer` | `composer --version` |
| **Node.js** (for Laravel Mix assets) | `npm install -g npm` | ≥ 18 |
| **Laravel Installer** (optional) | `composer global require laravel/installer` | `laravel --version` |
| **Database client** (MySQL/MariaDB) | `mysql --version` | ≥ 8.0 |
| **Docker** (optional, for reproducible dev env) | Follow Docker Desktop install guide | `docker --version` |
| **IDE** | VS Code (recommended) – install PHP Intelephense, Blade formatter extensions | – |

**Setup steps**  
1. Clone the repo: `git clone https://github.com/shahbzshah/school.git && cd school`  
2. Install PHP dependencies: `composer install`  
3. Copy env file: `cp .env.example .env` and generate app key: `php artisan key:generate`  
4. Install front‑end assets: `npm install && npm run dev`  
5. Run migrations (DB not yet configured – see `.env.example`): `php artisan migrate`  
6. Start local server: `php artisan serve` (http://127.0.0.1:8000).  

---

## 6. Project Scaffolding  

```bash
# 1️⃣ Initialise a fresh repo (if starting from scratch)
mkdir school-project && cd school-project
git init
composer create-project --prefer-dist laravel/laravel . "9.*"
# 2️⃣ Add Laravel Modules (already present in upstream)
composer require nwidart/laravel-modules
# 3️⃣ Commit baseline
git add . && git commit -m "Initial Laravel + Modules scaffold"
# 4️⃣ Push to GitHub (create repo first)
git remote add origin git@github.com:YOURORG/school-project.git
git push -u origin main
```

### Recommended Directory Tree (high‑level)

```
school-project/
├─ docs/
│  ├─ PRD.md            # Product Requirements Document
│  ├─ ARCHITECTURE.md   # System diagram & component contracts
│  ├─ DESIGN.md         # UI style guide (Blade components, colors)
│  ├─ RULES.md          # AI rulebook & coding conventions
│  ├─ TASKS.md          # Incremental checklist
│  ├─ DECISIONS.md      # ADR log
│  ├─ MEMORY.md         # Current status & next steps
│  └─ TEST_PLAN.md      # Feature‑by‑feature test matrix
├─ rules/                # AI‑specific prompt files (e.g., cursor‑rules.txt)
├─ app/
│  ├─ Http/
│  └─ Modules/          # Feature modules (Students, Teachers, Courses, Payments)
├─ bootstrap/
├─ config/
├─ database/
│  ├─ migrations/
│  └─ seeders/
├─ public/
│  └─ css/, js/
├─ resources/
│  ├─ views/            # Blade templates
│  └─ css/
├─ routes/
│  └─ web.php
├─ tests/
│  ├─ Feature/
│  └─ Unit/
├─ .env.example
├─ .gitignore
├─ composer.json
├─ package.json
└─ README.md
```

**One‑line purpose of each top‑level entry**

- `docs/` – source of truth for product, design, and technical decisions.  
- `rules/` – AI‑prompt files that enforce the project rulebook.  
- `app/Modules/` – self‑contained Laravel modules (each feature lives here).  
- `resources/views/` – Blade UI files; the only front‑end code.  
- `tests/` – PHPUnit test suite (unit & feature).  
- `.env.example` – list of required environment variables (DB, mail, payment keys).  
- `README.md` – quick‑start guide and high‑level overview.  

With this scaffold, every subsequent change lives inside a module, is version‑controlled from day one, and can be referenced by the AI tools without ambiguity.

## 7. Documentation Set

**PRD.md (Product Requirements Document)**
*   **Problem Statement:** Educational institutions lack a unified, efficient platform to manage student data, track attendance, calculate grades, and process payments, leading to administrative bottlenecks and data silos.
*   **Target Users:**
    *   **Admins:** Manage users, classes, and financial records.
    *   **Teachers:** Input attendance, grade assignments, and view student progress.
    *   **Students:** View schedules, grades, and fee status.
*   **Goals:** Create a centralized Laravel-based system to streamline school operations.
*   **Functional Requirements (Numbered):**
    1.  User authentication (Admin/Teacher/Student roles).
    2.  Dashboard with role-specific widgets (e.g., Admin: Total Students; Teacher: Today's Attendance).
    3.  Student Management (CRUD operations for student profiles, classes, and parents).
    4.  Attendance Tracking (Daily logs per class).
    5.  Grade Management (Input and calculation of marks).
    6.  Fee Management (View pending fees, payment status).
*   **Non-Functional Requirements:**
    1.  System must be responsive (Mobile/Tablet/Desktop).
    2.  Data must be persisted securely in the database.
*   **Success Criteria:** Admins can add a student and see them appear in the dashboard within 10 seconds.

**ARCHITECTURE.md (System Design)**
*   **Overview:** Modular Laravel application using the `nwidart/laravel-modules` package.
*   **Folder Structure:**
    *   `app/Modules/`: Container for distinct features (e.g., `Students`, `Attendance`, `Grades`).
    *   `database/migrations/`: Schema definitions (students table, attendance table, etc.).
    *   `routes/`: API routes (`api.php`) and Web routes (`web.php`).
*   **Data Flow:**
    *   User Request -> Web Route -> Controller -> Service Layer (Business Logic) -> Eloquent Model -> Database.
    *   Frontend (Blade) -> API (JSON) -> JavaScript/Axios -> Update UI.
*   **Architectural Rules:**
    *   Controllers must be thin; move complex logic to Services or Models.
    *   Use Form Requests for all validation.
    *   Always use Eloquent relationships (e.g., `Student::class` belongs to `Class`).

**DESIGN.md (Visual System)**
*   **Style:** Clean, professional, and accessible.
*   **Typography:** Inter or Roboto (System fonts) for readability.
*   **Colors:**
    *   Primary: `#2563EB` (Royal Blue)
    *   Secondary: `#64748B` (Slate Gray)
    *   Background: `#F8FAFC` (Very Light Gray)
    *   Surface: `#FFFFFF` (White)
*   **Components:**
    *   **Cards:** White background, subtle shadow, rounded corners (8px).
    *   **Buttons:** Primary (Blue), Danger (Red), outlined (Gray). Full width on mobile, auto width on desktop.
    *   **Tables:** Striped rows, clear headers, hover effects.
*   **Responsive:** Grid layout for dashboards (Sidebar fixed on desktop, collapsible on mobile).

**RULES.md (The AI Rulebook)**
*   **General:**
    *   Use the `Modules` folder structure for every new feature.
    *   Never use `DB::raw` or raw SQL queries unless absolutely necessary.
    *   Always write Blade templates with `@csrf` and `@error` directives.
*   **Before Coding:**
    *   Create the migration file first (`php artisan make:migration`).
    *   Define the Eloquent Model before the Controller.
*   **UI:**
    *   Use Tailwind CSS (if installed) or plain Bootstrap (if legacy). *Note: Stick to the project's existing CSS approach.*
    *   Ensure all forms have validation labels.
*   **Security:**
    *   Sanitize all inputs.
    *   Use Role-Based Access Control (RBAC) to ensure Teachers can only edit their own class grades.

**TASKS.md (Phased Breakdown)**
*   [ ] **Phase 1: Setup & Foundation**
    *   [ ] Install Laravel with `nwidart/laravel-modules`.
    *   [ ] Configure `.env` (DB, App URL).
    *   [ ] Create `Core` module (User, Role, Permission).
*   [ ] **Phase 2: Authentication**
    *   [ ] Implement Login/Logout views (Blade).
    *   [ ] Create Auth Controllers.
    *   [ ] Implement Role Middleware.
*   [ ] **Phase 3: Student Management**
    *   [ ] Create Student Model & Migration.
    *   [ ] Build Student Index & Create views.
    *   [ ] Implement Student Edit/Delete logic.
*   [ ] **Phase 4: Dashboard**
    *   [ ] Build main dashboard layout (Sidebar + Topbar).
    *   [ ] Add role-specific widgets.

**DECISIONS.md (Architecture Decision Records)**
*   **ADR-001: Modular Architecture**
    *   *Decision:* Use `nwidart/laravel-modules`.
    *   *Reason:* Keeps the monolithic Laravel app clean and scalable as features grow (Students, Grades, Finance).
*   **ADR-002: Authentication**
    *   *Decision:* Use Laravel Breeze or Sanctum (implied by `laravel/passport` in deps).
    *   *Reason:* Simple, secure, and handles API tokens for future mobile integration.

**MEMORY.md (Project Status)**
*   **Status:** In Development.
*   **Last Completed:** Environment setup on local machine.
*   **Current Task:** Creating the PRD and Architecture documents.
*   **Known Issues:** None yet.
*   **Next Step:** Begin Phase 1 setup by initializing the `Core` module.

**TEST_PLAN.md (Acceptance Criteria)**
*   **Login:** Valid credentials redirect to Dashboard; Invalid shows error.
*   **Student Creation:** Admin can add a student; data appears in the list; database record is created.
*   **Responsiveness:** Dashboard sidebar collapses on mobile view (<768px).
*   **Security:** Unauthenticated users cannot access `/dashboard`.

**SECURITY.md (Compliance)**
*   **Auth:** All routes protected by `auth` middleware.
*   **CSRF:** All forms use `@csrf`.
*   **Input:** All inputs validated via Form Requests.
*   **Secrets:** `.env` file excluded from Git; use `env()` helper in PHP.

**.env.example (Configuration)**
*   APP_NAME=School
*   APP_ENV=local
*   APP_KEY=
*   DB_CONNECTION=mysql
*   DB_HOST=127.0.0.1
*   DB_PORT=3306
*   DB_DATABASE=school_db
*   DB_USERNAME=root
*   DB_PASSWORD=
*   PUSHER_APP_ID=
*   PUSHER_APP_KEY=
*   PUSHER_APP_SECRET=
*   PAYPAL_CLIENT_ID=
*   PAYPAL_CLIENT_SECRET=

## 8. Minimum Viable Docs

If the full set feels overwhelming, start with these five files to get the AI running:

1.  **PRD.md** (To tell the AI what to build).
2.  **RULES.md** (To control how the AI writes code).
3.  **TASKS.md** (To give the AI specific tasks).
4.  **README.md** (Project overview).
5.  **.env.example** (To ensure environment variables are set correctly).

## 9. Giving AI Context

**The Prompt:**
> "Act as a Senior Laravel Architect. I am building a School Management System using Laravel, Blade, and the Modular architecture. Read the attached PRD, ARCHITECTURE, RULES, and TASKS documents. Explain your implementation plan for **Task 1** (creating the Core module structure) without writing a single line of code. Focus on the folder structure and dependencies."

**Why this works:**
The AI analyzes the constraints first, understands the specific domain (School), and proposes a plan based on the locked stack (Laravel Modules) before executing, preventing hallucinations or generic advice.

## 10. Build Loop

For every feature (e.g., "Student List"), follow this cycle:

1.  **READ:** Look at `PRD.md` to confirm the feature exists. Check `ARCHITECTURE.md` for the expected folder location (`Modules/Students`).
2.  **UNDERSTAND:** Break down the feature. "I need a table, a form to add data, and a way to see it."
3.  **PLAN:** "Create migration for `students` table -> Create `Student` Model -> Create `StudentController` -> Create Blade view `index.blade.php`."
4.  **IMPLEMENT:** Write the code in VS Code. Use Laravel Artisan commands for scaffolding.
5.  **TEST:** Run `php artisan serve` and visit the URL. Check if the form submits and the table renders.
6.  **REVIEW:** Check `RULES.md`. Did I use Eloquent? Is the code indented? Is security (CSRF) present?
7.  **FIX:** If the table is empty, check the migration logs. If the view is broken, check the Blade syntax.
8.  **COMMIT:** `git add .`, `git commit -m "feat: add student list view"`.
9.  **UPDATE DOCS:** Mark the task as done in `TASKS.md`.

## 11. Vertical Slices & Small Tasks

**The Concept:**
Build a complete, working feature (User Flow) from start to finish before moving to the next. Do not build the database, then the API, then the UI.

**Example: Building the "Student Create" Feature**

*   **Bad Task (Layer-by-Layer):**
    *   "Create the database migration for students."
    *   "Write the Eloquent model."
    *   "Create the controller logic."
    *   "Build the HTML form."
    *   *Result:* You have a working database, but no way to use it yet.

*   **Better Task (Vertical Slice):**
    *   "Create the migration, model, controller, and view for adding a student, and test that the form submits a name to the database."
    *   *Result:* A working form that saves data.

*   **Best Task (Iterative):**
    *   **Step 1:** Create migration & Model.
    *   **Step 2:** Create Controller method `store()`.
    *   **Step 3:** Create Blade Form with `{{ route('students.store') }}`.
    *   **Step 4:** Verify the database has the record.
    *   **Step 5:** Add validation errors to the view.

**Vertical Slice for School App:**
Instead of "Build the entire Gradebook," build one specific vertical slice:
1.  Admin logs in.
2.  Admin navigates to "Grades."
3.  Admin sees a dropdown for "Class 10A."
4.  Admin clicks "Class 10A."
5.  Admin sees a list of students with empty input fields for their math grade.
6.  Admin types "90" and saves.
7.  Admin sees "90" saved in the list.
*   *Stop here.* Once this flow works perfectly, add the next vertical slice (e.g., "Edit grade" or "View history").

## Structured Prompting Template
For the School project, use this six-part template to ensure complete AI context:

CONTEXT / TASK / FILES / CONSTRAINTS / ACCEPTANCE CRITERIA / TESTING

**CONTEXT**: "I'm working on the MegahEnt school management system. The PRD states we need a grade management module for teachers. ARCHITECTURE.md shows this will use Laravel controllers, models, and Blade views. RULES.md requires RBAC with teacher permissions and input sanitization."

**TASK**: "Implement a teacher grade management system where teachers can input, edit, and delete student grades for their assigned courses."

**FILES**: "Create app/Http/Controllers/GradeController.php, app/Models/Grade.php, app/Models/Course.php, resources/views/grades/index.blade.php, resources/views/grades/create.blade.php, routes/web.php"

**CONSTRAINTS**: "Must use Laravel's Eloquent ORM, follow Laravel Blade templating conventions, implement proper authorization using Laravel Gates, and validate all inputs."

**ACCEPTANCE CRITERIA**: "Teachers can view their courses, select a course to view enrolled students, add/edit grades for each student, calculate class averages, and generate grade reports. Student data must never be exposed to unauthorized teachers."

**TESTING**: "Verify teacher can only access their own courses, grade validation works for valid/invalid inputs, calculations are accurate, and UI is responsive on mobile devices."

## Testing
After each feature in the School project:
1. Run `php artisan code:analyze` for linting
2. Execute `php artisan test` for PHPUnit tests
3. Run integration tests for database operations
4. Perform E2E tests following this flow:
   - Login as teacher
   - Navigate to assigned course
   - Add grades for students
   - Verify grade calculations
   - Generate report
   - Logout

Use Laravel's testing utilities for mocking auth and database operations. For grade calculations, test edge cases like null values and invalid number formats.

## Review & Debug With AI
Review checklist for the School project:
- Correctness of grade calculations and averages
- Architecture compliance with Laravel MVC patterns
- Security of student PII data
- Error handling for invalid grade inputs
- Accessibility for users with disabilities
- Responsive design across devices
- Performance with large student datasets
- Code duplication in calculation methods

Debugging template:
ERROR: "Grade average calculation is incorrect"
EXPECTED: "Class average should be 85.5% for grades [90, 81, 100]"
ACTUAL: "System shows 78.3% for same grades"
REPRO STEPS: "Create course with 3 students, enter grades 90, 81, 100, check average"
CONSTRAINT: "Must use Laravel Collection methods for calculations"

## Git Discipline
For the School project:
- Commit after each working feature: `git add . && git commit -m "feat: implement teacher grade management"`
- Use feature branches: `git checkout -b feature/grade-management`
- Follow Laravel conventions in commit messages
- Update TASKS.md after each commit
- Use `.gitignore` appropriate for Laravel projects

## Deploy Pipeline
Pre-deploy QA checklist for the School project:
- Verify all CRUD operations for student, teacher, and grade data
- Test UI at mobile (360px), tablet (768px), and desktop (1024px) breakpoints
- Validate security measures for student data
- Run `php artisan test --coverage` to ensure >80% test coverage

Pipeline:
LOCAL → PREVIEW → QA → PRODUCTION

Environment variables:
```
APP_ENV=production
APP_KEY=base64:...
DB_DATABASE=megahent_school
DB_USERNAME=school_admin
DB_PASSWORD=...
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=noreply@school.com
MAIL_PASSWORD=...
```

## Monitoring and Iteration
Post-launch for the School project:
- Monitor with Laravel Pulse for performance metrics
- Track errors with Sentry for PHP exceptions
- Document updates in MEMORY.md weekly
- Update DECISIONS.md for any architectural changes
- Collect feedback from school administrators quarterly
- Iterate on features based on usage analytics
- Maintain regular security audits for educational data compliance

> **Reverse-engineered from existing repo shahbzshah/school on 2026-12-29 — verify before trusting.**