> **Reverse-engineered from existing repo shahbzshah/school on 2026-12-29 — verify before trusting.**

# System Architecture
## Overview
The system architecture for the School project is based on the locked technical decisions and canonical stack, utilizing Laravel (PHP) as the backend framework. The detected stack consists of PHP, Blade, HTML, and Laravel.

## Components and Responsibilities
The system consists of the following components:
* **Backend**: Built using Laravel (PHP), responsible for handling API requests, database interactions, and business logic.
* **Frontend**: Utilizes Blade and HTML for templating and rendering the user interface.
* **Database**: Uses a relational database management system, with the specific choice justified in the database section.

## Data Flow
The core flows of the system include:
* **Authentication**: Handles user authentication using Laravel's built-in authentication system.
* **Authorization**: Manages user permissions and access control using Laravel's gate and policy system.
* **Core Functionality**: Handles requests for user management, course management, attendance tracking, grade management, and payment processing.

## Folder Conventions
The project follows the standard Laravel folder structure:
* **app**: Contains the application's core logic, including models, controllers, and services.
* **config**: Holds configuration files for the application.
* **database**: Contains database migrations and seeders.
* **public**: Serves as the public-facing directory for the application.
* **resources**: Includes view templates, CSS, and JavaScript files.
* **routes**: Defines the application's routes and API endpoints.
* **tests**: Contains unit tests and feature tests for the application.

## State Management
The application utilizes Laravel's built-in session management for handling user sessions and storing temporary data.

## API/Backend Shape
The API is designed using Laravel's API routing system, with endpoints defined in the **routes/api.php** file. The API handles requests for core functionality, including user management, course management, and payment processing.

## Database Choice
The application uses a relational database management system, specifically MySQL, due to its ease of use, scalability, and compatibility with Laravel.

## Third-Party Integrations
The application integrates with various third-party services, including:
* **Payment Gateways**: Utilizes services like PayPal and Mercado Pago for payment processing.
* **Email Services**: Uses PHPMailer for sending emails.
* **SMS Services**: Integrates with services like TextLocal for sending SMS notifications.

## Offline/Sync Architecture
The application does not have offline capabilities, as it relies on a stable internet connection for functionality.

## Architectural Rules
The following architectural rules must never be violated:
* **Backend Framework**: Only Laravel (PHP) can be used as the backend framework.
* **Database Choice**: Only a relational database management system, specifically MySQL, can be used.
* **Third-Party Integrations**: Only approved third-party services can be integrated into the application.

## Component Diagram
The component diagram for the system is as follows:
```
+---------------+
|  Frontend   |
+---------------+
           |
           |
           v
+---------------+
|  Backend    |
|  (Laravel)  |
+---------------+
           |
           |
           v
+---------------+
|  Database   |
|  (MySQL)    |
+---------------+
           |
           |
           v
+---------------+
|  Third-Party|
|  Integrations|
+---------------+
```
This diagram illustrates the high-level components of the system and their interactions.