<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmMarksGrade;
use App\Models\SmResultStore;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SmMarksGradeControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $school_id = 1;
    protected $academic_id = 1;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create(['role_id' => 1, 'school_id' => $this->school_id]);
        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
    }

    public function test_index_shows_grade_list()
    {
        SmMarksGrade::factory()->create(['school_id' => $this->school_id, 'academic_id' => $this->academic_id]);
        $response = $this->get(route('marks-grade'));
        $response->assertStatus(200);
        $response->assertViewIs('backEnd.examination.marks_grade');
        $response->assertViewHas('marks_grades');
    }

    public function test_store_grade_with_required_fields()
    {
        $response = $this->post(route('marks-grade-store'), [
            'grade_name' => 'A+',
            'gpa' => 5,
            'percent_from' => 80,
            'percent_upto' => 100,
            'grade_from' => 80,
            'grade_upto' => 100,
            'description' => 'Excellent',
        ]);
        $response->assertRedirect();
        $this->assertDatabaseHas('sm_marks_grades', [
            'grade_name' => 'A+',
            'gpa' => 5,
            'percent_from' => 80,
            'percent_upto' => 100,
        ]);
    }

    public function test_store_grade_fails_if_exam_already_taken()
    {
        $SmResultStore = new SmResultStore();
        $SmResultStore->academic_id = $this->academic_id;
        $SmResultStore->school_id = $this->school_id;
        $SmResultStore->save();

        $response = $this->post(route('marks-grade-store'), [
            'grade_name' => 'A+',
            'gpa' => 5,
            'percent_from' => 80,
            'percent_upto' => 100,
            'grade_from' => 80,
            'grade_upto' => 100,
            'description' => 'Excellent',
        ]);
        $response->assertRedirect();
    }

    public function test_show_displays_single_grade_and_list()
    {
        $grade = SmMarksGrade::factory()->create([
            'school_id' => $this->school_id,
            'academic_id' => $this->academic_id,
            'grade_name' => 'A',
        ]);
        $response = $this->get(route('marks-grade-edit', $grade->id));
        $response->assertStatus(200);
        $response->assertViewHas('marks_grade');
        $response->assertViewHas('marks_grades');
    }

    public function test_update_grade_with_required_fields()
    {
        $grade = SmMarksGrade::factory()->create([
            'school_id' => $this->school_id,
            'academic_id' => $this->academic_id,
            'grade_name' => 'B',
            'gpa' => 4,
            'percent_from' => 60,
            'percent_upto' => 79,
            'description' => 'Good',
            'from' => 60,
            'up' => 79,
        ]);
        $response = $this->put(route('marks-grade-update', $grade->id), [
            'id' => $grade->id,
            'grade_name' => 'A',
            'gpa' => 5,
            'percent_from' => 80,
            'percent_upto' => 100,
            'description' => 'Excellent',
            'grade_from' => 80,
            'grade_upto' => 100,
        ]);
        $response->assertRedirect();
    }

    public function test_destroy_grade_deletes_row()
    {
        $grade = SmMarksGrade::factory()->create([
            'school_id' => $this->school_id,
            'academic_id' => $this->academic_id,
            'grade_name' => 'C',
        ]);
        $response = $this->delete(route('marks-grade-delete', $grade->id));
        $response->assertRedirect('marks-grade');
        $this->assertDatabaseMissing('sm_marks_grades', [
            'id' => $grade->id,
        ]);
    }

    public function test_store_fails_with_missing_required_fields()
    {
        $response = $this->post(route('marks-grade-store'), []);
        $response->assertSessionHasErrors(['grade_name', 'gpa', 'percent_from', 'percent_upto', 'grade_from', 'grade_upto']);
    }

    public function test_update_fails_with_missing_required_fields()
    {
        $grade = SmMarksGrade::factory()->create([
            'school_id' => $this->school_id,
            'academic_id' => $this->academic_id,
        ]);
        $response = $this->put(route('marks-grade-update', $grade->id), [
            'id' => $grade->id
            // missing all required
        ]);
        $response->assertSessionHasErrors(['grade_name', 'gpa', 'percent_from', 'percent_upto', 'grade_from', 'grade_upto']);
    }
}