<?php

namespace Tests\Feature;

use App\Models\SmSubject;
use App\User;
use Illuminate\Database\Seeder;

class SmSubjectControllerTestDataSeeder extends Seeder
{
    /**
     * Run the database seeds for testing purposes.
     */
    public function run()
    {
        // Create test users
        $adminUser = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
            'email' => 'admin@test.com',
        ]);

        $teacherUser = User::factory()->create([
            'role_id' => 2,
            'school_id' => 1,
            'email' => 'teacher@test.com',
        ]);

        // Create subjects for different scenarios
        $subjects = [
            // Valid subjects
            [
                'subject_name' => 'Mathematics',
                'subject_type' => 'T',
                'subject_code' => 'MATH101',
                'pass_mark' => 40,
                'school_id' => 1,
                'academic_id' => 1,
                'created_by' => $adminUser->id,
            ],
            [
                'subject_name' => 'Physics',
                'subject_type' => 'T',
                'subject_code' => 'PHY101',
                'pass_mark' => 35,
                'school_id' => 1,
                'academic_id' => 1,
                'created_by' => $adminUser->id,
            ],
            [
                'subject_name' => 'Chemistry Lab',
                'subject_type' => 'P',
                'subject_code' => 'CHEM101P',
                'pass_mark' => 30,
                'school_id' => 1,
                'academic_id' => 1,
                'created_by' => $adminUser->id,
            ],
            [
                'subject_name' => 'English Literature',
                'subject_type' => 'T',
                'subject_code' => 'ENG101',
                'pass_mark' => 45,
                'school_id' => 1,
                'academic_id' => 1,
                'created_by' => $adminUser->id,
            ],
            [
                'subject_name' => 'Computer Science',
                'subject_type' => 'T',
                'subject_code' => 'CS101',
                'pass_mark' => 50,
                'school_id' => 1,
                'academic_id' => 1,
                'created_by' => $adminUser->id,
            ],
            // Subject with null subject_code
            [
                'subject_name' => 'General Studies',
                'subject_type' => 'T',
                'subject_code' => null,
                'pass_mark' => 30,
                'school_id' => 1,
                'academic_id' => 1,
                'created_by' => $adminUser->id,
            ],
            // Subject with empty subject_code
            [
                'subject_name' => 'Physical Education',
                'subject_type' => 'P',
                'subject_code' => '',
                'pass_mark' => 25,
                'school_id' => 1,
                'academic_id' => 1,
                'created_by' => $adminUser->id,
            ],
            // Subject for different school
            [
                'subject_name' => 'Biology',
                'subject_type' => 'T',
                'subject_code' => 'BIO101',
                'pass_mark' => 40,
                'school_id' => 2,
                'academic_id' => 1,
                'created_by' => 2,
            ],
            // Subject for different academic year
            [
                'subject_name' => 'History',
                'subject_type' => 'T',
                'subject_code' => 'HIST101',
                'pass_mark' => 40,
                'school_id' => 1,
                'academic_id' => 2,
                'created_by' => $adminUser->id,
            ],
            // Subject with maximum length name
            [
                'subject_name' => str_repeat('A', 200),
                'subject_type' => 'T',
                'subject_code' => 'MAX101',
                'pass_mark' => 40,
                'school_id' => 1,
                'academic_id' => 1,
                'created_by' => $adminUser->id,
            ],
            // Subject with maximum length code
            [
                'subject_name' => 'Advanced Mathematics',
                'subject_type' => 'T',
                'subject_code' => str_repeat('B', 200),
                'pass_mark' => 40,
                'school_id' => 1,
                'academic_id' => 1,
                'created_by' => $adminUser->id,
            ],
        ];

        foreach ($subjects as $subjectData) {
            SmSubject::create($subjectData);
        }
    }

    /**
     * Get test data for specific scenarios
     */
    public static function getValidSubjectData()
    {
        return [
            'subject_name' => 'Test Mathematics',
            'subject_type' => 'T',
            'subject_code' => 'TEST101',
            'pass_mark' => 40,
        ];
    }

    public static function getInvalidSubjectData()
    {
        return [
            'subject_name' => '', // Empty name
            'subject_type' => '', // Empty type
            'subject_code' => str_repeat('A', 201), // Too long code
            'pass_mark' => -1, // Negative pass mark
        ];
    }

    public static function getDuplicateSubjectData()
    {
        return [
            'subject_name' => 'Mathematics', // Duplicate name
            'subject_type' => 'T',
            'subject_code' => 'MATH101', // Duplicate code
            'pass_mark' => 40,
        ];
    }

    public static function getMinimalValidSubjectData()
    {
        return [
            'subject_name' => 'A', // Minimum length
            'subject_type' => 'T',
            'subject_code' => 'A', // Minimum length
            'pass_mark' => 0, // Minimum value
        ];
    }

    public static function getMaximalValidSubjectData()
    {
        return [
            'subject_name' => str_repeat('A', 200), // Maximum length
            'subject_type' => 'T',
            'subject_code' => str_repeat('A', 200), // Maximum length
            'pass_mark' => 100, // Maximum value
        ];
    }

    public static function getSubjectDataWithoutPassMark()
    {
        return [
            'subject_name' => 'Test Subject',
            'subject_type' => 'T',
            'subject_code' => 'TEST101',
            // No pass_mark field
        ];
    }

    public static function getSubjectDataWithNullCode()
    {
        return [
            'subject_name' => 'Test Subject',
            'subject_type' => 'T',
            'subject_code' => null,
            'pass_mark' => 40,
        ];
    }

    public static function getSubjectDataWithEmptyCode()
    {
        return [
            'subject_name' => 'Test Subject',
            'subject_type' => 'T',
            'subject_code' => '',
            'pass_mark' => 40,
        ];
    }

    public static function getPracticalSubjectData()
    {
        return [
            'subject_name' => 'Chemistry Lab',
            'subject_type' => 'P',
            'subject_code' => 'CHEM101P',
            'pass_mark' => 30,
        ];
    }

    public static function getTheorySubjectData()
    {
        return [
            'subject_name' => 'Physics Theory',
            'subject_type' => 'T',
            'subject_code' => 'PHY101T',
            'pass_mark' => 40,
        ];
    }
}
