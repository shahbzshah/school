<?php

namespace Tests\Feature;

use App\Http\Middleware\SubdomainMiddleware;
use App\Models\SmBankAccount;
use App\Models\SmSchool;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SaasMultiSchoolIsolationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'http://school.test', 'app.short_url' => 'school.test']);

        // The shared test case pre-binds 'school' to school 1. Remove it so
        // tenant resolution runs from the request host in these tests.
        $this->app->offsetUnset('school');
    }

    protected function tearDown(): void
    {
        foreach (['greenvalley', 'lakeview'] as $domain) {
            @unlink(storage_path('app/chat/'.$domain.'_settings.json'));
        }

        parent::tearDown();
    }

    private function createTenant(string $name, string $domain): SmSchool
    {
        $schoolId = DB::table('sm_schools')->insertGetId([
            'school_name' => $name,
            'email' => 'office@'.$domain.'.test',
            'domain' => $domain,
            'school_code' => strtoupper($domain),
            'active_status' => 1,
            'is_enabled' => 'yes',
            'starting_date' => now()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('sm_general_settings')->insert([
            'school_id' => $schoolId,
            'school_name' => $name,
            'site_title' => $name,
            'email' => 'settings@'.$domain.'.test',
            'system_domain' => $domain.'.school.test',
            'active_status' => 1,
            'result_type' => 'mark',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('sm_academic_years')->insert([
            'year' => '2026',
            'title' => '2026',
            'starting_date' => '2026-01-01',
            'ending_date' => '2026-12-31',
            'active_status' => 1,
            'school_id' => $schoolId,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ]);

        return SmSchool::findOrFail($schoolId);
    }

    public function test_saas_school_resolves_tenant_from_subdomain(): void
    {
        $tenant = $this->createTenant('Green Valley Academy', 'greenvalley');

        $request = Request::create('http://greenvalley.school.test/login', 'GET');
        $this->app->instance('request', $request);

        $resolved = SaasSchool();

        $this->assertSame($tenant->id, $resolved->id);
        $this->assertSame($tenant->id, app('school')->id);
    }

    public function test_main_domain_resolves_main_school(): void
    {
        $tenant = $this->createTenant('Green Valley Academy', 'greenvalley');

        $request = Request::create('http://school.test/login', 'GET');
        $this->app->instance('request', $request);

        $resolved = SaasSchool();

        $this->assertSame(1, $resolved->id);
        $this->assertNotSame($tenant->id, $resolved->id);
    }

    public function test_unknown_subdomain_is_rejected(): void
    {
        $this->createTenant('Green Valley Academy', 'greenvalley');

        $request = Request::create('http://unknown.school.test/login', 'GET');
        $this->app->instance('request', $request);

        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        SaasSchool();
    }

    public function test_login_rejects_user_from_another_school_on_tenant_subdomain(): void
    {
        $tenant = $this->createTenant('Green Valley Academy', 'greenvalley');

        $otherSchoolUser = User::factory()->create([
            'email' => 'other@school.test',
            'password' => Hash::make('secret1234'),
            'role_id' => 5,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);

        $response = $this->post('http://greenvalley.school.test/login', [
            'email' => $otherSchoolUser->email,
            'password' => 'secret1234',
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertNotSame($tenant->id, (int) $otherSchoolUser->school_id);
    }

    public function test_user_can_login_on_own_school_subdomain(): void
    {
        $tenant = $this->createTenant('Green Valley Academy', 'greenvalley');

        $ownUser = User::factory()->create([
            'email' => 'admin@greenvalley.test',
            'password' => Hash::make('secret1234'),
            'role_id' => 5,
            'school_id' => $tenant->id,
            'active_status' => 1,
            'access_status' => 1,
        ]);

        $response = $this->post('http://greenvalley.school.test/login', [
            'email' => $ownUser->email,
            'password' => 'secret1234',
        ]);

        $response->assertRedirect();
        $this->assertAuthenticatedAs($ownUser);
    }

    public function test_logged_in_user_cannot_access_another_school_subdomain(): void
    {
        $tenant = $this->createTenant('Green Valley Academy', 'greenvalley');

        $mainUser = User::factory()->create([
            'email' => 'main@school.test',
            'role_id' => 1,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);

        $response = $this->actingAs($mainUser)->get('http://greenvalley.school.test/dashboard');

        $response->assertForbidden();
        $this->assertGuest();
        $this->assertNotSame($tenant->id, 1);
    }

    public function test_super_admin_can_create_school_with_settings_year_and_admin(): void
    {
        $superAdmin = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);

        $response = $this->actingAs($superAdmin)
            ->withSession(['role_id' => 1])
            ->post(route('schools.store'), [
                'school_name' => 'Lakeview Primary School',
                'domain' => 'Lakeview',
                'email' => 'office@lakeview.test',
                'admin_name' => 'Lakeview Admin',
                'admin_email' => 'admin@lakeview.test',
                'admin_password' => 'secret1234',
                'admin_password_confirmation' => 'secret1234',
            ]);

        $response->assertRedirect(route('schools.index'));

        $school = DB::table('sm_schools')->where('domain', 'lakeview')->first();
        $this->assertNotNull($school);
        $this->assertSame('Lakeview Primary School', $school->school_name);
        $this->assertSame(1, (int) $school->active_status);

        $admin = DB::table('users')->where('email', 'admin@lakeview.test')->first();
        $this->assertNotNull($admin);
        $this->assertSame((int) $school->id, (int) $admin->school_id);
        $this->assertSame(5, (int) $admin->role_id);
        $this->assertTrue(Hash::check('secret1234', $admin->password));

        $settings = DB::table('sm_general_settings')->where('school_id', $school->id)->first();
        $this->assertNotNull($settings);
        $this->assertSame('Lakeview Primary School', $settings->site_title);
        $this->assertSame('lakeview.school.test', $settings->system_domain);

        $year = DB::table('sm_academic_years')->where('school_id', $school->id)->first();
        $this->assertNotNull($year);
        $this->assertSame((int) $year->id, (int) $settings->session_id);
        $this->assertSame((int) $year->id, (int) $settings->academic_id);
    }

    public function test_school_list_is_shown_to_platform_super_admin(): void
    {
        $superAdmin = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);

        $this->createTenant('Green Valley Academy', 'greenvalley');

        $response = $this->actingAs($superAdmin)
            ->withSession(['role_id' => 1])
            ->get(route('schools.index'));

        $response->assertOk();
        $response->assertSee('Green Valley Academy');
    }

    public function test_non_super_admin_cannot_manage_schools(): void
    {
        $schoolAdmin = User::factory()->create([
            'role_id' => 5,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);

        $response = $this->actingAs($schoolAdmin)
            ->withSession(['role_id' => 5])
            ->post(route('schools.store'), [
                'school_name' => 'No Access',
                'domain' => 'noaccess',
                'email' => 'office@noaccess.test',
                'admin_name' => 'No Access Admin',
                'admin_email' => 'admin@noaccess.test',
                'admin_password' => 'secret1234',
                'admin_password_confirmation' => 'secret1234',
            ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('sm_schools', ['domain' => 'noaccess']);
    }

    public function test_validation_rejects_duplicate_or_reserved_domain(): void
    {
        $this->createTenant('Green Valley Academy', 'greenvalley');

        $superAdmin = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);

        $payload = [
            'school_name' => 'Duplicate',
            'domain' => 'greenvalley',
            'email' => 'office@duplicate.test',
            'admin_name' => 'Dup Admin',
            'admin_email' => 'admin@duplicate.test',
            'admin_password' => 'secret1234',
            'admin_password_confirmation' => 'secret1234',
        ];

        $this->actingAs($superAdmin)
            ->withSession(['role_id' => 1])
            ->post(route('schools.store'), $payload)
            ->assertSessionHasErrors('domain');

        $payload['domain'] = 'www';
        $payload['email'] = 'office@www.test';
        $payload['admin_email'] = 'admin@www.test';

        $this->actingAs($superAdmin)
            ->withSession(['role_id' => 1])
            ->post(route('schools.store'), $payload)
            ->assertSessionHasErrors('domain');

        $this->assertDatabaseMissing('sm_schools', ['domain' => 'www']);
    }

    public function test_super_admin_can_toggle_tenant_but_not_main_school(): void
    {
        $tenant = $this->createTenant('Green Valley Academy', 'greenvalley');

        $superAdmin = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);

        $this->actingAs($superAdmin)
            ->withSession(['role_id' => 1])
            ->post(route('schools.toggle', $tenant->id))
            ->assertRedirect(route('schools.index'));

        $this->assertDatabaseHas('sm_schools', [
            'id' => $tenant->id,
            'active_status' => 0,
            'is_enabled' => 'no',
        ]);

        $this->actingAs($superAdmin)
            ->withSession(['role_id' => 1])
            ->post(route('schools.toggle', 1))
            ->assertRedirect(route('schools.index'));

        $this->assertDatabaseHas('sm_schools', [
            'id' => 1,
            'active_status' => 1,
        ]);
    }

    public function test_school_scope_hides_other_tenant_rows(): void
    {
        $tenant = $this->createTenant('Green Valley Academy', 'greenvalley');
        $yearId = DB::table('sm_academic_years')->where('school_id', $tenant->id)->value('id');
        $mainYearId = DB::table('sm_academic_years')->where('school_id', 1)->value('id');

        DB::table('sm_bank_accounts')->insert([
            [
                'bank_name' => 'Main School Bank',
                'account_name' => 'Main',
                'account_number' => '001',
                'opening_balance' => 0,
                'current_balance' => 100,
                'active_status' => 1,
                'school_id' => 1,
                'academic_id' => $mainYearId,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'bank_name' => 'Tenant Bank',
                'account_name' => 'Green Valley',
                'account_number' => '002',
                'opening_balance' => 0,
                'current_balance' => 500,
                'active_status' => 1,
                'school_id' => $tenant->id,
                'academic_id' => $yearId,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $tenantUser = User::factory()->create([
            'role_id' => 5,
            'school_id' => $tenant->id,
            'active_status' => 1,
            'access_status' => 1,
        ]);

        $this->actingAs($tenantUser);
        $this->app->instance('school', $tenant);

        $rows = SmBankAccount::all();

        $this->assertCount(1, $rows);
        $this->assertSame('Tenant Bank', $rows->first()->bank_name);
        $this->assertSame($tenant->id, (int) $rows->first()->school_id);
    }
}
