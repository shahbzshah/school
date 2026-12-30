<?php

namespace Tests\Feature;

use App\Models\SmCbcAssessment;
use App\Models\SmCbcLearningArea;
use App\Models\SmCbcLevel;
use App\Services\Cbc\CbcService;
use App\User;
use Database\Seeders\CbcStructureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CbcPhase5Test extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        foreach (['lakeview'] as $domain) {
            @unlink(storage_path('app/chat/'.$domain.'_settings.json'));
        }

        parent::tearDown();
    }

    private function service(): CbcService
    {
        return app(CbcService::class);
    }

    private function createSchoolTwo(): int
    {
        $schoolId = DB::table('sm_schools')->insertGetId([
            'school_name' => 'Lakeview Primary School',
            'email' => 'office@lakeview.test',
            'domain' => 'lakeview',
            'school_code' => 'LAKEVIEW',
            'active_status' => 1,
            'is_enabled' => 'yes',
            'starting_date' => now()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $yearId = DB::table('sm_academic_years')->insertGetId([
            'year' => '2026',
            'title' => '2026',
            'starting_date' => '2026-01-01',
            'ending_date' => '2026-12-31',
            'active_status' => 1,
            'school_id' => $schoolId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('sm_general_settings')->insert([
            'school_id' => $schoolId,
            'school_name' => 'Lakeview Primary School',
            'site_title' => 'Lakeview Primary School',
            'email' => 'settings@lakeview.test',
            'system_domain' => 'lakeview.school.test',
            'active_status' => 1,
            'result_type' => 'mark',
            'curriculum' => '844',
            'session_id' => $yearId,
            'academic_id' => $yearId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Cache::forget('general_settings_'.$schoolId);

        return $schoolId;
    }

    private function makeStudent(int $schoolId, string $first = 'Amina', string $last = 'Otieno'): int
    {
        $yearId = (int) DB::table('sm_academic_years')->where('school_id', $schoolId)->value('id');
        $userId = DB::table('users')->insertGetId([
            'full_name' => $first.' '.$last,
            'username' => 'student-'.uniqid(),
            'email' => 'student-'.uniqid().'@example.test',
            'password' => bcrypt('password'),
            'role_id' => 2,
            'school_id' => $schoolId,
            'active_status' => 1,
            'access_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('sm_students')->insertGetId([
            'admission_no' => random_int(1000, 9999),
            'first_name' => $first,
            'last_name' => $last,
            'full_name' => $first.' '.$last,
            'mobile' => '0712345678',
            'user_id' => $userId,
            'role_id' => 2,
            'school_id' => $schoolId,
            'academic_id' => $yearId,
            'active_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeAdmin(int $schoolId): User
    {
        return User::factory()->create([
            'role_id' => 5,
            'school_id' => $schoolId,
            'active_status' => 1,
            'access_status' => 1,
        ]);
    }

    public function test_seeder_creates_pp1_to_grade_9_structure_and_learning_areas_per_school(): void
    {
        $schoolTwo = $this->createSchoolTwo();

        $this->seed(CbcStructureSeeder::class);

        $levels = SmCbcLevel::where('school_id', 1)->orderBy('sort_order')->get();
        $this->assertCount(11, $levels);
        $this->assertSame(['PP1', 'PP2', 'G1', 'G2', 'G3', 'G4', 'G5', 'G6', 'G7', 'G8', 'G9'], $levels->pluck('code')->all());
        $this->assertSame('PP1', $levels->first()->name);
        $this->assertSame('Grade 9', $levels->last()->name);
        $this->assertSame(2, $levels->where('education_level', 'pre_primary')->count());
        $this->assertSame(6, $levels->where('education_level', 'primary')->count());
        $this->assertSame(3, $levels->where('education_level', 'junior_school')->count());

        $areaCount = SmCbcLearningArea::where('school_id', 1)->where('level_id', $levels->first()->id)->count();
        $this->assertSame(5, $areaCount);
        $this->assertDatabaseHas('sm_cbc_learning_areas', [
            'school_id' => 1,
            'name' => 'Language Activities',
        ]);

        // School 2 has its own structure and areas.
        $this->assertCount(11, SmCbcLevel::where('school_id', $schoolTwo)->get());
        $grade9Two = SmCbcLevel::where('school_id', $schoolTwo)->where('code', 'G9')->firstOrFail();
        $this->assertTrue(SmCbcLearningArea::where('school_id', $schoolTwo)->where('level_id', $grade9Two->id)->where('name', 'Pre-Technical Studies')->exists());

        // Seeding again does not duplicate rows.
        $this->service()->seedStructure(1);
        $this->assertSame(11, SmCbcLevel::where('school_id', 1)->count());
        $this->assertSame(2 * 5 + 6 * 8 + 3 * 8, SmCbcLearningArea::where('school_id', 1)->count());
    }

    public function test_report_card_renders_with_school_name_student_and_competency_levels(): void
    {
        $this->service()->seedStructure(1);
        $this->service()->setCurriculum(1, 'cbc');

        $studentId = $this->makeStudent(1, 'Amina', 'Otieno');
        $grade3 = SmCbcLevel::where('school_id', 1)->where('code', 'G3')->firstOrFail();
        $math = SmCbcLearningArea::where('school_id', 1)->where('level_id', $grade3->id)->where('code', 'MATH')->firstOrFail();
        $english = SmCbcLearningArea::where('school_id', 1)->where('level_id', $grade3->id)->where('code', 'ENG')->firstOrFail();

        $this->service()->saveAssessment(1, $studentId, $grade3->id, $math->id, 'Term 1', 'EE', 'Excellent work', 'Numbers');
        $this->service()->saveAssessment(1, $studentId, $grade3->id, $english->id, 'Term 1', 'ME', 'Good reading');

        $admin = $this->makeAdmin(1);

        $response = $this->actingAs($admin)
            ->withSession(['role_id' => 5])
            ->get(route('cbc.report', $studentId));

        $response->assertOk();
        $response->assertSee('Test School');
        $response->assertSee('Competency-Based Curriculum (CBC)');
        $response->assertSee('Amina Otieno');
        $response->assertSee('Grade 3');
        $response->assertSee('Term 1');
        $response->assertSee('Mathematics');
        $response->assertSee('EE - Exceeding Expectation');
        $response->assertSee('ME - Meeting Expectation');
        $response->assertSee('BE = Below Expectation');
        $response->assertSee('Excellent work');
    }

    public function test_curriculum_setting_selects_cbc_or_844_per_school(): void
    {
        $schoolTwo = $this->createSchoolTwo();
        $studentId = $this->makeStudent(1);
        $admin = $this->makeAdmin(1);

        // Default is 8-4-4: CBC report is not shown yet.
        $this->assertSame('844', $this->service()->curriculumForSchool(1));
        $this->actingAs($admin)
            ->withSession(['role_id' => 5])
            ->get(route('cbc.report', $studentId))
            ->assertRedirect(route('cbc.settings'));

        // Switch this school to CBC and seed the structure.
        $this->actingAs($admin)
            ->withSession(['role_id' => 5])
            ->post(route('cbc.settings.save'), [
                'curriculum' => 'cbc',
                'seed_structure' => 1,
            ])
            ->assertRedirect(route('cbc.settings'));

        $this->assertSame('cbc', $this->service()->curriculumForSchool(1));
        $this->assertSame('844', $this->service()->curriculumForSchool($schoolTwo));
        $this->assertSame(11, SmCbcLevel::where('school_id', 1)->count());
        $this->assertSame(0, SmCbcLevel::where('school_id', $schoolTwo)->count());

        $this->actingAs($admin)
            ->withSession(['role_id' => 5])
            ->get(route('cbc.report', $studentId))
            ->assertOk();

        // School 2 keeps its own setting.
        $this->service()->setCurriculum($schoolTwo, 'cbc');
        $this->assertSame('cbc', $this->service()->curriculumForSchool($schoolTwo));
        $this->assertSame('cbc', $this->service()->curriculumForSchool(1));
    }

    public function test_other_school_data_and_report_are_isolated(): void
    {
        $schoolTwo = $this->createSchoolTwo();
        $this->service()->seedStructure(1);
        $this->service()->seedStructure($schoolTwo);
        $this->service()->setCurriculum(1, 'cbc');
        $this->service()->setCurriculum($schoolTwo, 'cbc');

        $studentOne = $this->makeStudent(1, 'Amina', 'Otieno');
        $studentTwo = $this->makeStudent($schoolTwo, 'Lakeview', 'Pupil');

        $levelOne = SmCbcLevel::where('school_id', 1)->where('code', 'G3')->firstOrFail();
        $areaOne = SmCbcLearningArea::where('school_id', 1)->where('level_id', $levelOne->id)->firstOrFail();

        $levelTwo = SmCbcLevel::where('school_id', $schoolTwo)->where('code', 'G3')->firstOrFail();
        $areaTwo = SmCbcLearningArea::where('school_id', $schoolTwo)->where('level_id', $levelTwo->id)->firstOrFail();

        $this->service()->saveAssessment($schoolTwo, $studentTwo, $levelTwo->id, $areaTwo->id, 'Term 1', 'AE', 'ONLY-SCHOOL-TWO');

        $adminOne = $this->makeAdmin(1);
        $adminTwo = $this->makeAdmin($schoolTwo);

        // School 1 settings page must not show school 2's ratings.
        $this->actingAs($adminOne)
            ->withSession(['role_id' => 5])
            ->get(route('cbc.settings'))
            ->assertOk()
            ->assertDontSee('ONLY-SCHOOL-TWO');

        // School 1 admin cannot save a rating for a school 2 student.
        $this->actingAs($adminOne)
            ->withSession(['role_id' => 5])
            ->post(route('cbc.assessment.save'), [
                'student_id' => $studentTwo,
                'level_id' => $levelOne->id,
                'learning_area_id' => $areaOne->id,
                'term' => 'Term 1',
                'rating' => 'EE',
            ])
            ->assertSessionHasErrors('cbc');

        $this->assertSame(1, SmCbcAssessment::where('school_id', $schoolTwo)->count());
        $this->assertSame(0, SmCbcAssessment::where('school_id', 1)->count());

        // School 1 admin cannot view a school 2 student's report.
        $this->actingAs($adminOne)
            ->withSession(['role_id' => 5])
            ->get(route('cbc.report', $studentTwo))
            ->assertNotFound();

        // School 2 admin on their own subdomain cannot view a school 1 student's report.
        $this->app->offsetUnset('school');
        config(['app.url' => 'http://school.test', 'app.short_url' => 'school.test']);

        $this->actingAs($adminTwo)
            ->withSession(['role_id' => 5])
            ->get('http://lakeview.school.test/cbc/report/'.$studentOne)
            ->assertNotFound();

        // School 1 admin cannot view school 2 report either.
        $this->app->offsetUnset('school');
        $this->actingAs($adminOne)
            ->withSession(['role_id' => 5])
            ->get('http://school.test/cbc/report/'.$studentTwo)
            ->assertNotFound();
    }

    public function test_non_admin_cannot_access_cbc_settings_or_save_ratings(): void
    {
        $teacher = User::factory()->create([
            'role_id' => 4,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);

        $this->actingAs($teacher)
            ->withSession(['role_id' => 4])
            ->get(route('cbc.settings'))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->withSession(['role_id' => 4])
            ->post(route('cbc.seed'))
            ->assertForbidden();
    }
}
