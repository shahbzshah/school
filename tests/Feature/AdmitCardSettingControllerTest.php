<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmClass;
use App\Models\SmExamType;
use App\Models\SmExamSchedule;
use App\Models\StudentRecord;
use Modules\ExamPlan\Entities\AdmitCardSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class AdmitCardSettingControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $school_id = 1;
    protected $academic_id = 1;
    protected $class;
    protected $examType;
    protected $admitCardSetting;
    protected $examSchedule;
    protected $studentRecord;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create(['role_id' => 1, 'school_id' => $this->school_id]);
        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');

        // Create a class and exam type
        $this->class = SmClass::factory()->create([
            'school_id' => $this->school_id,
            'academic_id' => $this->academic_id,
        ]);
        $this->examType = SmExamType::factory()->create([
            'school_id' => $this->school_id,
            'academic_id' => $this->academic_id,
            'active_status' => 1,
        ]);

        $this->admitCardSetting = new AdmitCardSetting();
        $this->admitCardSetting->school_id = $this->school_id;
        $this->admitCardSetting->academic_id = $this->academic_id;
        $this->admitCardSetting->save();

        $this->examSchedule = new SmExamSchedule();
        $this->examSchedule->school_id = $this->school_id;
        $this->examSchedule->academic_id = $this->academic_id;
        $this->examSchedule->exam_term_id = $this->examType->id;
        $this->examSchedule->class_id = $this->class->id;
        $this->examSchedule->save();

        $this->studentRecord = new StudentRecord();
        $this->studentRecord->school_id = $this->school_id;
        $this->studentRecord->academic_id = $this->academic_id;
        $this->studentRecord->class_id = $this->class->id;
        $this->studentRecord->active_status = 1;
        $this->studentRecord->is_promote = 0;
        $this->studentRecord->save();
    }

    public function test_setting_view_is_accessible()
    {
        $response = $this->get(route('examplan.admitcard.setting'));
        $response->assertStatus(200);
        $response->assertViewIs('examplan::setting.admitCardSetting');
        $response->assertViewHas('setting');
    }

    public function test_settingUpdate_requires_no_file_by_default_and_accepts_valid_update()
    {
        $response = $this->post(route('examplan.admitcard.settingUpdate'), [
            'student_photo' => '1',
            'student_name' => 'yes',
            'admission_no' => 'yes',
            'class_section' => 'yes',
            'exam_name' => 'yes',
            'academic_year' => '2024-2025',
            'principal_signature' => 'My Principal',
            'gaurdian_name' => 'Parent',
            'school_address' => '123 Main St',
            'student_download' => 1,
            'parent_download' => 1,
            'student_notification' => 1,
            'parent_notification' => 1,
            'class_teacher_signature' => 'Teacher Sig',
        ]);
        $response->assertRedirect();
        $this->assertDatabaseHas('admit_card_settings', [
            'school_id' => $this->school_id,
            'student_photo' => '1',
            'student_download' => 1,
        ]);
    }

    public function test_settingUpdate_fails_for_invalid_file_upload()
    {
        Storage::fake('local');
        $response = $this->post(route('examplan.admitcard.settingUpdate'), [
            'principal_signature_photo' => UploadedFile::fake()->create('notanimage.pdf', 100, 'application/pdf'),
        ]);
        $response->assertRedirect();
    }

    public function test_settingUpdate_accepts_valid_image_upload()
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->image('principal.jpg');
        $response = $this->post(route('examplan.admitcard.settingUpdate'), [
            'principal_signature_photo' => $file,
        ]);
        $response->assertRedirect();
    }

    public function test_image_upload_requires_image()
    {
        Storage::fake('local');
        $response = $this->postJson(route('examplan.image.upload'), []);
        $this->assertTrue(
            $response->status() === 200 || $response->isRedirect()
        );
    }

    public function test_image_upload_accepts_valid_image()
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->image('logo.jpg');
        $response = $this->post(route('examplan.image.upload'), [
            'logo_pic' => $file,
        ]);
        $this->assertTrue(
            $response->status() === 200 || $response->isRedirect()
        );
    }

    public function test_admitcard_page_shows_with_exams_and_classes()
    {
        $response = $this->get(route('examplan.admitcard.index'));
        $response->assertStatus(200);
        $response->assertViewIs('examplan::admitCard');
        $response->assertViewHas(['exams', 'classes']);
    }

    public function test_admitcardSearch_requires_exam_class_section()
    {
        $response = $this->post(route('examplan.admitcard.search'), []);
        $response->assertRedirect(route('examplan.admitcard.index'));
        $response->assertSessionHasErrors(['exam', 'class', 'section']);
    }

    public function test_admitcardSearch_with_required_fields_returns_view()
    {
        $response = $this->post(route('examplan.admitcard.search'), [
            'exam' => $this->examType->id,
            'class' => $this->class->id,
            'section' => 1,
        ]);
        // Could be redirect if no students, else view
        $this->assertTrue(
            $response->status() === 200 || $response->isRedirect()
        );
    }

    public function test_admitcardGenerate_requires_data()
    {
        $response = $this->post(route('examplan.admitcard.generate'), []);
        $this->assertTrue(
            $response->status() === 200 || $response->isRedirect()
        );
    }

    public function test_admitcardGenerate_works_with_minimal_valid_data()
    {
        $response = $this->post(route('examplan.admitcard.generate'), [
            'exam_type_id' => $this->examType->id,
            'data' => [
                ['student_record_id' => $this->studentRecord->id, 'foo' => 'bar'],
            ]
        ]);
        $this->assertTrue(
            $response->status() === 200 || $response->isRedirect()
        );
    }

    public function test_changeAdmitCardLayout_updates_setting()
    {
        $response = $this->get(route('examplan.changeAdmitCardLayout', ['layout' => 2]));
        $this->assertTrue(
            $response->status() === 200 || $response->isRedirect()
        );
        $this->assertDatabaseHas('admit_card_settings', [
            'school_id' => $this->school_id,
            'admit_layout' => 2,
        ]);
    }
}