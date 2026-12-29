> **Reverse-engineered from existing repo shahbzshah/school on 2026-12-29 — verify before trusting.**

# Recommended Folder Structure
The recommended folder structure for this project is based on the detected stack and repository analysis. The structure is designed to be scalable and maintainable, with clear separation of concerns.

## Project Directory Tree
```markdown
school/
├── app/
│   ├── Console/
│   ├── Exceptions/
│   ├── Http/
│   ├── Models/
│   ├── Providers/
│   └── Services/
├── Modules/
│   ├── UserManagement/
│   ├── CourseManagement/
│   ├── AttendanceTracking/
│   ├── GradeManagement/
│   └── PaymentProcessing/
├── database/
│   ├── migrations/
│   ├── seeds/
│   └── factories/
├── config/
│   ├── auth.php
│   ├── database.php
│   ├── mail.php
│   └── services.php
├── public/
│   ├── index.php
│   ├── web.css
│   └── web.js
├── resources/
│   ├── lang/
│   ├── views/
│   └── sass/
├── routes/
│   ├── api.php
│   ├── web.php
│   └── console.php
├── tests/
│   ├── Feature/
│   ├── Unit/
│   └── TestCase.php
├── vendor/
├── composer.json
├── composer.lock
├── package.json
├── phpunit.xml
├── README.md
└── .env.example
```
## Folder Explanation
* `app/`: Contains the application's core logic, including console commands, exceptions, HTTP requests, models, providers, and services.
* `Modules/`: Holds the feature-specific modules, such as user management, course management, and payment processing.
* `database/`: Stores the database migrations, seeds, and factories.
* `config/`: Contains the application's configuration files, including authentication, database, mail, and services.
* `public/`: Serves as the public-facing directory, containing the index file, CSS, and JavaScript files.
* `resources/`: Holds the application's resources, including language files, views, and Sass files.
* `routes/`: Defines the application's routes, including API, web, and console routes.
* `tests/`: Contains the application's tests, including feature, unit, and test case files.
* `vendor/`: Stores the application's dependencies, installed via Composer.
* `composer.json` and `composer.lock`: Manage the application's dependencies and lock file.
* `package.json`: Manages the application's frontend dependencies.
* `phpunit.xml`: Configures the application's testing environment.
* `README.md`: Provides an overview of the application.
* `.env.example`: Serves as an example environment file.

## Adding New Features
New features should be added to the corresponding module folder within the `Modules/` directory. For example, a new feature for user management would be added to the `UserManagement/` folder. The feature's logic should be separated into distinct files, following the structure of the existing modules.