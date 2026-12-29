> **Reverse-engineered from existing repo shahbzshah/school on 2026-12-29 — verify before trusting.**

# Database Schema

## Database Schema Overview
The database schema for the school management system is designed to support various features such as user management, course management, attendance tracking, and grade management. The schema consists of multiple tables that store data related to users, courses, attendance, grades, and other relevant information.

### Entity-Relationship Description
The entity-relationship diagram for the school management system includes the following entities:
- Users (students, teachers, administrators)
- Courses
- Attendance records
- Grades
- Payments

The relationships between these entities are as follows:
- A user can be associated with multiple courses (one-to-many).
- A course can have multiple users (one-to-many).
- An attendance record is associated with one user and one course (many-to-one).
- A grade is associated with one user and one course (many-to-one).
- A payment is associated with one user (many-to-one).

## Table Definitions

### Users Table
#### Purpose
The users table stores information about all users in the system, including students, teachers, and administrators.
#### Fields
| Field Name | Data Type | Constraints |
| --- | --- | --- |
| id | int | primary key, auto-increment |
| name | varchar(255) | not null |
| email | varchar(255) | unique, not null |
| password | varchar(255) | not null |
| role | enum('student', 'teacher', 'administrator') | not null |
#### Relationships
The users table is related to the courses table through the user_courses table (many-to-many).

### User Courses Table
#### Purpose
The user_courses table stores information about the courses that each user is associated with.
#### Fields
| Field Name | Data Type | Constraints |
| --- | --- | --- |
| id | int | primary key, auto-increment |
| user_id | int | foreign key referencing the users table |
| course_id | int | foreign key referencing the courses table |
#### Relationships
The user_courses table is related to the users table and the courses table (many-to-many).

### Courses Table
#### Purpose
The courses table stores information about all courses in the system.
#### Fields
| Field Name | Data Type | Constraints |
| --- | --- | --- |
| id | int | primary key, auto-increment |
| name | varchar(255) | not null |
| description | text |  |
| start_date | date | not null |
| end_date | date | not null |
#### Relationships
The courses table is related to the users table through the user_courses table (many-to-many).

### Attendance Records Table
#### Purpose
The attendance records table stores information about the attendance of each user in each course.
#### Fields
| Field Name | Data Type | Constraints |
| --- | --- | --- |
| id | int | primary key, auto-increment |
| user_id | int | foreign key referencing the users table |
| course_id | int | foreign key referencing the courses table |
| attendance_date | date | not null |
| is_present | boolean | not null |
#### Relationships
The attendance records table is related to the users table and the courses table (many-to-one).

### Grades Table
#### Purpose
The grades table stores information about the grades of each user in each course.
#### Fields
| Field Name | Data Type | Constraints |
| --- | --- | --- |
| id | int | primary key, auto-increment |
| user_id | int | foreign key referencing the users table |
| course_id | int | foreign key referencing the courses table |
| grade | decimal(3,2) | not null |
#### Relationships
The grades table is related to the users table and the courses table (many-to-one).

### Payments Table
#### Purpose
The payments table stores information about the payments made by each user.
#### Fields
| Field Name | Data Type | Constraints |
| --- | --- | --- |
| id | int | primary key, auto-increment |
| user_id | int | foreign key referencing the users table |
| payment_date | date | not null |
| amount | decimal(10,2) | not null |
#### Relationships
The payments table is related to the users table (many-to-one).

## Example CREATE TABLE SQL Statements
```sql
CREATE TABLE users (
  id INT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(255) NOT NULL,
  email VARCHAR(255) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('student', 'teacher', 'administrator') NOT NULL
);

CREATE TABLE user_courses (
  id INT PRIMARY KEY AUTO_INCREMENT,
  user_id INT,
  course_id INT,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (course_id) REFERENCES courses(id)
);

CREATE TABLE courses (
  id INT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(255) NOT NULL,
  description TEXT,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL
);

CREATE TABLE attendance_records (
  id INT PRIMARY KEY AUTO_INCREMENT,
  user_id INT,
  course_id INT,
  attendance_date DATE NOT NULL,
  is_present BOOLEAN NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (course_id) REFERENCES courses(id)
);

CREATE TABLE grades (
  id INT PRIMARY KEY AUTO_INCREMENT,
  user_id INT,
  course_id INT,
  grade DECIMAL(3,2) NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (course_id) REFERENCES courses(id)
);

CREATE TABLE payments (
  id INT PRIMARY KEY AUTO_INCREMENT,
  user_id INT,
  payment_date DATE NOT NULL,
  amount DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id)
);
```

## Introduction
The database schema for the school management system consists of several tables that store information about users, courses, attendance, grades, and payments.

## Domain Tables
### Users Table
| Field Name | Data Type | Constraints | Description |
| --- | --- | --- | --- |
| id | int | primary key, auto increment | Unique user identifier |
| name | varchar(255) | not null | User name |
| email | varchar(255) | not null, unique | User email |
| password | varchar(255) | not null | User password |
| role | enum('admin', 'teacher', 'student') | not null | User role |

### Courses Table
| Field Name | Data Type | Constraints | Description |
| --- | --- | --- | --- |
| id | int | primary key, auto increment | Unique course identifier |
| name | varchar(255) | not null | Course name |
| description | text |  | Course description |
| teacher_id | int | foreign key referencing Users(id) | Teacher assigned to the course |

### Attendance Table
| Field Name | Data Type | Constraints | Description |
| --- | --- | --- | --- |
| id | int | primary key, auto increment | Unique attendance record identifier |
| student_id | int | foreign key referencing Users(id) | Student who attended the course |
| course_id | int | foreign key referencing Courses(id) | Course attended |
| attendance_date | date | not null | Date of attendance |
| status | enum('present', 'absent') | not null | Attendance status |

### Grades Table
| Field Name | Data Type | Constraints | Description |
| --- | --- | --- | --- |
| id | int | primary key, auto increment | Unique grade record identifier |
| student_id | int | foreign key referencing Users(id) | Student who received the grade |
| course_id | int | foreign key referencing Courses(id) | Course for which the grade was received |
| grade | decimal(3,2) | not null | Grade received |
| grade_date | date | not null | Date the grade was received |

### Payments Table
| Field Name | Data Type | Constraints | Description |
| --- | --- | --- | --- |
| id | int | primary key, auto increment | Unique payment record identifier |
| student_id | int | foreign key referencing Users(id) | Student who made the payment |
| payment_date | date | not null | Date of payment |
| amount | decimal(10,2) | not null | Payment amount |
| payment_method | enum('cash', 'bank transfer', 'online payment') | not null | Payment method used |

## Indexes
The following indexes are recommended:
* Users: email (unique)
* Courses: name
* Attendance: student_id, course_id, attendance_date
* Grades: student_id, course_id, grade_date
* Payments: student_id, payment_date

## Example CREATE TABLE SQL Statements
```sql
CREATE TABLE Users (
  id int AUTO_INCREMENT,
  name varchar(255) NOT NULL,
  email varchar(255) NOT NULL UNIQUE,
  password varchar(255) NOT NULL,
  role enum('admin', 'teacher', 'student') NOT NULL,
  PRIMARY KEY (id)
);

CREATE TABLE Courses (
  id int AUTO_INCREMENT,
  name varchar(255) NOT NULL,
  description text,
  teacher_id int,
  PRIMARY KEY (id),
  FOREIGN KEY (teacher_id) REFERENCES Users(id)
);

CREATE TABLE Attendance (
  id int AUTO_INCREMENT,
  student_id int,
  course_id int,
  attendance_date date NOT NULL,
  status enum('present', 'absent') NOT NULL,
  PRIMARY KEY (id),
  FOREIGN KEY (student_id) REFERENCES Users(id),
  FOREIGN KEY (course_id) REFERENCES Courses(id)
);

CREATE TABLE Grades (
  id int AUTO_INCREMENT,
  student_id int,
  course_id int,
  grade decimal(3,2) NOT NULL,
  grade_date date NOT NULL,
  PRIMARY KEY (id),
  FOREIGN KEY (student_id) REFERENCES Users(id),
  FOREIGN KEY (course_id) REFERENCES Courses(id)
);

CREATE TABLE Payments (
  id int AUTO_INCREMENT,
  student_id int,
  payment_date date NOT NULL,
  amount decimal(10,2) NOT NULL,
  payment_method enum('cash', 'bank transfer', 'online payment') NOT NULL,
  PRIMARY KEY (id),
  FOREIGN KEY (student_id) REFERENCES Users(id)
);
```

## Indexing and Query Performance
Indexing is crucial for improving query performance in the database. The following indexes are recommended:
* Create an index on the `users` table for the `email` column to speed up login queries.
* Create an index on the `courses` table for the `name` column to improve course search queries.
* Create an index on the `attendances` table for the `course_id` and `user_id` columns to accelerate attendance tracking queries.

## Row-Level Security Rules
To ensure data privacy and security, the following row-level security rules are implemented:
* Only administrators can access and modify all user data.
* Teachers can only access and modify data for their assigned courses and students.
* Students can only access their own data, including attendance records and grades.

## Migration Strategy
The migration strategy involves the following steps:
1. Create a new database with the desired schema.
2. Export data from the existing database.
3. Transform the data to match the new schema.
4. Import the transformed data into the new database.
5. Update the application to use the new database.

## Example CREATE TABLE SQL Statements
```sql
CREATE TABLE users (
  id INT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(255) NOT NULL,
  email VARCHAR(255) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin', 'teacher', 'student') NOT NULL
);

CREATE TABLE courses (
  id INT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(255) NOT NULL,
  description TEXT,
  teacher_id INT,
  FOREIGN KEY (teacher_id) REFERENCES users(id)
);

CREATE TABLE attendances (
  id INT PRIMARY KEY AUTO_INCREMENT,
  course_id INT,
  user_id INT,
  attendance_date DATE NOT NULL,
  attendance_status ENUM('present', 'absent') NOT NULL,
  FOREIGN KEY (course_id) REFERENCES courses(id),
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE grades (
  id INT PRIMARY KEY AUTO_INCREMENT,
  course_id INT,
  user_id INT,
  grade DECIMAL(3,2) NOT NULL,
  FOREIGN KEY (course_id) REFERENCES courses(id),
  FOREIGN KEY (user_id) REFERENCES users(id)
);
```
## Entity-Relationship Description
The entity-relationship diagram consists of the following entities and relationships:
* A user can have multiple courses (one-to-many).
* A course is taught by one teacher (one-to-one).
* A course can have multiple attendances (one-to-many).
* An attendance is related to one course and one user (many-to-one).
* A grade is related to one course and one user (many-to-one).