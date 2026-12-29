<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmLibraryMember;
use App\Models\SmStudent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;

class SmLibraryMemberControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
        ]);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        if (!function_exists('getAcademicId')) {
            function getAcademicId() {
                return 1;
            }
        }

        if (!function_exists('moduleStatusCheck')) {
            function moduleStatusCheck($name) {
                return false;
            }
        }
    }

    private function validPayload(array $overrides = []) : array
    {
        return array_merge([
            'member_type' => 2,
            'member_ud_id' => 'MBR-' . uniqid(),
        ], $overrides);
    }

    public function test_store_member_with_valid_student_data()
    {
        $this->actingAs($this->user);

        // create a user and student record referencing that user
        $studentUser = User::factory()->create([
            'role_id' => 2,
            'school_id' => $this->user->school_id,
        ]);

        $student = SmStudent::factory()->create([
            'user_id' => $studentUser->id,
            'academic_id' => 1,
            'dormitory_id' => null,
            'room_id' => null,
            'vechile_id' => null,
            'student_category_id' => null,
            'session_id' => null,
            'bloodgroup_id' => null,
            'religion_id' => null,
            'role_id' => null,
            'gender_id' => null,
        ]);

        // Create a minimal class and section so StudentRecord foreign keys are valid
        $class = new \App\Models\SmClass();
        $class->class_name = 'Test Class';
        $class->school_id = $this->user->school_id;
        $class->created_by = $this->user->id;
        $class->save();

        $section = new \App\Models\SmSection();
        $section->section_name = 'A';
        $section->school_id = $this->user->school_id;
        $section->created_by = $this->user->id;
        $section->save();

        // Create the student record expected by the controller
        \App\Models\StudentRecord::create([
            'student_id' => $student->id,
            'class_id' => $class->id,
            'section_id' => $section->id,
            'academic_id' => getAcademicId(),
            'school_id' => $this->user->school_id,
            'active_status' => 1,
        ]);

        $payload = $this->validPayload([
            'student' => $student->id,
        ]);

        $response = $this->post('/library-member', $payload);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_library_members', [
            'member_ud_id' => $payload['member_ud_id'],
            'member_type' => 2,
            'school_id' => $this->user->school_id,
        ]);
    }

    public function test_store_fails_when_member_ud_id_missing()
    {
        $this->actingAs($this->user);

        $studentUser = User::factory()->create([
            'role_id' => 2,
            'school_id' => $this->user->school_id,
        ]);

        $student = SmStudent::factory()->create([
            'user_id' => $studentUser->id,
            'academic_id' => 1,
            'dormitory_id' => null,
            'room_id' => null,
            'vechile_id' => null,
            'student_category_id' => null,
            'session_id' => null,
            'bloodgroup_id' => null,
            'religion_id' => null,
            'role_id' => null,
            'gender_id' => null,
        ]);

        $payload = [
            'member_type' => 2,
            'student' => $student->id,
            // no member_ud_id
        ];

        $response = $this->post('/library-member', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('member_ud_id');
    }

    public function test_store_fails_when_member_type_is_student_but_student_missing()
    {
        $this->actingAs($this->user);

        $payload = [
            'member_type' => 2,
            'member_ud_id' => 'MBR-' . uniqid(),
            // missing 'student' which is required when member_type == 2
        ];

        $response = $this->post('/library-member', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('student');
    }

    public function test_store_fails_with_duplicate_member_ud_id()
    {
        $this->actingAs($this->user);

        // existing member
        $existing = new SmLibraryMember();
        $existing->member_type = 4;
        $existing->student_staff_id = $this->user->id;
        $existing->member_ud_id = 'DUPLICATE-UD';
        $existing->school_id = $this->user->school_id;
        $existing->academic_id = 1;
        $existing->created_by = $this->user->id;
        $existing->save();

        $payload = [
            'member_type' => 4,
            'member_ud_id' => 'DUPLICATE-UD',
        ];

        $response = $this->post('/library-member', $payload);

        $response->assertStatus(302);
        $response->assertSessionHasErrors('member_ud_id');
    }
}
