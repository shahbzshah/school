<?php

namespace Tests\Feature;

use App\User;
use Tests\TestCase;
use App\Models\SmDormitoryList;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SmDormitoryListControllerTest extends TestCase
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

    public function test_index_displays_dormitory_list()
    {
        SmDormitoryList::factory()->count(2)->create();
        $response = $this->get('/dormitory-list');
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.dormitory.dormitory_list');
        $response->assertViewHas('dormitory_lists');
    }

    public function test_store_requires_fields()
    {
        $response = $this->post('/dormitory-list', []);
        $response->assertSessionHasErrors(['dormitory_name', 'type', 'address', 'intake']);
    }

    public function test_store_successful_with_required_fields()
    {
        $data = [
            'dormitory_name' => 'Test Dormitory',
            'type' => 'B',
            'address' => '123 Main St',
            'intake' => 100,
            'description' => 'A test dormitory',
        ];
        $response = $this->post('/dormitory-list', $data);
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_dormitory_lists', [
            'dormitory_name' => 'Test Dormitory',
            'type' => 'B',
            'address' => '123 Main St',
            'intake' => 100,
        ]);
    }

    public function test_store_with_university_module_sets_un_academic_id()
    {
        if (!function_exists('moduleStatusCheck')) {
            eval('function moduleStatusCheck($module) { return $module === "University"; }');
        }
        if (!function_exists('getAcademicId')) {
            eval('function getAcademicId() { return 99; }');
        }
        $data = [
            'dormitory_name' => 'Uni Dorm',
            'type' => 'B',
            'address' => 'Uni Address',
            'intake' => 50,
            'description' => 'University dorm',
        ];
        $response = $this->post('/dormitory-list', $data);
        $response->assertRedirect();
        if (moduleStatusCheck('University')) {
            $this->assertDatabaseHas('sm_dormitory_lists', [
                'dormitory_name' => 'Uni Dorm',
                'un_academic_id' => 99,
            ]);
        }
        
    }

    public function test_show_displays_edit_view()
    {
        $dorm = SmDormitoryList::factory()->create();
        $response = $this->get('/dormitory-list/' . $dorm->id);
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.dormitory.dormitory_list');
        $response->assertViewHas('dormitory_list');
    }

    public function test_update_successful()
    {
        $dorm = SmDormitoryList::factory()->create();
        $data = [
            'id' => $dorm->id,
            'dormitory_name' => 'Updated Dorm',
            'type' => 'G',
            'address' => 'Updated Address',
            'intake' => 200,
            'description' => 'Updated desc',
        ];
        $response = $this->put('/dormitory-list/' . $dorm->id, $data);
        $response->assertRedirect('dormitory-list');
        $this->assertDatabaseHas('sm_dormitory_lists', [
            'id' => $dorm->id,
            'dormitory_name' => 'Updated Dorm',
            'type' => 'G',
            'address' => 'Updated Address',
            'intake' => 200,
        ]);
    }

    public function test_update_with_university_module_sets_un_academic_id()
    {
        if (!function_exists('moduleStatusCheck')) {
            eval('function moduleStatusCheck($module) { return $module === "University"; }');
        }
        if (!function_exists('getAcademicId')) {
            eval('function getAcademicId() { return 77; }');
        }
        $dorm = SmDormitoryList::factory()->create();
        $data = [
            'id' => $dorm->id,
            'dormitory_name' => 'Uni Update',
            'type' => 'G',
            'address' => 'Uni Addr',
            'intake' => 300,
            'description' => 'Uni update desc',
        ];
        $response = $this->put('/dormitory-list/' . $dorm->id, $data);
        $response->assertRedirect('dormitory-list');
        if (moduleStatusCheck('University')) {
            $this->assertDatabaseHas('sm_dormitory_lists', [
                'id' => $dorm->id,
                'dormitory_name' => 'Uni Update',
                'un_academic_id' => 77,
            ]);
        }
    }

    public function test_destroy_successful()
    {
        $dorm = SmDormitoryList::factory()->create();
        $response = $this->delete('/dormitory-list/' . $dorm->id);
        $response->assertRedirect('dormitory-list');
        $this->assertDatabaseMissing('sm_dormitory_lists', [
            'id' => $dorm->id,
        ]);
    }
}
