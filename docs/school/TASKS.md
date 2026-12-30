> **Reverse-engineered from existing repo shahbzshah/school on 2026-12-29 — verify before trusting.**

# Phased Task Breakdown

## Phased Task Breakdown
The project is broken down into phased vertical slices, each shippable end to end. The phases are designed to build on each other, with the app being runnable after every phase.

### Phase 0: Project Setup/Scaffold
- [x] Initialize Laravel project using `composer create-project --prefer-dist laravel/laravel school`
  * Deliverable: Basic Laravel project structure
  * Files involved: `composer.json`, `composer.lock`, `package.json`
  * Acceptance criteria:
    + Project directory structure is created
    + `composer.json` and `composer.lock` files are present
    + `package.json` file is present
  * Definition of done: Project structure is set up, and dependencies are installed

### Phase 1: Data Layer + Schema
- [x] Define database schema for user management, course management, attendance tracking, grade management, and payment processing (2026-12-30: satisfied by the existing InfixEdu app schema; tables and models already exist — mapped in REPORTS.md Phase 1; owner decision: extend the existing app, do NOT build a parallel schema)
  * Deliverable: Database schema definition
  * Files involved: `database/migrations/*`, `app/Models/*`
  * Acceptance criteria:
    + Database schema is defined for all required tables
    + Migration files are created for each table
    + Model files are created for each table
  * Definition of done: Database schema is defined, and migration files are created
- [x] Run database migrations to create tables (2026-12-30: preflight `migrate:status` shows existing migrations Ran; no new migration needed)
  * Deliverable: Database tables are created
  * Files involved: `database/migrations/*`
  * Acceptance criteria:
    + Database tables are created
    + Tables have the correct structure
  * Definition of done: Database tables are created, and data can be inserted

### Phase 2: Auth + Onboarding
- [ ] Implement authentication using Laravel Sanctum
  * Deliverable: Authentication system is implemented
  * Files involved: `app/Http/Controllers/Auth/*`, `app/Models/User.php`
  * Acceptance criteria:
    + Users can register
    + Users can log in
    + Users can log out
  * Definition of done: Authentication system is implemented, and users can log in and out
- [ ] Implement onboarding process for new users
  * Deliverable: Onboarding process is implemented
  * Files involved: `app/Http/Controllers/Onboarding/*`, `resources/views/onboarding/*`
  * Acceptance criteria:
    + New users are redirected to onboarding process
    + Onboarding process completes successfully
    + Users can access the app after onboarding
  * Definition of done: Onboarding process is implemented, and new users can complete it successfully

## Core Feature Phases
The following sections outline the tasks for each core feature phase.

## User Management Feature
- [ ] Implement user registration 
  - Deliverable: Functional user registration form
  - Files involved: `app/Http/Controllers/Auth/RegisterController.php`, `resources/views/auth/register.blade.php`
  - Acceptance criteria:
    - Users can register with a valid email and password
    - Users receive a confirmation email after registration
    - Registered users can log in to the application
- [ ] Implement user profile management 
  - Deliverable: Functional user profile page
  - Files involved: `app/Http/Controllers/Auth/ProfileController.php`, `resources/views/auth/profile.blade.php`
  - Acceptance criteria:
    - Users can view and edit their profile information
    - Profile changes are saved and reflected in the application

## Course Management Feature
- [ ] Implement course creation 
  - Deliverable: Functional course creation form
  - Files involved: `app/Http/Controllers/CourseController.php`, `resources/views/course/create.blade.php`
  - Acceptance criteria:
    - Administrators can create new courses
    - Courses are saved and displayed in the course list
- [ ] Implement course listing and details 
  - Deliverable: Functional course list and details page
  - Files involved: `app/Http/Controllers/CourseController.php`, `resources/views/course/index.blade.php`, `resources/views/course/show.blade.php`
  - Acceptance criteria:
    - Courses are listed and can be filtered by category
    - Course details are displayed correctly

## Attendance Tracking Feature
- [ ] Implement attendance tracking for courses 
  - Deliverable: Functional attendance tracking form
  - Files involved: `app/Http/Controllers/AttendanceController.php`, `resources/views/attendance/index.blade.php`
  - Acceptance criteria:
    - Instructors can mark attendance for students in a course
    - Attendance records are saved and displayed correctly
- [ ] Implement attendance reporting 
  - Deliverable: Functional attendance report page
  - Files involved: `app/Http/Controllers/AttendanceController.php`, `resources/views/attendance/report.blade.php`
  - Acceptance criteria:
    - Attendance reports can be generated for courses and students
    - Reports display accurate attendance information

## Grade Management Feature
- [ ] Implement grade tracking for courses 
  - Deliverable: Functional grade tracking form
  - Files involved: `app/Http/Controllers/GradeController.php`, `resources/views/grade/index.blade.php`
  - Acceptance criteria:
    - Instructors can assign grades to students in a course
    - Grades are saved and displayed correctly
- [ ] Implement grade reporting 
  - Deliverable: Functional grade report page
  - Files involved: `app/Http/Controllers/GradeController.php`, `resources/views/grade/report.blade.php`
  - Acceptance criteria:
    - Grade reports can be generated for courses and students
    - Reports display accurate grade information

## Payment Processing Feature
- [ ] Implement payment gateway integration 
  - Deliverable: Functional payment processing form
  - Files involved: `app/Http/Controllers/PaymentController.php`, `resources/views/payment/index.blade.php`
  - Acceptance criteria:
    - Payments can be processed through the integrated gateway
    - Payment records are saved and displayed correctly
- [ ] Implement payment reporting 
  - Deliverable: Functional payment report page
  - Files involved: `app/Http/Controllers/PaymentController.php`, `resources/views/payment/report.blade.php`
  - Acceptance criteria:
    - Payment reports can be generated for courses and students
    - Reports display accurate payment information

## Phase 5: Grade Management
- [ ] Implement grade management feature
  * Deliverable: Grade management UI and backend API
  * Files involved: `app/Http/Controllers/GradeController.php`, `resources/views/grade.blade.php`
  * Acceptance criteria:
    + Users can create, read, update, and delete grades
    + Grades are validated for correctness
    + Grades are displayed in a user-friendly format
  * Definition of done: Grade management feature is fully functional and tested

## Phase 6: Payment Processing
- [ ] Implement payment processing feature
  * Deliverable: Payment processing UI and backend API
  * Files involved: `app/Http/Controllers/PaymentController.php`, `resources/views/payment.blade.php`
  * Acceptance criteria:
    + Users can make payments successfully
    + Payments are validated for correctness
    + Payment history is displayed in a user-friendly format
  * Definition of done: Payment processing feature is fully functional and tested

## Phase 7: Polish and Refine
- [ ] Refine UI and UX
  * Deliverable: Improved UI and UX
  * Files involved: `resources/views/*.blade.php`, `public/css/*.css`
  * Acceptance criteria:
    + UI is visually appealing and consistent
    + UX is intuitive and user-friendly
  * Definition of done: UI and UX are refined and improved

## Phase 8: Testing and QA
- [ ] Conduct unit testing and integration testing
  * Deliverable: Test reports and code coverage
  * Files involved: `tests/Unit/*.php`, `tests/Integration/*.php`
  * Acceptance criteria:
    + Unit tests cover at least 80% of code
    + Integration tests cover at least 80% of code
  * Definition of done: Unit testing and integration testing are complete

## QA Checklist
- [ ] Review code for syntax errors and best practices
- [ ] Test for security vulnerabilities
- [ ] Test for performance issues
- [ ] Test for compatibility with different browsers and devices
- [ ] Review UI and UX for consistency and usability

## Release
- [ ] Prepare release candidate
  * Deliverable: Release candidate build
  * Files involved: `public/index.php`, `config/*.php`
  * Acceptance criteria:
    + Release candidate is fully functional and tested
    + Release candidate is compatible with production environment
  * Definition of done: Release candidate is prepared and ready for deployment

## Definition of Done
- The project is considered complete when all phases are finished and the release candidate is deployed to production.
- The definition of done includes:
  + All features are fully functional and tested
  + Code is reviewed and meets best practices
  + UI and UX are refined and improved
  + Security and performance issues are addressed
  + Compatibility with different browsers and devices is ensured
  + Release candidate is deployed to production and verified

## Gap analysis — facts from the existing repo (2026-12-29)

- Tests: test files detected in the repo
- CI: no CI configuration detected
- TODO / FIXME markers in the key files read: 0
- README sections not found: install, usage, configuration, license
- Existing task list: none found (no TASKS.md at the root or in docs/)
- Dependency versions exactly as pinned in the repo (no latest-version comparison is made): php@^8.3, africastalking/africastalking@v3.0.0, anhskohbo/no-captcha@^3.2, ashallendesign/email-utilities@^1.2, barryvdh/laravel-dompdf@^3.1, brian2694/laravel-toastr@^5.53, fakerphp/faker@^1.24, google/apiclient@^2.12, guzzlehttp/guzzle@^6.0|^7.2.0, intervention/image@^2.5, ixudra/curl@^6.22, jenssegers/agent@^2.6, laravel/framework@^13.0, laravel/passport@^v13.7.5, laravel/pulse@^1.4, laravel/sanctum@^4.3, laravel/tinker@^3.0, laravelcollective/html@^6.1, league/omnipay@^3.2, maatwebsite/excel@^3.1, mercadopago/dx-php@^2.4, nwidart/laravel-modules@^8.2, omnipay/paypal@^3.0, php-http/message@^1.16
- Note: GitHub truncated the file listing — the tree shown is partial.

## Kenya Customization Phases (owner direction, 2026-12-30)

> `megah-school-builder-pack.md` was not found in the workspace. These phases come from the owner message and the REPORTS.md Phase 1 gap map.

- [x] Gap map of the 5 PRD features to existing modules (REPORTS.md Phase 1) — 2026-12-30
- [x] SaaS multi-school isolation (2026-12-30: subdomain tenant resolution, login scoping, cross-school block, super-admin school provisioning UI; tests in `tests/Feature/SaasMultiSchoolIsolationTest.php`)
- [x] M-Pesa fees (2026-12-30: per-school Daraja STK Push, encrypted settings, IP/token/amount/school-verified idempotent callback, auto fee posting, receipt/balance, SMS/WhatsApp confirmation hook; tests in `tests/Feature/MpesaFeesTest.php`, 12 tests OK)
- [x] WhatsApp/SMS (2026-12-30: transactional fee reminder, receipt, absent alert, report-ready and term-opening templates with school name, per-school opt-out, send log, cost cap, rate limit and retry queue; fixed multi-school SMS helper; tests in `tests/Feature/MessagingPhase4Test.php`, 10 tests OK)
- [x] CBC (2026-12-30: PP1-Grade 9 levels and learning areas seeded per school, competency ratings EE/ME/AE/BE, CBC report card template, curriculum setting per school for CBC or 8-4-4; tests in `tests/Feature/CbcPhase5Test.php`, 5 tests OK)
- [x] Kenya follow-ups (2026-12-30: TrustProxies proxy headers for HTTPS login, M-Pesa/Messaging/CBC menu links with permissions, live DB migrated and settings pages confirmed in browser screenshots under `docs/screenshots/`, old absent cron now uses messaging service with opt-out/log/cap)
- [x] Integration finish (2026-12-30: M-Pesa tab inside Payment Method Settings, Messaging tab inside SMS Settings, shared form partials, saves return to the parent tab; standalone `/mpesa-settings` and `/messaging-settings` kept; role 5 gets General Settings and tab route permissions; browser verified; tests in `tests/Feature/KenyaIntegrationTest.php`)
- [x] Rebrand sweep (2026-12-30: Megah School name/logo/title across UI, login, CBC report, menus, lang files, seeders, config and copied CSS assets; visible Infix text zero on login, dashboard, payment, SMS and CBC pages; internal module/DB names left unchanged)
- [x] Demo school (2026-12-30: `Megah Demo School` domain `demo`, demo admin/parent/student, student Amina Mwangi Grade 4, fee invoice `DEMO-KES1-001` KES 1, pending M-Pesa transaction `DEMO-MPESA-001`, 4 CBC ratings EE/ME/AE/BE; seeder `database/seeders/DemoKenyaSeeder.php`; live DB seeded and browser verified)
