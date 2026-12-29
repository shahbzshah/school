# SmSubjectController Test Documentation

## Overview
This document provides comprehensive documentation for the `SmSubjectControllerTest` class, which tests all functionality of the `SmSubjectController` including CRUD operations, validation, edge cases, and error handling.

## Test Structure

### Test Class: `SmSubjectControllerTest`
- **Location**: `/tests/Feature/SmSubjectControllerTest.php`
- **Test Framework**: PHPUnit with Laravel Testing
- **Database**: Uses `RefreshDatabase` trait for clean test environment
- **Faker**: Uses `WithFaker` trait for generating test data

## Test Categories

### 1. Index Method Tests
Tests the `index()` method that displays the list of subjects.

#### Test Cases:
- `test_index_returns_subjects_view()` - Verifies that the index page loads correctly with subjects
- `test_index_returns_empty_when_no_subjects()` - Verifies behavior when no subjects exist

### 2. Store Method Tests
Tests the `store()` method that creates new subjects.

#### Valid Data Tests:
- `test_store_creates_subject_with_valid_data()` - Tests successful subject creation
- `test_store_creates_subject_without_pass_mark_when_result_type_is_not_mark()` - Tests creation when pass_mark is not required
- `test_store_with_minimum_valid_data()` - Tests with minimum valid data
- `test_store_with_maximum_valid_data()` - Tests with maximum valid data
- `test_store_with_practical_subject_type()` - Tests with 'P' (Practical) subject type
- `test_store_with_theory_subject_type()` - Tests with 'T' (Theory) subject type
- `test_store_with_null_subject_code()` - Tests with null subject code
- `test_store_with_empty_subject_code()` - Tests with empty subject code

#### Invalid Data Tests:
- `test_store_fails_with_missing_required_fields()` - Tests validation for required fields
- `test_store_fails_with_duplicate_subject_name()` - Tests duplicate subject name validation
- `test_store_fails_with_duplicate_subject_code()` - Tests duplicate subject code validation
- `test_store_fails_with_invalid_subject_type()` - Tests invalid subject type validation
- `test_store_fails_with_subject_name_too_long()` - Tests subject name length validation
- `test_store_fails_with_subject_code_too_long()` - Tests subject code length validation
- `test_store_fails_with_missing_pass_mark_when_result_type_is_mark()` - Tests pass_mark requirement

### 3. Edit Method Tests
Tests the `edit()` method that shows the edit form.

#### Test Cases:
- `test_edit_returns_subject_edit_view()` - Tests successful edit page load
- `test_edit_returns_view_with_null_subject_when_not_found()` - Tests behavior when subject doesn't exist

### 4. Update Method Tests
Tests the `update()` method that updates existing subjects.

#### Valid Data Tests:
- `test_update_updates_subject_with_valid_data()` - Tests successful subject update
- `test_update_updates_subject_without_pass_mark_when_result_type_is_not_mark()` - Tests update without pass_mark
- `test_update_allows_same_subject_name_for_same_subject()` - Tests updating with same name for same subject

#### Invalid Data Tests:
- `test_update_fails_with_missing_required_fields()` - Tests validation for required fields
- `test_update_fails_with_duplicate_subject_name()` - Tests duplicate subject name validation
- `test_update_fails_with_duplicate_subject_code()` - Tests duplicate subject code validation
- `test_update_fails_with_missing_pass_mark_when_result_type_is_mark()` - Tests pass_mark requirement

### 5. Delete Method Tests
Tests the `delete()` method that removes subjects.

#### Test Cases:
- `test_delete_removes_subject_when_no_dependencies()` - Tests successful deletion when no dependencies
- `test_delete_fails_when_subject_has_dependencies()` - Tests deletion failure when dependencies exist
- `test_delete_fails_with_nonexistent_subject()` - Tests deletion of non-existent subject

### 6. Authentication Tests
Tests authentication requirements for all methods.

#### Test Cases:
- `test_index_requires_authentication()` - Tests authentication requirement for index
- `test_store_requires_authentication()` - Tests authentication requirement for store
- `test_edit_requires_authentication()` - Tests authentication requirement for edit
- `test_update_requires_authentication()` - Tests authentication requirement for update
- `test_delete_requires_authentication()` - Tests authentication requirement for delete

## Validation Rules Tested

### Required Fields:
- `subject_name` - Required, max 200 characters, unique per academic year and school
- `subject_type` - Required, must be 'T' (Theory) or 'P' (Practical)
- `subject_code` - Sometimes required, max 200 characters, unique per academic year and school
- `pass_mark` - Required when `generalSetting()->result_type == 'mark'`

### Data Types and Constraints:
- `subject_name`: String, max 200 characters
- `subject_type`: Enum ('T', 'P')
- `subject_code`: String, max 200 characters, nullable
- `pass_mark`: Numeric, nullable

## Test Data Scenarios

### Valid Data Examples:
```php
// Basic valid data
[
    'subject_name' => 'Mathematics',
    'subject_type' => 'T',
    'subject_code' => 'MATH101',
    'pass_mark' => 40,
]

// Practical subject
[
    'subject_name' => 'Chemistry Lab',
    'subject_type' => 'P',
    'subject_code' => 'CHEM101P',
    'pass_mark' => 30,
]

// Subject without code
[
    'subject_name' => 'General Studies',
    'subject_type' => 'T',
    'subject_code' => null,
    'pass_mark' => 35,
]
```

### Invalid Data Examples:
```php
// Missing required fields
[
    'subject_name' => '',
    'subject_type' => '',
]

// Duplicate data
[
    'subject_name' => 'Existing Subject',
    'subject_type' => 'T',
    'subject_code' => 'EXIST101',
]

// Invalid subject type
[
    'subject_name' => 'Test Subject',
    'subject_type' => 'X',
    'subject_code' => 'TEST101',
]

// Data too long
[
    'subject_name' => str_repeat('A', 201),
    'subject_type' => 'T',
    'subject_code' => str_repeat('A', 201),
]
```

## Edge Cases Covered

1. **Boundary Values**:
   - Minimum length strings (1 character)
   - Maximum length strings (200 characters)
   - Minimum pass mark (0)
   - Maximum pass mark (100)

2. **Null and Empty Values**:
   - Null subject codes
   - Empty subject codes
   - Missing required fields

3. **Duplicate Data**:
   - Duplicate subject names within same school and academic year
   - Duplicate subject codes within same school and academic year
   - Same data for same subject (should be allowed)

4. **Dependencies**:
   - Subject deletion with no dependencies (should succeed)
   - Subject deletion with dependencies (should fail)

5. **Authentication**:
   - All methods require authentication
   - Unauthenticated requests redirect to login

## Mocking and Dependencies

### Mocked Functions:
- `generalSetting()` - Returns result type configuration
- `getAcademicId()` - Returns current academic year ID
- `tableList::getTableList()` - Checks for subject dependencies

### Database Scopes:
- `GlobalAcademicScope` - Filters by academic year
- `StatusAcademicSchoolScope` - Filters by school and status

## Running the Tests

### Run All Tests:
```bash
php artisan test tests/Feature/SmSubjectControllerTest.php
```

### Run Specific Test:
```bash
php artisan test --filter test_store_creates_subject_with_valid_data
```

### Run with Coverage:
```bash
php artisan test --coverage tests/Feature/SmSubjectControllerTest.php
```

## Test Data Seeder

The `SmSubjectControllerTestDataSeeder` class provides:
- Pre-defined test data for various scenarios
- Helper methods for generating test data
- Different data types for comprehensive testing

### Usage:
```php
use Tests\Feature\SmSubjectControllerTestDataSeeder;

// Get valid test data
$validData = SmSubjectControllerTestDataSeeder::getValidSubjectData();

// Get invalid test data
$invalidData = SmSubjectControllerTestDataSeeder::getInvalidSubjectData();
```

## Coverage Areas

The test suite covers:
- ✅ All controller methods (index, store, edit, update, delete)
- ✅ All validation rules and constraints
- ✅ Success and failure scenarios
- ✅ Edge cases and boundary conditions
- ✅ Authentication requirements
- ✅ Database operations and constraints
- ✅ Error handling and user feedback
- ✅ Different data types and combinations

## Maintenance Notes

1. **Adding New Tests**: Follow the existing naming convention and structure
2. **Updating Validation**: Update corresponding test cases when validation rules change
3. **Database Changes**: Update test data when database schema changes
4. **New Features**: Add tests for any new controller functionality

## Dependencies

- Laravel Framework
- PHPUnit
- Faker (for test data generation)
- Mockery (for mocking dependencies)
- RefreshDatabase trait (for clean test environment)
