<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::connection()->getPdo()->exec('PRAGMA journal_mode=WAL;');
        }

        Cache::flush();
        // Some controllers call DB::beginTransaction() without a matching
        // commit/rollBack, leaving the connection in a transaction state.
        // Roll back any leftover to avoid nested-transaction errors.
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }

        \Illuminate\Support\Facades\Schema::disableForeignKeyConstraints();

        try {
            $this->mockProblematicServices();
        } finally {
            \Illuminate\Support\Facades\Schema::enableForeignKeyConstraints();
        }
    }



    protected function mockProblematicServices(): void
    {
        app()->singleton('permission', function () {
            return [];
        });
        app()->bind('school', function () {
            if (\Illuminate\Support\Facades\Schema::hasTable('sm_schools')) {
                $s = \App\Models\SmSchool::withoutGlobalScopes()->where('id', 1)->first();
                if ($s) return $s;
            }
            return (object) ['id' => 1, 'domain' => 'localhost', 'active_status' => 1, 'school_name' => 'Test'];
        });
        app()->instance(\SpondonIt\Service\Middleware\InstallationGuardMiddleware::class, new class {
            public function handle($request, $next) { return $next($request); }
        });

        if (\Illuminate\Support\Facades\Schema::hasTable('sm_schools')
            && ! DB::table('sm_schools')->where('id', 1)->exists()
        ) {
            DB::table('sm_schools')->insert([
                'id' => 1,
                'school_name' => 'Test School',
                'email' => 'test@example.com',
                'domain' => 'localhost',
                'active_status' => 1,
                'is_enabled' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $systemRoles = [
            1 => 'Super admin', 2 => 'Student', 3 => 'Parents', 4 => 'Teacher', 5 => 'Admin',
            6 => 'Accountant', 7 => 'Receptionist', 8 => 'Librarian', 9 => 'Driver', 10 => 'Super Admin',
        ];

        if (\Illuminate\Support\Facades\Schema::hasTable('roles')) {
            foreach ($systemRoles as $id => $name) {
                if (! DB::table('roles')->where('id', $id)->exists()) {
                    DB::table('roles')->insert([
                        'id' => $id, 'name' => $name, 'type' => 'System',
                        'active_status' => 1, 'school_id' => 1,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('infix_roles')) {
            foreach ($systemRoles as $id => $name) {
                if (! DB::table('infix_roles')->where('id', $id)->exists()) {
                    DB::table('infix_roles')->insert([
                        'id' => $id, 'name' => $name, 'type' => 'System',
                        'active_status' => 1, 'is_saas' => 0, 'school_id' => 1,
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('sm_general_settings')
            && ! DB::table('sm_general_settings')->where('school_id', 1)->exists()
        ) {
            $dateFormatId = null;
            if (\Illuminate\Support\Facades\Schema::hasTable('sm_date_formats')) {
                $fmt = DB::table('sm_date_formats')->first();
                $dateFormatId = $fmt ? $fmt->id : null;
            }
            DB::table('sm_general_settings')->insert([
                'school_id'      => 1,
                'school_name'    => 'Test School',
                'logo'           => 'public/uploads/settings/logo.png',
                'favicon'        => 'public/uploads/settings/favicon.png',
                'time_zone_id'   => null,
                'system_domain'  => 'localhost',
                'result_type'    => 'mark',
                'date_format_id' => $dateFormatId,
            ]);
        }
        Cache::forget('general_settings_1');

        // Ensure an academic year exists so getAcademicId() / global scopes
        // that filter by academic_id do not silently return null.
        if (\Illuminate\Support\Facades\Schema::hasTable('sm_academic_years')
            && ! DB::table('sm_academic_years')->where('school_id', 1)->exists()
        ) {
            DB::table('sm_academic_years')->insert([
                'year' => 2026, 'title' => '2026', 'school_id' => 1,
                'starting_date' => '2026-01-01', 'ending_date' => '2026-12-31',
            ]);
            $ayId = DB::getPdo()->lastInsertId();
            DB::table('sm_general_settings')->where('school_id', 1)->update(['session_id' => $ayId, 'academic_id' => $ayId]);
            Cache::forget('general_settings_1');
        }

        $this->seedReferenceData();
        $this->seedThemeAndPlugins();
    }

    /**
     * Seed small reference tables that many module/core tests assume exist
     * (language id 1, date format id 1, base group id 1). Without these,
     * rows such as sm_general_settings and sm_base_setups fail their FKs and
     * every test in the owning class errors during setUp.
     */
    private function seedReferenceData(): void
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('sm_languages')
            && ! DB::table('sm_languages')->where('id', 1)->exists()
        ) {
            DB::table('sm_languages')->insert([
                'id' => 1,
                'language_name' => 'English',
                'native' => 'English',
                'language_universal' => 'en',
                'active_status' => 1,
                'lang_id' => 1,
                'school_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('sm_date_formats')
            && ! DB::table('sm_date_formats')->where('id', 1)->exists()
        ) {
            DB::table('sm_date_formats')->insert([
                'id' => 1,
                'format' => 'd-m-Y',
                'normal_view' => 'DD-MM-YYYY',
                'active_status' => 1,
                'school_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('sm_base_groups')) {
            foreach ([1 => 'Gender', 2 => 'Religion', 3 => 'Blood Group'] as $id => $name) {
                if (! DB::table('sm_base_groups')->where('id', $id)->exists()) {
                    DB::table('sm_base_groups')->insert([
                        'id' => $id,
                        'name' => $name,
                        'active_status' => 1,
                        'school_id' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('users')
            && ! DB::table('users')->where('id', 1)->exists()
        ) {
            DB::table('users')->insert([
                'id' => 1,
                'full_name' => 'Test Admin',
                'username' => 'test-admin',
                'email' => 'test-admin@example.com',
                'password' => bcrypt('password'),
                'role_id' => 1,
                'school_id' => 1,
                'is_administrator' => 'yes',
                'active_status' => 1,
                'access_status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('sm_base_setups')) {
            foreach ([
                1 => 'Male',
                2 => 'Female',
                3 => 'Other',
            ] as $id => $name) {
                if (! DB::table('sm_base_setups')->where('id', $id)->exists()) {
                    DB::table('sm_base_setups')->insert([
                        'id' => $id,
                        'base_setup_name' => $name,
                        'active_status' => 1,
                        'base_group_id' => 1,
                        'school_id' => 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('sm_designations')
            && ! DB::table('sm_designations')->where('id', 1)->exists()
        ) {
            DB::table('sm_designations')->insert([
                'id' => 1,
                'title' => 'General',
                'active_status' => 1,
                'school_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('sm_human_departments')
            && ! DB::table('sm_human_departments')->where('id', 1)->exists()
        ) {
            DB::table('sm_human_departments')->insert([
                'id' => 1,
                'name' => 'General',
                'active_status' => 1,
                'school_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('sm_question_groups')
            && ! DB::table('sm_question_groups')->where('id', 1)->exists()
        ) {
            DB::table('sm_question_groups')->insert([
                'id' => 1,
                'title' => 'General',
                'active_status' => 1,
                'school_id' => 1,
                'academic_id' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function seedThemeAndPlugins(): void
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('plugins')
            && ! DB::table('plugins')->where('school_id', 1)->exists()
        ) {
            DB::table('plugins')->insert([
                ['name' => 'tawk', 'school_id' => 1, 'is_enable' => 0],
                ['name' => 'messenger', 'school_id' => 1, 'is_enable' => 0],
            ]);
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('themes')
            && \Illuminate\Support\Facades\Schema::hasTable('colors')
            && ! \App\Models\Theme::withoutGlobalScopes()->where('school_id', 1)->exists()
        ) {
            $theme = \App\Models\Theme::withoutGlobalScopes()->create([
                'title' => 'Default',
                'path_main_style' => 'style.css',
                'path_infix_style' => 'infix.css',
                'is_default' => true, 'is_system' => true, 'box_shadow' => true, 'school_id' => 1,
            ]);
            $colors = \App\Models\Color::all();
            $pivot = [];
            foreach ($colors as $color) {
                $pivot[] = ['theme_id' => $theme->id, 'color_id' => $color->id, 'value' => $color->default_value];
            }
            if ($pivot) {
                DB::table('color_theme')->insert($pivot);
            }
        }
    }

    public function actingAs($user, $guard = null)
    {
        session()->put('role_id', $user->role_id);
        return parent::actingAs($user, $guard);
    }
}
