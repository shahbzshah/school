<?php

namespace Tests\Feature;

use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\SmStudentIdCard;
use App\Models\SmSchool;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BulkPrintControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;

    protected function setUp(): void
    {
        parent::setUp();

        $school = SmSchool::first() ?? SmSchool::factory()->create();

        $this->user = User::factory()->create([
            'role_id' => 1,
            'school_id' => $school->id,
        ]);

        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
    }

    public function test_student_id_card_bulk_print_validation_fails_when_required_missing()
    {
        $response = $this->post(route('student-id-card-bulk-print-search'), []);

        $response->assertStatus(302);
        $response->assertSessionHasErrors(['role', 'id_card', 'grid_gap']);
    }

    public function test_student_id_card_bulk_print_success_with_student_role()
    {
        $card = SmStudentIdCard::factory()->create([
            'school_id' => $this->user->school_id,
            'role_id' => json_encode([2]),
            'active_status' => 1,
        ]);

        $class = SmClass::factory()->create(['school_id' => $this->user->school_id]);
        $section = SmSection::factory()->create(['school_id' => $this->user->school_id]);

        $payload = [
            'role' => 2,
            'id_card' => $card->id,
            'grid_gap' => 10,
        ];

        $response = $this->post(route('student-id-card-bulk-print-search'), $payload);

        $response->assertStatus(200);
        $response->assertViewHas('id_card');
        $response->assertViewHas('s_students');
    }

    public function test_ajax_id_card_returns_matching_cards()
    {
        SmStudentIdCard::factory()->create([
            'school_id' => $this->user->school_id,
            'role_id' => json_encode([2,3]),
            'active_status' => 1,
        ]);
        SmStudentIdCard::factory()->create([
            'school_id' => $this->user->school_id,
            'role_id' => json_encode([4]),
            'active_status' => 1,
        ]);

        $response = $this->get('/ajaxIdCard?role_id=3');
        $response->assertStatus(200);
        $response->assertJsonCount(1);
    }

    public function test_staff_id_card_bulk_print_validation_and_search()
    {
        $response = $this->post(route('staff-id-card-bulk-print-search'), []);
        $response->assertStatus(302);

        $card = SmStudentIdCard::factory()->create([
            'school_id' => $this->user->school_id,
            'role_id' => json_encode([4]),
            'active_status' => 1,
        ]);

        view()->share('gridGap', 10);

        $payload = [
            'role_id' => [4],
            'id_card' => $card->id,
            'grid_gap' => 10,
        ];

        $response = $this->post(route('staff-id-card-bulk-print-search'), $payload);
        $response->assertStatus(200);
        $response->assertViewHas('id_card');
    }

    public function test_fees_bulk_print_search_non_university_branch()
    {
        $class = SmClass::factory()->create(['school_id' => $this->user->school_id]);

        $payload = [
            'class' => $class->id,
        ];

        $response = $this->post(route('fees-bulk-print-search'), $payload);

        $response->assertStatus(200);
        $response->assertViewIs('bulkprint::feesCollection.fees_payment_invoice_bulk_print');
    }

    public function test_invoice_settings_update_requires_page_selection()
    {
        $setting = new \Modules\BulkPrint\Entities\InvoiceSetting();
        $setting->academic_id = getAcademicId();
        $setting->school_id = $this->user->school_id;
        $setting->per_th = 2;
        $setting->save();

        $response = $this->post(route('invoice-settings-update'), [
            'id' => $setting->id,
        ]);

        $response->assertStatus(302);
    }
}
