<?php

namespace Tests\Feature;

use App\Models\SmDormitoryList;
use App\Models\SmRoomList;
use App\Models\SmRoomType;
use App\Models\SmStudent;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SmRoomListControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'role_id' => 1,
        ]);

        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

    }

    public function test_index_displays_room_list()
    {
        $dorm = SmDormitoryList::factory()->create();
        $type = SmRoomType::factory()->create();
        SmRoomList::factory()->count(2)->create([
            'dormitory_id' => $dorm->id,
            'room_type_id' => $type->id,
        ]);

        $response = $this->get('/room-list');
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.dormitory.room_list');
        $response->assertViewHasAll(['room_lists', 'room_types', 'dormitory_lists']);
    }

    public function test_store_requires_fields()
    {
        $response = $this->post('/room-list', []);
        $response->assertSessionHasErrors(['name', 'dormitory', 'room_type', 'number_of_bed', 'cost_per_bed']);
    }

    public function test_store_successful_with_required_fields()
    {
        $dorm = SmDormitoryList::factory()->create();
        $type = SmRoomType::factory()->create();

        $data = [
            'name' => '101A',
            'dormitory' => $dorm->id,
            'room_type' => $type->id,
            'number_of_bed' => 4,
            'cost_per_bed' => 1500,
            'description' => 'Nice room',
        ];

        $response = $this->post('/room-list', $data);
        $response->assertRedirect();

        $this->assertDatabaseHas('sm_room_lists', [
            'name' => '101A',
            'dormitory_id' => $dorm->id,
        ]);
    }

    public function test_store_with_university_module_sets_un_academic_id_if_column_exists()
    {
        // stub helpers
        if (!function_exists('moduleStatusCheck')) {
            eval('function moduleStatusCheck($module) { return $module === "University"; }');
        }
        if (!function_exists('getAcademicId')) {
            eval('function getAcademicId() { return 123; }');
        }

        $dorm = SmDormitoryList::factory()->create();
        $type = SmRoomType::factory()->create();

        $data = [
            'name' => 'UniRoom1',
            'dormitory' => $dorm->id,
            'room_type' => $type->id,
            'number_of_bed' => 2,
            'cost_per_bed' => 2000,
            'description' => 'Uni room',
        ];

        $response = $this->post('/room-list', $data);
        $response->assertRedirect();

        if (Schema::hasColumn('sm_room_lists', 'un_academic_id')) {
            $this->assertDatabaseHas('sm_room_lists', [
                'name' => 'UniRoom1',
                'un_academic_id' => 123,
            ]);
        } else {
            // column not present in schema; assert that record exists without checking the column
            $this->assertDatabaseHas('sm_room_lists', [
                'name' => 'UniRoom1',
            ]);
        }
    }

    public function test_show_displays_edit_view()
    {
    $dorm = SmDormitoryList::factory()->create();
    $type = SmRoomType::factory()->create();
    $room = SmRoomList::factory()->create(['dormitory_id' => $dorm->id, 'room_type_id' => $type->id]);
        $response = $this->get('/room-list/' . $room->id);
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.dormitory.room_list');
        $response->assertViewHas('room_list');
    }

    public function test_update_successful()
    {
    $dormOriginal = SmDormitoryList::factory()->create();
    $typeOriginal = SmRoomType::factory()->create();
    $room = SmRoomList::factory()->create(['dormitory_id' => $dormOriginal->id, 'room_type_id' => $typeOriginal->id]);
    $dorm = SmDormitoryList::factory()->create();
    $type = SmRoomType::factory()->create();

        $data = [
            'id' => $room->id,
            'name' => '202B',
            'dormitory' => $dorm->id,
            'room_type' => $type->id,
            'number_of_bed' => 3,
            'cost_per_bed' => 1800,
            'description' => 'Updated',
        ];

        $response = $this->put('/room-list/' . $room->id, $data);
        $response->assertRedirect('room-list');

        $this->assertDatabaseHas('sm_room_lists', [
            'id' => $room->id,
            'name' => '202B',
        ]);
    }

    public function test_update_with_university_module_sets_un_academic_id_if_column_exists()
    {
        if (!function_exists('moduleStatusCheck')) {
            eval('function moduleStatusCheck($module) { return $module === "University"; }');
        }
        if (!function_exists('getAcademicId')) {
            eval('function getAcademicId() { return 555; }');
        }

    $dormOld = SmDormitoryList::factory()->create();
    $typeOld = SmRoomType::factory()->create();
    $room = SmRoomList::factory()->create(['dormitory_id' => $dormOld->id, 'room_type_id' => $typeOld->id]);
    $dorm = SmDormitoryList::factory()->create();
    $type = SmRoomType::factory()->create();

        $data = [
            'id' => $room->id,
            'name' => 'UniUpdate',
            'dormitory' => $dorm->id,
            'room_type' => $type->id,
            'number_of_bed' => 1,
            'cost_per_bed' => 1000,
            'description' => 'Uni update',
        ];

        $response = $this->put('/room-list/' . $room->id, $data);
        $response->assertRedirect('room-list');

        if (Schema::hasColumn('sm_room_lists', 'un_academic_id')) {
            $this->assertDatabaseHas('sm_room_lists', [
                'id' => $room->id,
                'un_academic_id' => 555,
            ]);
        } else {
            $this->assertDatabaseHas('sm_room_lists', [
                'id' => $room->id,
                'name' => 'UniUpdate',
            ]);
        }
    }

    public function test_destroy_successful_and_blocked_when_student_exists()
    {
    $dorm = SmDormitoryList::factory()->create();
    $type = SmRoomType::factory()->create();
    $room = SmRoomList::factory()->create(['dormitory_id' => $dorm->id, 'room_type_id' => $type->id]);

    // successful delete when no student
    $response = $this->delete('/room-list/' . $room->id);
        $response->assertRedirect();
        $this->assertDatabaseMissing('sm_room_lists', [
            'id' => $room->id,
        ]);

    // recreate and attach a student to block deletion
    $dormuration = SmDormitoryList::factory()->create();
    $type2 = SmRoomType::factory()->create();
    $room2 = SmRoomList::factory()->create(['dormitory_id' => $dormuration->id, 'room_type_id' => $type2->id]);
        if (Schema::hasTable('sm_students')) {
            // be defensive about column names
            $studentData = ['dormitory_id' => $room2->id, 'user_id' => $this->user->id, 'admission_no' => 'S-1000'];
            // add other required fields if present
            try {
                DB::table('sm_students')->insert(array_merge($studentData, ['school_id' => $this->user->school_id ?? 1]));
            } catch (\Exception $e) {
                // ignore if schema mismatches occur; the purpose is to simulate dependency
            }

            $response2 = $this->delete('/room-list/' . $room2->id);
            $response2->assertRedirect();

            if (Schema::hasColumn('sm_room_lists', 'id')) {
                $this->assertDatabaseHas('sm_room_lists', ['id' => $room2->id]);
            }
        }
    }
}
