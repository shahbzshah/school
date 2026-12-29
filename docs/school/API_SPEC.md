> **Reverse-engineered from existing repo shahbzshah/school on 2026-12-29 — verify before trusting.**

# API Specification

## API Specification
The API specification for this project outlines the endpoints, methods, and request/response formats for interacting with the school management system.

### API Conventions
* All endpoints use JSON format for request and response bodies.
* API endpoints are prefixed with `/api`.
* Error responses follow a standard format: `{"error": {"message": "error message", "code": "error code"}}`.
* Status code conventions:
	+ 200 OK: Successful request.
	+ 401 Unauthorized: Invalid or missing authentication token.
	+ 403 Forbidden: Insufficient permissions.
	+ 404 Not Found: Resource not found.
	+ 500 Internal Server Error: Server-side error.

### Authentication
Protected endpoints require an `Authorization` header with a Bearer token: `Authorization: Bearer <access_token>`.
Public endpoints do not require authentication.

### Auth/User Endpoints
#### 1. Register User
* Method: `POST`
* Path: `/api/register`
* Purpose: Create a new user account.
* Request Body: `{"name": "John Doe", "email": "johndoe@example.com", "password": "password123"}`
* Response: `{"user": {"id": 1, "name": "John Doe", "email": "johndoe@example.com"}}`
* Status Codes: 201 Created (successful registration), 400 Bad Request (invalid request data)
* Auth: Public endpoint.

#### 2. Login User
* Method: `POST`
* Path: `/api/login`
* Purpose: Authenticate a user and obtain an access token.
* Request Body: `{"email": "johndoe@example.com", "password": "password123"}`
* Response: `{"token": "access_token_here"}`
* Status Codes: 200 OK (successful login), 401 Unauthorized (invalid credentials)
* Auth: Public endpoint.

#### 3. Get User Profile
* Method: `GET`
* Path: `/api/user`
* Purpose: Retrieve the authenticated user's profile information.
* Response: `{"user": {"id": 1, "name": "John Doe", "email": "johndoe@example.com"}}`
* Status Codes: 200 OK (successful retrieval), 401 Unauthorized (invalid or missing authentication token)
* Auth: Protected endpoint.

#### 4. Update User Profile
* Method: `PUT`
* Path: `/api/user`
* Purpose: Update the authenticated user's profile information.
* Request Body: `{"name": "Jane Doe", "email": "janedoe@example.com"}`
* Response: `{"user": {"id": 1, "name": "Jane Doe", "email": "janedoe@example.com"}}`
* Status Codes: 200 OK (successful update), 401 Unauthorized (invalid or missing authentication token), 400 Bad Request (invalid request data)
* Auth: Protected endpoint.

## Introduction
The API specification for the school management system outlines the endpoints, methods, and parameters for interacting with the system.

## Authentication
Protected endpoints require the `Authorization: Bearer <access_token>` header. Public endpoints do not require authentication.
### Auth Header
The auth header is required for protected endpoints and should be in the format `Authorization: Bearer <access_token>`.

## Endpoints
### Users
#### GET /users
* Purpose: Retrieve a list of users
* Request Body: None
* Response: JSON array of user objects
```json
[
  {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com"
  },
  {
    "id": 2,
    "name": "Jane Doe",
    "email": "jane@example.com"
  }
]
```
* Auth Requirements: Protected
* Error Responses:
```json
{
  "error": "Unauthorized",
  "message": "Invalid access token"
}
```
#### GET /users/{id}
* Purpose: Retrieve a user by ID
* Request Body: None
* Response: JSON user object
```json
{
  "id": 1,
  "name": "John Doe",
  "email": "john@example.com"
}
```
* Auth Requirements: Protected
* Error Responses:
```json
{
  "error": "NotFound",
  "message": "User not found"
}
```
#### POST /users
* Purpose: Create a new user
* Request Body: JSON user object
```json
{
  "name": "New User",
  "email": "new@example.com"
}
```
* Response: JSON user object with ID
```json
{
  "id": 3,
  "name": "New User",
  "email": "new@example.com"
}
```
* Auth Requirements: Protected
* Error Responses:
```json
{
  "error": "ValidationError",
  "message": "Invalid user data"
}
```
#### PUT /users/{id}
* Purpose: Update a user
* Request Body: JSON user object
```json
{
  "name": "Updated User",
  "email": "updated@example.com"
}
```
* Response: JSON user object
```json
{
  "id": 1,
  "name": "Updated User",
  "email": "updated@example.com"
}
```
* Auth Requirements: Protected
* Error Responses:
```json
{
  "error": "NotFound",
  "message": "User not found"
}
```
#### DELETE /users/{id}
* Purpose: Delete a user
* Request Body: None
* Response: JSON success message
```json
{
  "message": "User deleted successfully"
}
```
* Auth Requirements: Protected
* Error Responses:
```json
{
  "error": "NotFound",
  "message": "User not found"
}
```
### Courses
#### GET /courses
* Purpose: Retrieve a list of courses
* Request Body: None
* Response: JSON array of course objects
```json
[
  {
    "id": 1,
    "name": "Math",
    "description": "Math course"
  },
  {
    "id": 2,
    "name": "Science",
    "description": "Science course"
  }
]
```
* Auth Requirements: Protected
* Error Responses:
```json
{
  "error": "Unauthorized",
  "message": "Invalid access token"
}
```
#### GET /courses/{id}
* Purpose: Retrieve a course by ID
* Request Body: None
* Response: JSON course object
```json
{
  "id": 1,
  "name": "Math",
  "description": "Math course"
}
```
* Auth Requirements: Protected
* Error Responses:
```json
{
  "error": "NotFound",
  "message": "Course not found"
}
```
#### POST /courses
* Purpose: Create a new course
* Request Body: JSON course object
```json
{
  "name": "New Course",
  "description": "New course description"
}
```
* Response: JSON course object with ID
```json
{
  "id": 3,
  "name": "New Course",
  "description": "New course description"
}
```
* Auth Requirements: Protected
* Error Responses:
```json
{
  "error": "ValidationError",
  "message": "Invalid course data"
}
```
#### PUT /courses/{id}
* Purpose: Update a course
* Request Body: JSON course object
```json
{
  "name": "Updated Course",
  "description": "Updated course description"
}
```
* Response: JSON course object
```json
{
  "id": 1,
  "name": "Updated Course",
  "description": "Updated course description"
}
```
* Auth Requirements: Protected
* Error Responses:
```json
{
  "error": "NotFound",
  "message": "Course not found"
}
```
#### DELETE /courses/{id}
* Purpose: Delete a course
* Request Body: None
* Response: JSON success message
```json
{
  "message": "Course deleted successfully"
}
```
* Auth Requirements: Protected
* Error Responses:
```json
{
  "error": "NotFound",
  "message": "Course not found"
}
```
### Attendance
#### GET /attendance
* Purpose: Retrieve a list of attendance records
* Request Body: None
* Response: JSON array of attendance objects
```json
[
  {
    "id": 1,
    "student_id": 1,
    "course_id": 1,
    "date": "2022-01-01"
  },
  {
    "id": 2,
    "student_id": 2,
    "course_id": 2,
    "date": "2022-01-02"
  }
]
```
* Auth Requirements: Protected
* Error Responses:
```json
{
  "error": "Unauthorized",
  "message": "Invalid access token"
}
```
#### GET /attendance/{id}
* Purpose: Retrieve an attendance record by ID
* Request Body: None
* Response: JSON attendance object
```json
{
  "id": 1,
  "student_id": 1,
  "course_id": 1,
  "date": "2022-01-01"
}
```
* Auth Requirements: Protected
* Error Responses:
```json
{
  "error": "NotFound",
  "message": "Attendance record not found"
}
```
#### POST /attendance
* Purpose: Create a new attendance record
* Request Body: JSON attendance object
```json
{
  "student_id": 1,
  "course_id": 1,
  "date": "2022-01-03"
}
```
* Response: JSON attendance object with ID
```json
{
  "id": 3,
  "student_id": 1,
  "course_id": 1,
  "date": "2022-01-03"
}
```
* Auth Requirements: Protected
* Error Responses:
```json
{
  "error": "ValidationError",
  "message": "Invalid attendance data"
}
```
#### PUT /attendance/{id}
* Purpose: Update an attendance record
* Request Body: JSON attendance object
```json
{
  "student_id": 1,
  "course_id": 1,
  "date": "2022-01-04"
}
```
* Response: JSON attendance object
```json
{
  "id": 1,
  "student_id": 1,
  "course_id": 1,
  "date": "2022-01-04"
}
```
* Auth Requirements: Protected
* Error Responses:
```json
{
  "error": "NotFound",
  "message": "Attendance record not found"
}
```
#### DELETE /attendance/{id}
* Purpose: Delete an attendance record
* Request Body: None
* Response: JSON success message
```json
{
  "message": "Attendance record deleted successfully"
}
```
* Auth Requirements: Protected
* Error Responses:
```json
{
  "error": "NotFound",
  "message": "Attendance record not found"
}
```
## Error Handling
The API uses a standard error format with the following structure:
```json
{
  "error": "ErrorType",
  "message": "Error message"
}
```
Error types include:
* `Unauthorized`: Invalid access token
* `NotFound`: Resource not found
* `ValidationError`: Invalid request data
* `InternalServerError`: Server error

## Status Code Conventions
The API uses the following status code conventions:
* `200 OK`: Successful request
* `401 Unauthorized`: Invalid access token
* `404 Not Found`: Resource not found
* `422 Unprocessable Entity`: Invalid request data
* `500 Internal Server Error`: Server error

## Endpoints
### Reports
#### GET /reports/student-performance
* Purpose: Retrieve student performance reports
* Request Body: None
* Response Shape:
```json
{
  "reports": [
    {
      "student_id": 1,
      "course_id": 1,
      "grade": "A"
    }
  ]
}
```
* Auth Requirements: Protected endpoint, requires `Authorization: Bearer <access_token>` header
* Error Responses:
```json
{
  "error": "Unauthorized",
  "message": "Invalid access token"
}
```

#### GET /reports/attendance-summary
* Purpose: Retrieve attendance summary reports
* Request Body: None
* Response Shape:
```json
{
  "reports": [
    {
      "date": "2022-01-01",
      "present": 10,
      "absent": 5
    }
  ]
}
```
* Auth Requirements: Protected endpoint, requires `Authorization: Bearer <access_token>` header
* Error Responses:
```json
{
  "error": "Forbidden",
  "message": "Access denied"
}
```

### Sync
#### POST /sync/data
* Purpose: Sync data from external sources
* Request Body:
```json
{
  "data": [
    {
      "student_id": 1,
      "course_id": 1,
      "grade": "A"
    }
  ]
}
```
* Response Shape:
```json
{
  "synced": true
}
```
* Auth Requirements: Protected endpoint, requires `Authorization: Bearer <access_token>` header
* Error Responses:
```json
{
  "error": "InvalidRequest",
  "message": "Invalid data format"
}
```

### Webhooks
#### POST /webhooks/student-created
* Purpose: Receive student creation webhooks
* Request Body:
```json
{
  "student_id": 1,
  "name": "John Doe"
}
```
* Response Shape:
```json
{
  "received": true
}
```
* Auth Requirements: Public endpoint, no authentication required
* Error Responses:
```json
{
  "error": "InvalidRequest",
  "message": "Invalid student data"
}
```

### Background Jobs
#### POST /jobs/process-grades
* Purpose: Process grades in the background
* Request Body: None
* Response Shape:
```json
{
  "job_id": 1
}
```
* Auth Requirements: Protected endpoint, requires `Authorization: Bearer <access_token>` header
* Error Responses:
```json
{
  "error": "Forbidden",
  "message": "Access denied"
}
```

## Standard Error Response Format
All error responses will follow the standard format:
```json
{
  "error": "<error_code>",
  "message": "<error_message>"
}
```
Where `<error_code>` is a unique code for the error, and `<error_message>` is a human-readable description of the error.

## Status Code Conventions
The API will use the following status code conventions:
* 200 OK: Successful request
* 401 Unauthorized: Invalid access token
* 403 Forbidden: Access denied
* 422 InvalidRequest: Invalid request data
* 500 Internal Server Error: Server error

## Rate Limits
The API will have the following rate limits:
* 100 requests per minute for authenticated users
* 10 requests per minute for unauthenticated users
Exceeding these limits will result in a 429 Too Many Requests response.