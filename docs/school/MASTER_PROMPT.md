# MASTER_PROMPT.md
## Introduction
> **Reverse-engineered from existing repo shahbzshah/school on 2026-12-29 — verify before trusting.**
This document outlines the Master Prompt for AI Coding Tools to build the School Management System app. The app is built using the locked tech stack: PHP, Blade, HTML, and Laravel.

## App Concept
The School Management System app is designed to manage educational institutions, administrators, teachers, and students. The app's key features include user management, course management, attendance tracking, grade management, and payment processing.

## Tech Stack
The app's tech stack consists of:
* Backend: Laravel (PHP)
* Frontend: Blade, HTML
* Database: Not explicitly defined, but assumed to be compatible with Laravel
* Package manager: Composer

## Features
The app's features include:
* User management: create, read, update, and delete users
* Course management: create, read, update, and delete courses
* Attendance tracking: track student attendance
* Grade management: manage student grades
* Payment processing: process payments for courses and other services

## Design System
The design system is based on the detected stack and repository analysis. The app's UI is built using Blade and HTML. The design system summary includes:
* Color scheme: Not explicitly defined
* Layout: Not explicitly defined
* Typography: Not explicitly defined
* Icons: Not explicitly defined

## Database Schema
The database schema is not explicitly defined, but it is assumed to be compatible with Laravel. The schema includes tables for:
* Users
* Courses
* Attendance
* Grades
* Payments

## API Surface
The API surface is not explicitly defined, but it is assumed to be compatible with Laravel. The API includes endpoints for:
* User management
* Course management
* Attendance tracking
* Grade management
* Payment processing

## Folder Structure
The folder structure is based on the detected stack and repository analysis. The app's folder structure includes:
* app: application code
* Modules: module code
* database: database code
* config: configuration files
* bootstrap: bootstrap code

## Coding Rules
The coding rules include:
* Use Laravel's built-in authentication and authorization system
* Use Blade for templating
* Use HTML for structuring content
* Use PHP for backend logic
* Use Composer for package management

## Master Prompt
Build a School Management System app using the locked tech stack: PHP, Blade, HTML, and Laravel. The app should include the features outlined above, with a design system based on the detected stack and repository analysis. The database schema should be compatible with Laravel, and the API surface should include endpoints for user management, course management, attendance tracking, grade management, and payment processing. The folder structure should follow the standard Laravel structure, and the coding rules should be followed to ensure consistency and maintainability.

```php
// Example code to get started
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\CourseController;

Route::get('/users', [UserController::class, 'index']);
Route::get('/courses', [CourseController::class, 'index']);
```

```html
<!-- Example HTML code to get started -->
<!DOCTYPE html>
<html>
<head>
    <title>School Management System</title>
</head>
<body>
    <h1>School Management System</h1>
    <ul>
        <li><a href="/users">Users</a></li>
        <li><a href="/courses">Courses</a></li>
    </ul>
</body>
</html>
```

```blade
<!-- Example Blade code to get started -->
@extends('layouts.app')

@section('content')
    <h1>School Management System</h1>
    <ul>
        <li><a href="/users">Users</a></li>
        <li><a href="/courses">Courses</a></li>
    </ul>
@stop
```