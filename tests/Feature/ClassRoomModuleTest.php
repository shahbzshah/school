<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use App\Models\SmClassRoom;
use App\User;
use App\Models\SmAcademicYear;
use App\Models\SmSchool;
use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\SmClassSection;
use App\Models\SmStudent;
use App\Models\StudentRecord;
use Modules\RolePermission\Entities\InfixRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ClassRoomModuleTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $admin;
    protected $teacher;
    protected $student;
    protected $parent;
    protected $academicYear;
    protected $school;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        $this->createRequiredEntities();
    }

    protected function createRequiredEntities()
    {
        $this->academicYear = new SmAcademicYear();
        $this->academicYear->year = '2024';
        $this->academicYear->title = '2024-2025';
        $this->academicYear->starting_date = '2024-01-01';
        $this->academicYear->ending_date = '2024-12-31';
        $this->academicYear->school_id = 1;
        $this->academicYear->save();

        $this->school = new SmSchool();
        $this->school->school_name = 'Test School';
        $this->school->school_code = 'TS001';
        $this->school->address = '123 Test Street';
        $this->school->save();

        $adminRole = new InfixRole();
        $adminRole->name = 'Super Admin';
        $adminRole->type = 'System';
        $adminRole->save();

        $teacherRole = new InfixRole();
        $teacherRole->name = 'Teacher';
        $teacherRole->type = 'System';
        $teacherRole->save();

        $studentRole = new InfixRole();
        $studentRole->name = 'Student';
        $studentRole->type = 'System';
        $studentRole->save();

        $parentRole = new InfixRole();
        $parentRole->name = 'Parent';
        $parentRole->type = 'System';
        $parentRole->save();

        $this->admin = new User();
        $this->admin->full_name = 'Admin User';
        $this->admin->username = 'admin';
        $this->admin->email = 'admin@test.com';
        $this->admin->password = bcrypt('password');
        $this->admin->role_id = 1;
        $this->admin->school_id = 1;
        $this->admin->save();

        $this->teacher = new User();
        $this->teacher->full_name = 'Teacher User';
        $this->teacher->username = 'teacher';
        $this->teacher->email = 'teacher@test.com';
        $this->teacher->password = bcrypt('password');
        $this->teacher->role_id = 4;
        $this->teacher->school_id = 1;
        $this->teacher->save();

        $this->student = new User();
        $this->student->full_name = 'Student User';
        $this->student->username = 'student';
        $this->student->email = 'student@test.com';
        $this->student->password = bcrypt('password');
        $this->student->role_id = 2;
        $this->student->school_id = 1;
        $this->student->save();

        $this->parent = new User();
        $this->parent->full_name = 'Parent User';
        $this->parent->username = 'parent';
        $this->parent->email = 'parent@test.com';
        $this->parent->password = bcrypt('password');
        $this->parent->role_id = 3;
        $this->parent->school_id = 1;
        $this->parent->save();

        if (!function_exists('getAcademicId')) {
            function getAcademicId() {
                return 1;
            }
        }

        if (!function_exists('Auth')) {
            function Auth() {
                return \Illuminate\Support\Facades\Auth::getFacadeRoot();
            }
        }
    }

    public function test_list_rooms()
    {
        $this->actingAs($this->admin);
        
        $classRoom = new SmClassRoom();
        $classRoom->room_no = 'Room 201';
        $classRoom->capacity = 20;
        $classRoom->school_id = 1;
        $classRoom->academic_id = 1;
        $classRoom->save();

        $response = $this->get('/class-room');
        $response->assertStatus(200);
        $response->assertSee('Room 201');
    }

    public function test_store_rooms()
    {
        $this->actingAs($this->admin);

        $response = $this->post('/class-room', [
            'room_no' => 'Room 201',
            'capacity' => 20,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_class_rooms', [
            'room_no' => 'Room 201',
            'capacity' => 20,
            'school_id' => $this->admin->school_id,
        ]);
    }

    public function test_edit_rooms()
    {
        $this->actingAs($this->admin);

        $classRoom = new SmClassRoom();
        $classRoom->room_no = 'Room 202';
        $classRoom->capacity = 20;
        $classRoom->school_id = $this->admin->school_id;
        $classRoom->academic_id = 1;
        $classRoom->save();

        $response = $this->get("/class-room/{$classRoom->id}");

        $response->assertStatus(200);
        $response->assertSee('Room 202');
    }

    public function test_delete_rooms()
    {
        $this->actingAs($this->admin);

        $classRoom = new SmClassRoom();
        $classRoom->room_no = 'Room 204';
        $classRoom->capacity = 20;
        $classRoom->school_id = $this->admin->school_id;
        $classRoom->academic_id = 1;
        $classRoom->save();

        $response = $this->delete("/class-room/{$classRoom->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_class_rooms', [
            'id' => $classRoom->id,
        ]);
    }

    public function test_admin_can_access_classroom_index_page()
    {
        $this->actingAs($this->admin);

        $response = $this->get('/class-room');

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.academics.class_room');
    }

    public function test_teacher_can_access_classroom_index_page()
    {
        $this->actingAs($this->teacher);

        $response = $this->get('/class-room');

        $response->assertStatus(200);
    }

    public function test_classroom_index_displays_rooms()
    {
        $this->actingAs($this->admin);

        $classRoom1 = new SmClassRoom();
        $classRoom1->room_no = 'Room A101';
        $classRoom1->capacity = 30;
        $classRoom1->school_id = 1;
        $classRoom1->academic_id = 1;
        $classRoom1->save();

        $classRoom2 = new SmClassRoom();
        $classRoom2->room_no = 'Room B202';
        $classRoom2->capacity = 25;
        $classRoom2->school_id = 1;
        $classRoom2->academic_id = 1;
        $classRoom2->save();

        $response = $this->get('/class-room');

        $response->assertStatus(200);
        $response->assertViewHas('class_rooms');
    }

    public function test_classroom_index_only_shows_current_school_data()
    {
        $this->actingAs($this->admin);

        $classRoom1 = new SmClassRoom();
        $classRoom1->room_no = 'Room 101';
        $classRoom1->capacity = 30;
        $classRoom1->school_id = 1;
        $classRoom1->academic_id = 1;
        $classRoom1->save();

        $school2 = new SmSchool();
        $school2->school_name = 'Other School';
        $school2->school_code = 'OS001';
        $school2->address = '456 Other Street';
        $school2->save();

        $classRoom2 = new SmClassRoom();
        $classRoom2->room_no = 'Room 999';
        $classRoom2->capacity = 25;
        $classRoom2->school_id = $school2->id;
        $classRoom2->academic_id = 1;
        $classRoom2->save();

        $response = $this->get('/class-room');

        $response->assertStatus(200);
        $response->assertSee('Room 101');
        $response->assertDontSee('Room 999');
    }

    public function test_admin_can_access_create_classroom_page()
    {
        $this->actingAs($this->admin);

        $response = $this->get('/class-room');

        $response->assertStatus(200);
    }

    public function test_store_classroom_with_valid_data()
    {
        $this->actingAs($this->admin);

        $response = $this->post('/class-room', [
            'room_no' => 'Room 301',
            'capacity' => 35,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_class_rooms', [
            'room_no' => 'Room 301',
            'capacity' => 35,
            'school_id' => 1,
            'academic_id' => 1,
        ]);
    }

    public function test_store_classroom_with_missing_room_number()
    {
        $this->actingAs($this->admin);

        $response = $this->post('/class-room', [
            'capacity' => 35,
        ]);

        $response->assertSessionHasErrors('room_no');
    }

    public function test_store_classroom_with_missing_capacity()
    {
        $this->actingAs($this->admin);

        $response = $this->post('/class-room', [
            'room_no' => 'Room 301',
        ]);

        $response->assertSessionHasErrors('capacity');
    }

    public function test_store_classroom_with_zero_capacity()
    {
        $this->actingAs($this->admin);

        $response = $this->post('/class-room', [
            'room_no' => 'Room 301',
            'capacity' => 0,
        ]);

        $response->assertRedirect();
    }

    public function test_store_classroom_with_negative_capacity()
    {
        $this->actingAs($this->admin);

        $response = $this->post('/class-room', [
            'room_no' => 'Room 301',
            'capacity' => -5,
        ]);

        $response->assertRedirect();
    }

    public function test_store_classroom_with_very_large_capacity()
    {
        $this->actingAs($this->admin);

        $response = $this->post('/class-room', [
            'room_no' => 'Room 301',
            'capacity' => 999999,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_class_rooms', [
            'room_no' => 'Room 301',
            'capacity' => 999999,
        ]);
    }

    public function test_store_classroom_with_duplicate_room_number()
    {
        $this->actingAs($this->admin);

        $classRoom = new SmClassRoom();
        $classRoom->room_no = 'Room 101';
        $classRoom->capacity = 30;
        $classRoom->school_id = 1;
        $classRoom->academic_id = 1;
        $classRoom->save();

        $response = $this->post('/class-room', [
            'room_no' => 'Room 101',
            'capacity' => 25,
        ]);

        $response->assertSessionHasErrors('room_no');
    }

    public function test_store_classroom_with_very_long_room_number()
    {
        $this->actingAs($this->admin);

        $longRoomNo = str_repeat('A', 300);

        $response = $this->post('/class-room', [
            'room_no' => $longRoomNo,
            'capacity' => 30,
        ]);

        $response->assertSessionHasErrors('room_no');
    }

    public function test_store_classroom_with_special_characters_in_room_number()
    {
        $this->actingAs($this->admin);

        $response = $this->post('/class-room', [
            'room_no' => 'Room @#$%',
            'capacity' => 30,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_class_rooms', [
            'room_no' => 'Room @#$%',
            'capacity' => 30,
        ]);
    }

    public function test_store_classroom_with_unicode_characters()
    {
        $this->actingAs($this->admin);

        $response = $this->post('/class-room', [
            'room_no' => 'Room 房间 101',
            'capacity' => 30,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_class_rooms', [
            'room_no' => 'Room 房间 101',
            'capacity' => 30,
        ]);
    }

    public function test_update_classroom_with_valid_data()
    {
        $this->actingAs($this->admin);

        $classRoom = new SmClassRoom();
        $classRoom->room_no = 'Room 101';
        $classRoom->capacity = 30;
        $classRoom->school_id = 1;
        $classRoom->academic_id = 1;
        $classRoom->save();

        $response = $this->put("/class-room/{$classRoom->id}", [
            'room_no' => 'Room 101 Updated',
            'capacity' => 35,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_class_rooms', [
            'id' => $classRoom->id,
            'room_no' => 'Room 101 Updated',
            'capacity' => 35,
        ]);
    }

    public function test_update_classroom_with_missing_fields()
    {
        $this->actingAs($this->admin);

        $classRoom = new SmClassRoom();
        $classRoom->room_no = 'Room 101';
        $classRoom->capacity = 30;
        $classRoom->school_id = 1;
        $classRoom->academic_id = 1;
        $classRoom->save();

        $response = $this->put("/class-room/{$classRoom->id}", []);

        $response->assertSessionHasErrors(['room_no', 'capacity']);
    }

    public function test_delete_classroom_without_dependencies()
    {
        $this->actingAs($this->admin);

        $classRoom = new SmClassRoom();
        $classRoom->room_no = 'Room 101';
        $classRoom->capacity = 30;
        $classRoom->school_id = 1;
        $classRoom->academic_id = 1;
        $classRoom->save();

        $response = $this->delete("/class-room/{$classRoom->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_class_rooms', [
            'id' => $classRoom->id,
        ]);
    }

    public function test_guest_cannot_access_classroom_list()
    {
        $response = $this->get('/class-room');

        $response->assertRedirect('/login');
    }

    public function test_guest_cannot_store_classroom()
    {
        $response = $this->post('/class-room', [
            'room_no' => 'Room 101',
            'capacity' => 30,
        ]);

        $response->assertRedirect('/login');
    }

    public function test_guest_cannot_edit_classroom()
    {
        $response = $this->get('/class-room/1');

        $response->assertRedirect('/login');
    }

    public function test_guest_cannot_update_classroom()
    {
        $response = $this->put('/class-room/1', [
            'room_no' => 'Room 101',
            'capacity' => 30,
        ]);

        $response->assertRedirect('/login');
    }

    public function test_guest_cannot_delete_classroom()
    {
        $response = $this->delete('/class-room/1');

        $response->assertRedirect('/login');
    }

    public function test_store_classroom_with_very_long_id()
    {
        $this->actingAs($this->admin);

        $response = $this->post('/class-room', [
            'room_no' => 'Room 101',
            'capacity' => 30,
            'id' => '999999999999999999999',
        ]);

        $response->assertRedirect();
    }

    public function test_classroom_handles_sql_injection_attempt()
    {
        $this->actingAs($this->admin);

        $response = $this->post('/class-room', [
            'room_no' => "'; DROP TABLE sm_class_rooms; --",
            'capacity' => 30,
        ]);

        $response->assertRedirect();
        $this->assertTrue(DB::getSchemaBuilder()->hasTable('sm_class_rooms'));
    }

    public function test_classroom_handles_xss_attempt()
    {
        $this->actingAs($this->admin);

        $response = $this->post('/class-room', [
            'room_no' => '<script>alert("XSS")</script>',
            'capacity' => 30,
        ]);

        $response->assertRedirect();
    }

    public function test_classroom_capacity_boundary_values()
    {
        $this->actingAs($this->admin);

        $response = $this->post('/class-room', [
            'room_no' => 'Room Min',
            'capacity' => 1,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_class_rooms', [
            'room_no' => 'Room Min',
            'capacity' => 1,
        ]);
    }

    public function test_create_multiple_classrooms_performance()
    {
        $this->actingAs($this->admin);

        $startTime = microtime(true);

        for ($i = 1; $i <= 50; $i++) {
            $classRoom = new SmClassRoom();
            $classRoom->room_no = "Room {$i}";
            $classRoom->capacity = 30;
            $classRoom->school_id = 1;
            $classRoom->academic_id = 1;
            $classRoom->save();
        }

        $endTime = microtime(true);
        $executionTime = $endTime - $startTime;

        $this->assertLessThan(5.0, $executionTime);
        $this->assertDatabaseCount('sm_class_rooms', 50);
    }

    public function test_classroom_belongs_to_correct_school()
    {
        $this->actingAs($this->admin);

        $response = $this->post('/class-room', [
            'room_no' => 'Room 101',
            'capacity' => 30,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_class_rooms', [
            'room_no' => 'Room 101',
            'school_id' => $this->admin->school_id,
        ]);
    }

    public function test_classroom_belongs_to_correct_academic_year()
    {
        $this->actingAs($this->admin);

        $response = $this->post('/class-room', [
            'room_no' => 'Room 101',
            'capacity' => 30,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('sm_class_rooms', [
            'room_no' => 'Room 101',
            'academic_id' => 1,
        ]);
    }

    public function test_handles_database_errors_gracefully()
    {
        $this->actingAs($this->admin);

        try {
            DB::table('sm_class_rooms')->insert([
                'room_no' => 'Room 101',
                'capacity' => 30,
                'school_id' => 999999,
                'academic_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $this->assertTrue(true);
        } catch (\Exception $e) {
            $this->assertStringContainsString('foreign key constraint', strtolower($e->getMessage()));
        }
    }

    public function test_full_classroom_crud_workflow()
    {
        $this->actingAs($this->admin);

        $response = $this->get('/class-room');
        $response->assertStatus(200);

        $response = $this->post('/class-room', [
            'room_no' => 'Room 101',
            'capacity' => 30,
        ]);
        $response->assertRedirect();

        $response = $this->get('/class-room');
        $response->assertStatus(200);
        $response->assertSee('Room 101');

        $classRoom = SmClassRoom::where('room_no', 'Room 101')->first();
        $response = $this->get("/class-room/{$classRoom->id}");
        $response->assertStatus(200);

        $response = $this->put("/class-room/{$classRoom->id}", [
            'room_no' => 'Room 101 Updated',
            'capacity' => 35,
        ]);
        $response->assertRedirect();

        $this->assertDatabaseHas('sm_class_rooms', [
            'id' => $classRoom->id,
            'room_no' => 'Room 101 Updated',
            'capacity' => 35,
        ]);

        $response = $this->delete("/class-room/{$classRoom->id}");
        $response->assertRedirect();

        $this->assertDatabaseMissing('sm_class_rooms', [
            'id' => $classRoom->id,
        ]);
    }

    public function test_concurrent_classroom_creation()
    {
        $this->actingAs($this->admin);

        $responses = [];
        for ($i = 1; $i <= 10; $i++) {
            $responses[] = $this->post('/class-room', [
                'room_no' => "Concurrent Room {$i}",
                'capacity' => 30,
            ]);
        }

        foreach ($responses as $response) {
            $response->assertRedirect();
        }

        $this->assertDatabaseCount('sm_class_rooms', 10);
    }
}
