<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmAdmissionQuery;
use App\Models\SmAdmissionQueryFollowup;
use App\Models\SmClass;
use App\Models\SmSetupAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\DB;
use Mockery;

class SmAdmissionQueryControllerTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $academicId = 1;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
        ]);
        
        app()->setLocale('en');
        
        if (!function_exists('getAcademicId')) {
            function getAcademicId() {
                return 1;
            }
        }

        if (!function_exists('userPermission')) {
            function userPermission($permission) {
                return true;
            }
        }

        if (!function_exists('checkAdmin')) {
            function checkAdmin() {
                return true;
            }
        }

        if (!function_exists('moduleStatusCheck')) {
            function moduleStatusCheck($module) {
                return false;
            }
        }

        if (!function_exists('dateConvert')) {
            function dateConvert($date) {
                return $date ? date('d/m/Y', strtotime($date)) : '';
            }
        }

        $this->createTestData();
        
        $this->withSession([]);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
    }

    private function createTestData()
    {
        SmClass::factory()->create(['id' => 1, 'class_name' => 'Class 1', 'school_id' => 1, 'academic_id' => 1]);
        SmClass::factory()->create(['id' => 2, 'class_name' => 'Class 2', 'school_id' => 1, 'academic_id' => 1]);

        SmSetupAdmin::factory()->create(['id' => 1, 'type' => 4, 'name' => 'Reference 1', 'school_id' => 1]);
        SmSetupAdmin::factory()->create(['id' => 2, 'type' => 4, 'name' => 'Reference 2', 'school_id' => 1]);

        SmSetupAdmin::factory()->create(['id' => 3, 'type' => 3, 'name' => 'Source 1', 'school_id' => 1]);
        SmSetupAdmin::factory()->create(['id' => 4, 'type' => 3, 'name' => 'Source 2', 'school_id' => 1]);
    }

    public function test_index_returns_admission_query_view()
    {
        $this->actingAs($this->user);
        
        $response = $this->get('/admission-query');

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.admin.admission_query');
        $response->assertViewHas('references');
        $response->assertViewHas('classes');
        $response->assertViewHas('sources');
    }

    public function test_index_returns_view_with_data()
    {
        $this->actingAs($this->user);
        
        $response = $this->get('/admission-query');

        $response->assertStatus(200);
        $response->assertViewHas('references');
        $response->assertViewHas('classes');
        $response->assertViewHas('sources');
    }

    public function test_store_creates_admission_query_with_valid_data()
    {
        $this->actingAs($this->user);

        $admissionQueryData = [
            'name' => 'John Doe',
            'phone' => '1234567890',
            'email' => 'john@example.com',
            'address' => '123 Main St',
            'description' => 'Interested in admission',
            'date' => '2024-01-15',
            'next_follow_up_date' => '2024-01-20',
            'assigned' => 'Staff Member',
            'reference' => 1,
            'source' => 3,
            'class' => 1,
            'no_of_child' => 2,
        ];

        $response = $this->post('/admission-query-store-a', $admissionQueryData);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('sm_admission_queries', [
            'name' => 'John Doe',
            'phone' => '1234567890',
            'email' => 'john@example.com',
            'school_id' => $this->user->school_id,
            'created_by' => $this->user->id,
        ]);
    }

    public function test_store_creates_admission_query_with_minimal_valid_data()
    {
        $this->actingAs($this->user);

        $admissionQueryData = [
            'name' => '',
            'phone' => '',
            'email' => '',
            'address' => '',
            'description' => '',
            'date' => '2024-01-15',
            'next_follow_up_date' => '2024-01-20',
            'assigned' => 'Staff Member',
            'reference' => 1,
            'source' => 3,
            'class' => 1,
            'no_of_child' => 1,
        ];

        $response = $this->post('/admission-query-store-a', $admissionQueryData);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('sm_admission_queries', [
            'school_id' => $this->user->school_id,
            'created_by' => $this->user->id,
        ]);
    }

    public function test_store_fails_with_missing_required_fields()
    {
        $this->actingAs($this->user);

        $response = $this->post('/admission-query-store-a', []);

        $response->assertSessionHasErrors(['date', 'next_follow_up_date', 'assigned', 'reference', 'source', 'class', 'no_of_child']);
    }

    public function test_store_fails_with_missing_date()
    {
        $this->actingAs($this->user);

        $admissionQueryData = [
            'name' => 'John Doe',
            'phone' => '1234567890',
            'email' => 'john@example.com',
            'address' => '123 Main St',
            'description' => 'Interested in admission',
            'next_follow_up_date' => '2024-01-20',
            'assigned' => 'Staff Member',
            'reference' => 1,
            'source' => 3,
            'class' => 1,
            'no_of_child' => 2,
        ];

        $response = $this->post('/admission-query-store-a', $admissionQueryData);

        $response->assertSessionHasErrors(['date']);
    }

    public function test_store_fails_with_missing_next_follow_up_date()
    {
        $this->actingAs($this->user);

        $admissionQueryData = [
            'name' => 'John Doe',
            'phone' => '1234567890',
            'email' => 'john@example.com',
            'address' => '123 Main St',
            'description' => 'Interested in admission',
            'date' => '2024-01-15',
            'assigned' => 'Staff Member',
            'reference' => 1,
            'source' => 3,
            'class' => 1,
            'no_of_child' => 2,
        ];

        $response = $this->post('/admission-query-store-a', $admissionQueryData);

        $response->assertSessionHasErrors(['next_follow_up_date']);
    }

    public function test_store_fails_with_invalid_date_format()
    {
        $this->actingAs($this->user);

        $admissionQueryData = [
            'name' => 'John Doe',
            'phone' => '1234567890',
            'email' => 'john@example.com',
            'address' => '123 Main St',
            'description' => 'Interested in admission',
            'date' => 'invalid-date',
            'next_follow_up_date' => '2024-01-20',
            'assigned' => 'Staff Member',
            'reference' => 1,
            'source' => 3,
            'class' => 1,
            'no_of_child' => 2,
        ];

        $response = $this->post('/admission-query-store-a', $admissionQueryData);

        $response->assertSessionHasErrors(['date']);
    }

    public function test_store_fails_when_next_follow_up_date_is_before_date()
    {
        $this->actingAs($this->user);

        $admissionQueryData = [
            'name' => 'John Doe',
            'phone' => '1234567890',
            'email' => 'john@example.com',
            'address' => '123 Main St',
            'description' => 'Interested in admission',
            'date' => '2024-01-20',
            'next_follow_up_date' => '2024-01-15', // Before date
            'assigned' => 'Staff Member',
            'reference' => 1,
            'source' => 3,
            'class' => 1,
            'no_of_child' => 2,
        ];

        $response = $this->post('/admission-query-store-a', $admissionQueryData);

        $response->assertSessionHasErrors(['next_follow_up_date']);
    }

    public function test_store_fails_with_invalid_phone_format()
    {
        $this->actingAs($this->user);

        $admissionQueryData = [
            'name' => 'John Doe',
            'phone' => 'abc123',
            'email' => 'john@example.com',
            'address' => '123 Main St',
            'description' => 'Interested in admission',
            'date' => '2024-01-15',
            'next_follow_up_date' => '2024-01-20',
            'assigned' => 'Staff Member',
            'reference' => 1,
            'source' => 3,
            'class' => 1,
            'no_of_child' => 2,
        ];

        $response = $this->post('/admission-query-store-a', $admissionQueryData);

        $response->assertSessionHasErrors(['phone']);
    }

    public function test_store_fails_with_missing_assigned_field()
    {
        $this->actingAs($this->user);

        $admissionQueryData = [
            'name' => 'John Doe',
            'phone' => '1234567890',
            'email' => 'john@example.com',
            'address' => '123 Main St',
            'description' => 'Interested in admission',
            'date' => '2024-01-15',
            'next_follow_up_date' => '2024-01-20',
            'reference' => 1,
            'source' => 3,
            'class' => 1,
            'no_of_child' => 2,
        ];

        $response = $this->post('/admission-query-store-a', $admissionQueryData);

        $response->assertSessionHasErrors(['assigned']);
    }

    public function test_store_fails_with_missing_reference_field()
    {
        $this->actingAs($this->user);

        $admissionQueryData = [
            'name' => 'John Doe',
            'phone' => '1234567890',
            'email' => 'john@example.com',
            'address' => '123 Main St',
            'description' => 'Interested in admission',
            'date' => '2024-01-15',
            'next_follow_up_date' => '2024-01-20',
            'assigned' => 'Staff Member',
            'source' => 3,
            'class' => 1,
            'no_of_child' => 2,
        ];

        $response = $this->post('/admission-query-store-a', $admissionQueryData);

        $response->assertSessionHasErrors(['reference']);
    }

    public function test_store_fails_with_missing_source_field()
    {
        $this->actingAs($this->user);

        $admissionQueryData = [
            'name' => 'John Doe',
            'phone' => '1234567890',
            'email' => 'john@example.com',
            'address' => '123 Main St',
            'description' => 'Interested in admission',
            'date' => '2024-01-15',
            'next_follow_up_date' => '2024-01-20',
            'assigned' => 'Staff Member',
            'reference' => 1,
            'class' => 1,
            'no_of_child' => 2,
        ];

        $response = $this->post('/admission-query-store-a', $admissionQueryData);

        $response->assertSessionHasErrors(['source']);
    }

    public function test_store_fails_with_missing_class_field()
    {
        $this->actingAs($this->user);

        $admissionQueryData = [
            'name' => 'John Doe',
            'phone' => '1234567890',
            'email' => 'john@example.com',
            'address' => '123 Main St',
            'description' => 'Interested in admission',
            'date' => '2024-01-15',
            'next_follow_up_date' => '2024-01-20',
            'assigned' => 'Staff Member',
            'reference' => 1,
            'source' => 3,
            'no_of_child' => 2,
        ];

        $response = $this->post('/admission-query-store-a', $admissionQueryData);

        $response->assertSessionHasErrors(['class']);
    }

    public function test_store_fails_with_missing_no_of_child_field()
    {
        $this->actingAs($this->user);

        $admissionQueryData = [
            'name' => 'John Doe',
            'phone' => '1234567890',
            'email' => 'john@example.com',
            'address' => '123 Main St',
            'description' => 'Interested in admission',
            'date' => '2024-01-15',
            'next_follow_up_date' => '2024-01-20',
            'assigned' => 'Staff Member',
            'reference' => 1,
            'source' => 3,
            'class' => 1,
        ];

        $response = $this->post('/admission-query-store-a', $admissionQueryData);

        $response->assertSessionHasErrors(['no_of_child']);
    }

    public function test_edit_returns_admission_query_edit_view()
    {
        $this->actingAs($this->user);

        $admissionQuery = SmAdmissionQuery::factory()->create([
            'school_id' => $this->user->school_id,
            'created_by' => $this->user->id,
            'academic_id' => $this->academicId,
        ]);

        $response = $this->get("/admission-query-edit/{$admissionQuery->id}");

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.admin.admission_query_edit');
        $response->assertViewHas('admission_query', $admissionQuery);
        $response->assertViewHas('references');
        $response->assertViewHas('classes');
        $response->assertViewHas('sources');
    }

    public function test_edit_returns_view_with_existing_data()
    {
        $this->actingAs($this->user);

        $admissionQuery = SmAdmissionQuery::factory()->create([
            'name' => 'John Doe',
            'phone' => '1234567890',
            'school_id' => $this->user->school_id,
            'created_by' => $this->user->id,
        ]);

        $response = $this->get("/admission-query-edit/{$admissionQuery->id}");

        $response->assertStatus(200);
        $response->assertSee('John Doe');
    }

    public function test_update_updates_admission_query_with_valid_data()
    {
        $this->actingAs($this->user);

        $admissionQuery = SmAdmissionQuery::factory()->create([
            'name' => 'Old Name',
            'phone' => '1111111111',
            'school_id' => $this->user->school_id,
            'created_by' => $this->user->id,
        ]);

        $updateData = [
            'id' => $admissionQuery->id,
            'name' => 'New Name',
            'phone' => '2222222222',
            'email' => 'new@example.com',
            'address' => 'New Address',
            'description' => 'Updated description',
            'date' => '2024-02-15',
            'next_follow_up_date' => '2024-02-20',
            'assigned' => 'New Staff',
            'reference' => 2,
            'source' => 4,
            'class' => 2,
            'no_of_child' => 3,
        ];

        $response = $this->post('/admission-query-update', $updateData);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_admission_queries', [
            'id' => $admissionQuery->id,
            'name' => 'New Name',
            'phone' => '2222222222',
        ]);
    }

    public function test_update_updates_admission_query_with_partial_data()
    {
        $this->actingAs($this->user);

        $admissionQuery = SmAdmissionQuery::factory()->create([
            'name' => 'Old Name',
            'phone' => '1111111111',
            'school_id' => $this->user->school_id,
            'created_by' => $this->user->id,
        ]);

        $updateData = [
            'id' => $admissionQuery->id,
            'name' => 'Updated Name',
            'phone' => '1111111111',
            'email' => '',
            'address' => '',
            'description' => '',
            'date' => '2024-02-15',
            'next_follow_up_date' => '2024-02-20',
            'assigned' => 'Staff Member',
            'source' => 3,
            'class' => 1,
            'no_of_child' => 2,
        ];

        $response = $this->post('/admission-query-update', $updateData);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_admission_queries', [
            'id' => $admissionQuery->id,
        ]);
    }

    public function test_update_fails_with_missing_required_fields()
    {
        $this->actingAs($this->user);

        $admissionQuery = SmAdmissionQuery::factory()->create([
            'school_id' => $this->user->school_id,
            'created_by' => $this->user->id,
            'academic_id' => $this->academicId,
        ]);

        $response = $this->post('/admission-query-update', ['id' => $admissionQuery->id]);

        $response->assertSessionHasErrors(['date', 'next_follow_up_date', 'assigned', 'source', 'class', 'no_of_child']);
    }

    public function test_update_fails_with_invalid_date_format()
    {
        $this->actingAs($this->user);

        $admissionQuery = SmAdmissionQuery::factory()->create([
            'school_id' => $this->user->school_id,
            'created_by' => $this->user->id,
            'academic_id' => $this->academicId,
        ]);

        $updateData = [
            'id' => $admissionQuery->id,
            'name' => 'Updated Name',
            'phone' => '1234567890',
            'email' => 'test@example.com',
            'address' => 'Test Address',
            'description' => 'Test Description',
            'date' => 'invalid-date',
            'next_follow_up_date' => '2024-02-20',
            'assigned' => 'Staff Member',
            'reference' => 1,
            'source' => 3,
            'class' => 1,
            'no_of_child' => 2,
        ];

        $response = $this->post('/admission-query-update', $updateData);

        $response->assertSessionHasErrors(['date']);
    }

    public function test_add_query_returns_add_query_view()
    {
        $this->actingAs($this->user);

        $admissionQuery = SmAdmissionQuery::factory()->create([
            'school_id' => $this->user->school_id,
            'created_by' => $this->user->id,
            'academic_id' => $this->academicId,
        ]);

        $response = $this->get("/add-query/{$admissionQuery->id}");

        $response->assertStatus(200);
        $response->assertViewIs('backEnd.admin.add_query');
    }

    public function test_query_followup_store_creates_followup_with_valid_data()
    {
        $this->actingAs($this->user);

        $admissionQuery = SmAdmissionQuery::factory()->create([
            'school_id' => $this->user->school_id,
            'created_by' => $this->user->id,
            'academic_id' => $this->academicId,
        ]);

        $followupData = [
            'id' => $admissionQuery->id,
            'follow_up_date' => '2024-01-15',
            'next_follow_up_date' => '2024-01-20',
            'response' => 'Positive response',
            'note' => 'Follow up notes',
            'status' => 1,
        ];

        $response = $this->post('/query-followup-store', $followupData);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_admission_queries', [
            'id' => $admissionQuery->id,
            'follow_up_date' => '2024-01-15',
            'next_follow_up_date' => '2024-01-20',
            'active_status' => 1,
        ]);

        $this->assertDatabaseHas('sm_admission_query_followups', [
            'admission_query_id' => $admissionQuery->id,
            'response' => 'Positive response',
            'note' => 'Follow up notes',
        ]);
    }

    public function test_query_followup_store_fails_with_missing_required_fields()
    {
        $this->actingAs($this->user);

        $admissionQuery = SmAdmissionQuery::factory()->create([
            'school_id' => $this->user->school_id,
            'created_by' => $this->user->id,
            'academic_id' => $this->academicId,
        ]);

        $response = $this->post('/query-followup-store', ['id' => $admissionQuery->id]);

        $response->assertSessionHasErrors(['next_follow_up_date', 'response']);
    }

    public function test_query_followup_store_fails_with_invalid_date()
    {
        $this->actingAs($this->user);

        $admissionQuery = SmAdmissionQuery::factory()->create([
            'school_id' => $this->user->school_id,
            'created_by' => $this->user->id,
            'academic_id' => $this->academicId,
        ]);

        $followupData = [
            'id' => $admissionQuery->id,
            'follow_up_date' => '2024-01-15',
            'next_follow_up_date' => '2023-01-01',
            'response' => 'Positive response',
            'note' => 'Follow up notes',
            'status' => 1,
        ];

        $response = $this->post('/query-followup-store', $followupData);

        $response->assertSessionHasErrors(['next_follow_up_date']);
    }

    public function test_delete_followup_removes_followup()
    {
        $this->actingAs($this->user);

        $admissionQuery = SmAdmissionQuery::factory()->create([
            'school_id' => $this->user->school_id,
            'created_by' => $this->user->id,
            'academic_id' => $this->academicId,
        ]);

        $followup = SmAdmissionQueryFollowup::factory()->create([
            'admission_query_id' => $admissionQuery->id,
            'school_id' => $this->user->school_id,
            'created_by' => $this->user->id,
            'academic_id' => $this->academicId,
        ]);

        $response = $this->get("/delete-follow-up/{$followup->id}");

        $response->assertRedirect();

        $this->assertDatabaseMissing('sm_admission_query_followups', [
            'id' => $followup->id,
        ]);
    }

    public function test_delete_removes_admission_query_and_followups()
    {
        $this->actingAs($this->user);

        $admissionQuery = SmAdmissionQuery::factory()->create([
            'school_id' => $this->user->school_id,
            'created_by' => $this->user->id,
            'academic_id' => $this->academicId,
        ]);

        $followup = SmAdmissionQueryFollowup::factory()->create([
            'admission_query_id' => $admissionQuery->id,
            'school_id' => $this->user->school_id,
            'created_by' => $this->user->id,
            'academic_id' => $this->academicId,
        ]);

        $response = $this->post('/admission-query-delete', ['id' => $admissionQuery->id]);

        $response->assertRedirect();

        $this->assertDatabaseMissing('sm_admission_queries', [
            'id' => $admissionQuery->id,
        ]);

        $this->assertDatabaseMissing('sm_admission_query_followups', [
            'id' => $followup->id,
        ]);
    }

    public function test_admission_query_search_fails_with_missing_required_fields()
    {
        $this->actingAs($this->user);

        $response = $this->post('/admission-query-search', []);

        $response->assertSessionHasErrors(['date_from', 'date_to', 'status']);
    }

    public function test_admission_query_search_fails_with_invalid_date_range()
    {
        $this->actingAs($this->user);

        $searchData = [
            'date_from' => '2024-12-31',
            'date_to' => '2024-01-01',
            'source' => 3,
            'status' => 1,
        ];

        $response = $this->post('/admission-query-search', $searchData);

        $response->assertSessionHasErrors(['date_to']);
    }

    public function test_admission_query_datatable_returns_json_data()
    {
        $this->actingAs($this->user);

        $admissionQuery = SmAdmissionQuery::factory()->create([
            'school_id' => $this->user->school_id,
            'created_by' => $this->user->id,
            'academic_id' => $this->academicId,
        ]);

        $response = $this->get('/admission-query-datatable', [
            'date_from' => '2024-01-01',
            'date_to' => '2024-12-31',
            'source' => 3,
            'status' => 1,
        ]);

        $response->assertStatus(200);
    }

    public function test_admission_query_datatable_returns_filtered_data()
    {
        $this->actingAs($this->user);

        $admissionQuery = SmAdmissionQuery::factory()->create([
            'source' => 3,
            'active_status' => 1,
            'date' => '2024-06-15',
            'school_id' => $this->user->school_id,
            'created_by' => $this->user->id,
        ]);

        $response = $this->get('/admission-query-datatable', [
            'date_from' => '2024-06-01',
            'date_to' => '2024-06-30',
            'source' => 3,
            'status' => 1,
        ]);

        $response->assertStatus(200);
    }

    public function test_index_requires_authentication()
    {
        $this->withMiddleware();
        $response = $this->get('/admission-query');
        $response->assertRedirect('/login');
    }

    public function test_store_requires_authentication()
    {
        $this->withMiddleware();
        $response = $this->post('/admission-query-store-a', []);
        $response->assertRedirect('/login');
    }

    public function test_edit_requires_authentication()
    {
        $this->withMiddleware();
        $response = $this->get('/admission-query-edit/1');
        $response->assertRedirect('/login');
    }

    public function test_update_requires_authentication()
    {
        $this->withMiddleware();
        $response = $this->post('/admission-query-update', []);
        $response->assertRedirect('/login');
    }

    public function test_delete_requires_authentication()
    {
        $this->withMiddleware();
        $response = $this->post('/admission-query-delete', []);
        $response->assertRedirect('/login');
    }

    public function test_store_with_maximum_valid_data()
    {
        $this->actingAs($this->user);

        $admissionQueryData = [
            'name' => str_repeat('A', 255),
            'phone' => str_repeat('1', 20),
            'email' => 'test@example.com',
            'address' => str_repeat('B', 500),
            'description' => str_repeat('C', 1000),
            'date' => '2024-01-15',
            'next_follow_up_date' => '2024-01-20',
            'assigned' => 'Staff Member',
            'reference' => 1,
            'source' => 3,
            'class' => 1,
            'no_of_child' => 10,
        ];

        $response = $this->post('/admission-query-store-a', $admissionQueryData);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('sm_admission_queries', [
            'school_id' => $this->user->school_id,
        ]);
    }

    public function test_store_with_same_date_and_next_follow_up_date()
    {
        $this->actingAs($this->user);

        $admissionQueryData = [
            'name' => 'John Doe',
            'phone' => '1234567890',
            'email' => 'john@example.com',
            'address' => '123 Main St',
            'description' => 'Interested in admission',
            'date' => '2024-01-15',
            'next_follow_up_date' => '2024-01-15',
            'assigned' => 'Staff Member',
            'reference' => 1,
            'source' => 3,
            'class' => 1,
            'no_of_child' => 2,
        ];

        $response = $this->post('/admission-query-store-a', $admissionQueryData);

        $response->assertRedirect();
    }

    public function test_update_with_empty_reference()
    {
        $this->actingAs($this->user);

        $admissionQuery = SmAdmissionQuery::factory()->create([
            'reference' => 1,
            'school_id' => $this->user->school_id,
            'created_by' => $this->user->id,
        ]);

        $updateData = [
            'id' => $admissionQuery->id,
            'name' => 'Updated Name',
            'phone' => '1234567890',
            'email' => 'test@example.com',
            'address' => 'Test Address',
            'description' => 'Test Description',
            'date' => '2024-02-15',
            'next_follow_up_date' => '2024-02-20',
            'assigned' => 'Staff Member',
            'reference' => '',
            'source' => 3,
            'class' => 1,
            'no_of_child' => 2,
        ];

        $response = $this->post('/admission-query-update', $updateData);

        $response->assertRedirect();

        $this->assertDatabaseHas('sm_admission_queries', [
            'id' => $admissionQuery->id,
            'reference' => 1,
        ]);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
