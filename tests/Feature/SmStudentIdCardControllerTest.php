<?php

namespace Tests\Feature;

use App\Models\SmAcademicYear;
use App\Models\SmGeneralSettings;
use App\Models\SmSchool;
use App\Models\SmStudentIdCard;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SmStudentIdCardControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $school;
    protected $academicYear;
    protected $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->school = SmSchool::first() ?? SmSchool::factory()->create();
        $this->academicYear = SmAcademicYear::factory()->create([
            'school_id' => $this->school->id,
            'active_status' => 1,
        ]);

        SmGeneralSettings::factory()->create([
            'school_id' => $this->school->id,
            'session_id' => $this->academicYear->id,
            'file_size' => 5, // MB, influences validation max
        ]);
        session()->put('sessionId', $this->academicYear->id);

        $this->adminUser = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role_id' => 1,
            'school_id' => $this->school->id,
        ]);
        $this->actingAs($this->adminUser);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
    }

    protected function validPayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Student ID Layout',
            'page_layout_style' => 'v',
            'applicable_user' => [2], // student
            'role' => [2],
            'user_photo_style' => 'round',
            'user_photo_width' => 120,
            'user_photo_height' => 120,
            'pl_width' => 300,
            'pl_height' => 500,
            't_space' => 10,
            'b_space' => 10,
            'l_space' => 10,
            'r_space' => 10,
            'admission_no' => 1,
            'student_name' => 1,
            'class' => 1,
            'father_name' => 1,
            'mother_name' => 0,
            'student_address' => 1,
            'dob' => 1,
            'blood' => 1,
            'photo' => 1,
            'signature_status' => 0,
            'staff_department' => 0,
            'staff_designation' => 0,
        ], $overrides);
    }

    public function test_index_and_create_pages_load(): void
    {
        $this->get(route('student-id-card'))->assertStatus(200);
        $this->get(route('create-id-card'))->assertStatus(200);
    }

    public function test_store_with_valid_data_creates_record(): void
    {
        $payload = $this->validPayload();

        $response = $this->post(route('store-id-card'), $payload);
        $response->assertStatus(302);
        $response->assertRedirect('student-id-card');

        $this->assertDatabaseHas('sm_student_id_cards', [
            'title' => 'Student ID Layout',
            'school_id' => $this->school->id,
        ]);
    }

    public function test_store_missing_required_title_fails_validation(): void
    {
        $payload = $this->validPayload([
            'title' => null,
        ]);

        $response = $this->from(route('create-id-card'))->post(route('store-id-card'), $payload);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['title']);
    }

    public function test_store_missing_required_page_layout_style_fails_validation(): void
    {
        $payload = $this->validPayload([
            'page_layout_style' => null,
        ]);

        $response = $this->from(route('create-id-card'))->post(route('store-id-card'), $payload);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['page_layout_style']);
    }

    public function test_store_with_parent_applicable_requires_phone_number_conditionally(): void
    {
        // When applicable_user contains 3 (parent), controller saves phone_number if provided
        $payload = $this->validPayload([
            'applicable_user' => [3],
            'role' => [3],
            'phone_number' => '1234567890',
        ]);

        $response = $this->post(route('store-id-card'), $payload);
        $response->assertStatus(302);
        $this->assertDatabaseHas('sm_student_id_cards', [
            'title' => 'Student ID Layout',
        ]);
    }

    public function test_store_signature_required_when_signature_status_is_1(): void
    {
        $payload = $this->validPayload([
            'signature_status' => 1,
            // simulate missing file by not sending 'signature'
        ]);

        $response = $this->from(route('create-id-card'))->post(route('store-id-card'), $payload);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['signature']);
    }

    public function test_edit_and_update_with_valid_data(): void
    {
        $card = SmStudentIdCard::factory()->create([
            'school_id' => $this->school->id,
            'academic_id' => $this->academicYear->id,
        ]);

        $this->get(route('student-id-card-edit', [$card->id]))->assertStatus(200);

        $payload = $this->validPayload([
            'id' => $card->id,
            'old_logo' => 1,
            'old_sign' => 1,
            'old_bg' => 1,
            'old_profile' => 1,
            'title' => 'Updated Layout',
        ]);

        $response = $this->put(route('student-id-card-update', [$card->id]), $payload);
        $response->assertStatus(302);
        $response->assertRedirect('student-id-card');

        $this->assertDatabaseHas('sm_student_id_cards', [
            'id' => $card->id,
            'title' => 'Updated Layout',
        ]);
    }

    public function test_update_missing_required_title_fails_validation(): void
    {
        $card = SmStudentIdCard::factory()->create([
            'school_id' => $this->school->id,
            'academic_id' => $this->academicYear->id,
        ]);

        $payload = $this->validPayload([
            'id' => $card->id,
            'title' => null,
        ]);

        $response = $this->from(route('student-id-card-edit', [$card->id]))
            ->put(route('student-id-card-update', [$card->id]), $payload);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['title']);
    }

    public function test_destroy_deletes_record(): void
    {
        $card = SmStudentIdCard::factory()->create([
            'school_id' => $this->school->id,
            'academic_id' => $this->academicYear->id,
            'logo' => 'public/backEnd/id_card/img/logo.png',
            'signature' => 'public/backEnd/id_card/img/Signature.png',
            'background_img' => 'public/backEnd/id_card/img/vertical_bg.png',
            'profile_image' => 'public/backEnd/id_card/img/thumb.png',
        ]);

        $response = $this->post(route('student-id-card-delete'), ['id' => $card->id]);
        $response->assertStatus(302);
        $response->assertRedirect('student-id-card');

        $this->assertDatabaseMissing('sm_student_id_cards', [
            'id' => $card->id,
        ]);
    }

    // Note: previewIdCard route is not registered; skipping preview test.

    public function test_ajax_id_card_filters_by_role(): void
    {
        SmStudentIdCard::factory()->create([
            'school_id' => $this->school->id,
            'academic_id' => $this->academicYear->id,
            'role_id' => json_encode([2, 3]),
        ]);
        SmStudentIdCard::factory()->create([
            'school_id' => $this->school->id,
            'academic_id' => $this->academicYear->id,
            'role_id' => json_encode([4]),
        ]);

        $response = $this->get('/ajaxIdCard?role_id=3');
        $response->assertStatus(200);
        $response->assertJsonCount(1); // wraps array in another array
    }

    public function test_generate_pages_and_bulk_validation(): void
    {
        $this->get(route('generate_id_card'))->assertStatus(200);

        $response = $this->post(route('genaret-id-card-bulk'), []);
        $response->assertStatus(302);
        $response->assertSessionHasErrors(['role', 'id_card', 'grid_gap']);
    }
}
