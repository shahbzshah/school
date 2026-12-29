<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmSubject;
use App\tableList;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\DB;
use Mockery;

class SmSubjectControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $academicId = 1;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create a test user
        $this->user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
        ]);
        
        // Mock generalSetting function
        if (!function_exists('generalSetting')) {
            function generalSetting() {
                return (object) ['result_type' => 'mark'];
            }
        }
        
        // Mock getAcademicId function
        if (!function_exists('getAcademicId')) {
            function getAcademicId() {
                return 1;
            }
        }
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
    }

    /**
     * Test index method - list all subjects
     */
    public function test_index_returns_subjects_view()
    {
        $this->actingAs($this->user);
        
        // Create test subjects
        $subjects = SmSubject::factory()->count(3)->create([
            'school_id' => $this->user->school_id,
            'academic_id' => $this->academicId,
        ]);

        $response = $this->get('/subject');

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.academics.subject');
        $response->assertViewHas('subjects');
        
        // Check if subjects are displayed
        foreach ($subjects as $subject) {
            $response->assertSee($subject->subject_name);
        }
    }

    /**
     * Test store method - create new subject
     */
    public function test_store_creates_subject_with_valid_data()
    {
        $this->actingAs($this->user);

        $subjectData = [
            'subject_name' => 'Mathematics',
            'subject_type' => 'T',
            'subject_code' => 'MATH101',
            'pass_mark' => 40,
        ];

        $response = $this->post('/subject-store', $subjectData);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('sm_subjects', [
            'subject_name' => 'Mathematics',
            'school_id' => $this->user->school_id,
        ]);
    }

    public function test_store_creates_subject_without_pass_mark_when_result_type_is_not_mark()
    {
        $this->actingAs($this->user);

        // Mock generalSetting to return result_type as 'grade'
        $this->mockGeneralSetting('grade');

        $subjectData = [
            'subject_name' => 'English',
            'subject_type' => 'T',
            'subject_code' => 'ENG101',
        ];

        $response = $this->post('/subject-store', $subjectData);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('sm_subjects', [
            'subject_name' => 'English',
            'subject_type' => 'T',
            'subject_code' => 'ENG101',
            'school_id' => $this->user->school_id,
            'academic_id' => $this->academicId,
            'created_by' => $this->user->id,
        ]);
    }

    public function test_store_fails_with_missing_required_fields()
    {
        $this->actingAs($this->user);

        app()->setLocale('en');
        
        $response = $this->post('/subject-store', []);

        $response->assertSessionHasErrors(['subject_name', 'subject_type']);
    }

    public function test_store_fails_with_duplicate_subject_name()
    {
        $this->actingAs($this->user);

        // Create existing subject
        SmSubject::factory()->create([
            'subject_name' => 'Mathematics',
            'school_id' => $this->user->school_id,
            'academic_id' => $this->academicId,
        ]);

        $subjectData = [
            'subject_name' => 'Mathematics',
            'subject_type' => 'T',
            'subject_code' => 'MATH102',
        ];

        $response = $this->post('/subject-store', $subjectData);

        $response->assertSessionHasErrors(['subject_name']);
    }

    public function test_store_fails_with_duplicate_subject_code()
    {
        $this->actingAs($this->user);

        // Create existing subject
        SmSubject::factory()->create([
            'subject_code' => 'MATH101',
            'school_id' => $this->user->school_id,
            'academic_id' => $this->academicId,
        ]);

        $subjectData = [
            'subject_name' => 'Advanced Mathematics',
            'subject_type' => 'T',
            'subject_code' => 'MATH101',
        ];

        $response = $this->post('/subject-store', $subjectData);

        $response->assertSessionHasErrors(['subject_code']);
    }

    public function test_store_fails_with_invalid_subject_type()
    {
        $this->actingAs($this->user);

        $subjectData = [
            'subject_name' => 'Mathematics',
            'subject_type' => '',
            'subject_code' => 'MATH101',
        ];

        $response = $this->post('/subject-store', $subjectData);

        $response->assertSessionHasErrors(['subject_type']);
    }

    public function test_store_fails_with_subject_name_too_long()
    {
        $this->actingAs($this->user);

        $subjectData = [
            'subject_name' => str_repeat('A', 201),
            'subject_type' => 'T',
            'subject_code' => 'MATH101',
        ];

        $response = $this->post('/subject-store', $subjectData);

        $response->assertSessionHasErrors(['subject_name']);
    }

    public function test_store_fails_with_subject_code_too_long()
    {
        $this->actingAs($this->user);

        $subjectData = [
            'subject_name' => 'Mathematics',
            'subject_type' => 'T',
            'subject_code' => str_repeat('A', 201), // Exceeds 200 character limit
        ];

        $response = $this->post('/subject-store', $subjectData);

        $response->assertSessionHasErrors(['subject_code']);
    }

    /**
     * Test edit method - show edit form
     */
    public function test_edit_returns_subject_edit_view()
    {
        $this->actingAs($this->user);

        $subject = SmSubject::factory()->create([
            'school_id' => $this->user->school_id,
            'academic_id' => $this->academicId,
        ]);

        $response = $this->get("/subject-edit/{$subject->id}");

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.academics.subject');
        $response->assertViewHas('subject', $subject);
        $response->assertViewHas('subjects');
    }

    public function test_edit_returns_view_with_null_subject_when_not_found()
    {
        $this->actingAs($this->user);

        $response = $this->get('/subject-edit/999');

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.academics.subject');
        $response->assertViewHas('subject', null);
        $response->assertViewHas('subjects');
    }

    /**
     * Test update method - update existing subject
     */
    public function test_update_updates_subject_with_valid_data()
    {
        $this->actingAs($this->user);

        $subject = SmSubject::factory()->create([
            'subject_name' => 'Old Mathematics',
            'subject_type' => 'T',
            'subject_code' => 'OLD101',
            'school_id' => $this->user->school_id,
            'academic_id' => $this->academicId,
        ]);

        $updateData = [
            'id' => $subject->id,
            'subject_name' => 'New Mathematics',
            'subject_type' => 'P',
            'subject_code' => 'NEW101',
            'pass_mark' => 50,
        ];

        $response = $this->post('/subject-update', $updateData);

        $response->assertRedirect(route('subject'));

        $this->assertDatabaseHas('sm_subjects', [
            'id' => $subject->id,
            'subject_name' => 'New Mathematics',
        ]);
    }

    public function test_update_updates_subject_without_pass_mark_when_result_type_is_not_mark()
    {
        $this->actingAs($this->user);

        // Mock generalSetting to return result_type as 'grade'
        $this->mockGeneralSetting('grade');

        $subject = SmSubject::factory()->create([
            'school_id' => $this->user->school_id,
            'academic_id' => $this->academicId,
        ]);

        $updateData = [
            'id' => $subject->id,
            'subject_name' => 'Updated Mathematics',
            'subject_type' => 'T',
            'subject_code' => 'UPD101',
        ];

        $response = $this->post('/subject-update', $updateData);

        $response->assertRedirect(route('subject'));

        $this->assertDatabaseHas('sm_subjects', [
            'id' => $subject->id,
            'subject_name' => 'Updated Mathematics',
        ]);
    }

    public function test_update_fails_with_missing_required_fields()
    {
        $this->actingAs($this->user);

        $subject = SmSubject::factory()->create([
            'school_id' => $this->user->school_id,
            'academic_id' => $this->academicId,
        ]);

        $response = $this->post('/subject-update', ['id' => $subject->id]);

        $response->assertSessionHasErrors(['subject_name', 'subject_type']);
    }

    public function test_update_fails_with_duplicate_subject_name()
    {
        $this->actingAs($this->user);

        $existingSubject = SmSubject::factory()->create([
            'subject_name' => 'Existing Subject',
            'school_id' => $this->user->school_id,
            'academic_id' => $this->academicId,
        ]);

        $subject = SmSubject::factory()->create([
            'school_id' => $this->user->school_id,
            'academic_id' => $this->academicId,
        ]);

        $updateData = [
            'id' => $subject->id,
            'subject_name' => 'Existing Subject', // Duplicate name
            'subject_type' => 'T',
            'subject_code' => 'NEW101',
        ];

        $response = $this->post('/subject-update', $updateData);

        $response->assertSessionHasErrors(['subject_name']);
    }

    public function test_update_fails_with_duplicate_subject_code()
    {
        $this->actingAs($this->user);

        $existingSubject = SmSubject::factory()->create([
            'subject_code' => 'EXIST101',
            'school_id' => $this->user->school_id,
            'academic_id' => $this->academicId,
        ]);

        $subject = SmSubject::factory()->create([
            'school_id' => $this->user->school_id,
            'academic_id' => $this->academicId,
        ]);

        $updateData = [
            'id' => $subject->id,
            'subject_name' => 'New Subject',
            'subject_type' => 'T',
            'subject_code' => 'EXIST101', // Duplicate code
        ];

        $response = $this->post('/subject-update', $updateData);

        $response->assertSessionHasErrors(['subject_code']);
    }

    public function test_update_allows_same_subject_name_for_same_subject()
    {
        $this->actingAs($this->user);

        $subject = SmSubject::factory()->create([
            'subject_name' => 'Mathematics',
            'subject_type' => 'T',
            'subject_code' => 'MATH101',
            'school_id' => $this->user->school_id,
            'academic_id' => $this->academicId,
        ]);

        $updateData = [
            'id' => $subject->id,
            'subject_name' => 'Mathematics', // Same name for same subject
            'subject_type' => 'P', // Different type
            'subject_code' => 'MATH101', // Same code for same subject
        ];

        $response = $this->post('/subject-update', $updateData);

        $response->assertRedirect(route('subject'));

        $this->assertDatabaseHas('sm_subjects', [
            'id' => $subject->id,
            'subject_name' => 'Mathematics',
            'subject_type' => 'P',
            'subject_code' => 'MATH101',
        ]);
    }

    /**
     * Test delete method - delete subject
     */
    public function test_delete_removes_subject_when_no_dependencies()
    {
        $this->actingAs($this->user);

        $subject = SmSubject::factory()->create([
            'school_id' => $this->user->school_id,
            'academic_id' => $this->academicId,
        ]);

        $response = $this->get("/subject-delete/{$subject->id}");

        $response->assertRedirect('/subject');

        $this->assertDatabaseMissing('sm_subjects', [
            'id' => $subject->id,
        ]);
    }

    public function test_delete_fails_with_nonexistent_subject()
    {
        $this->actingAs($this->user);

        $response = $this->get('/subject-delete/999');

        $response->assertRedirect();
    }

    /**
     * Test edge cases and boundary conditions
     */
    public function test_store_with_minimum_valid_data()
    {
        $this->actingAs($this->user);

        $subjectData = [
            'subject_name' => 'A', // Minimum length
            'subject_type' => 'T',
            'subject_code' => 'A', // Minimum length
            'pass_mark' => 0, // Minimum value
        ];

        $response = $this->post('/subject-store', $subjectData);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('sm_subjects', [
            'subject_name' => 'A',
        ]);
    }

    public function test_store_with_maximum_valid_data()
    {
        $this->actingAs($this->user);

        $subjectData = [
            'subject_name' => str_repeat('A', 200), // Maximum length
            'subject_type' => 'T',
            'subject_code' => str_repeat('A', 200), // Maximum length
            'pass_mark' => 100, // Maximum value
        ];

        $response = $this->post('/subject-store', $subjectData);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('sm_subjects', [
            'subject_name' => str_repeat('A', 200),
        ]);
    }

    public function test_store_with_practical_subject_type()
    {
        $this->actingAs($this->user);

        $subjectData = [
            'subject_name' => 'Chemistry Lab',
            'subject_type' => 'P', // Practical
            'subject_code' => 'CHEM101P',
            'pass_mark' => 30,
        ];

        $response = $this->post('/subject-store', $subjectData);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('sm_subjects', [
            'subject_name' => 'Chemistry Lab',
        ]);
    }

    public function test_store_with_theory_subject_type()
    {
        $this->actingAs($this->user);

        app()->setLocale('en');

        $subjectData = [
            'subject_name' => 'Physics Theory',
            'subject_type' => 'T', // Theory
            'subject_code' => 'PHY101T',
            'pass_mark' => 40,
        ];

        $response = $this->post('/subject-store', $subjectData);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('sm_subjects', [
            'subject_name' => 'Physics Theory',
        ]);
    }

    public function test_store_with_null_subject_code()
    {
        $this->actingAs($this->user);

        $subjectData = [
            'subject_name' => 'General Studies',
            'subject_type' => 'T',
            'subject_code' => null, // Null subject code
            'pass_mark' => 35,
        ];

        $response = $this->post('/subject-store', $subjectData);

        $response->assertRedirect();
    }

    public function test_store_with_empty_subject_code()
    {
        $this->actingAs($this->user);

        $subjectData = [
            'subject_name' => 'General Studies',
            'subject_type' => 'T',
            'subject_code' => '', // Empty subject code
            'pass_mark' => 35,
        ];

        $response = $this->post('/subject-store', $subjectData);

        $response->assertRedirect();
    }

    /**
     * Test authentication and authorization
     */
    public function test_index_requires_authentication()
    {
        $response = $this->get('/subject');
        $response->assertRedirect('/login');
    }

    public function test_store_requires_authentication()
    {
        $response = $this->post('/subject-store', []);
        $response->assertRedirect('/login');
    }

    public function test_edit_requires_authentication()
    {
        $response = $this->get('/subject-edit/1');
        $response->assertRedirect('/login');
    }

    public function test_update_requires_authentication()
    {
        $response = $this->post('/subject-update', []);
        $response->assertRedirect('/login');
    }

    public function test_delete_requires_authentication()
    {
        $response = $this->get('/subject-delete/1');
        $response->assertRedirect('/login');
    }

    /**
     * Helper methods
     */
    private function mockGeneralSetting($resultType)
    {
        $settings = generalSetting();
        if ($settings) {
            $settings->result_type = $resultType;
        }
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
