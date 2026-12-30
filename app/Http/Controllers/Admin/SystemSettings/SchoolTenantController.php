<?php

namespace App\Http\Controllers\Admin\SystemSettings;

use App\Http\Controllers\Controller;
use App\Models\SmSchool;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Minimal SaaS tenant management: provision a school (tenant), its settings,
 * first academic year and school admin account. Platform super admin only.
 */
class SchoolTenantController extends Controller
{
    private function authorizePlatformAdmin(): void
    {
        $user = Auth::user();
        abort_unless(
            $user && (int) $user->role_id === 1 && (int) $user->school_id === 1,
            403,
            'Only the platform super admin can manage schools.'
        );
    }

    public function index()
    {
        $this->authorizePlatformAdmin();

        $schools = SmSchool::orderBy('id')->get();

        return view('backEnd.systemSettings.schools', compact('schools'));
    }

    public function store(Request $request)
    {
        $this->authorizePlatformAdmin();

        $request->merge([
            'domain' => Str::lower(trim((string) $request->input('domain'))),
            'admin_email' => Str::lower(trim((string) $request->input('admin_email'))),
        ]);

        $data = $request->validate([
            'school_name' => ['required', 'string', 'max:200'],
            'domain' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]([a-z0-9-]*[a-z0-9])?$/', 'not_in:www,admin,api', 'unique:sm_schools,domain'],
            'email' => ['required', 'email', 'max:200', 'unique:sm_schools,email'],
            'admin_name' => ['required', 'string', 'max:200'],
            'admin_email' => ['required', 'email', 'max:200', 'unique:users,email'],
            'admin_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        DB::transaction(function () use ($data): void {
            $baseHost = preg_replace('/:\d+$/', '', preg_replace('#^https?://#', '', rtrim((string) config('app.url', 'http://localhost'), '/')));

            $school = SmSchool::create([
                'school_name' => $data['school_name'],
                'email' => $data['email'],
                'domain' => $data['domain'],
                'school_code' => strtoupper(Str::slug($data['domain'], '')),
                'plan_type' => 'free',
                'starting_date' => now()->toDateString(),
                'active_status' => 1,
                'is_enabled' => 'yes',
            ]);

            $this->createSettings($school, $data, $baseHost);
            $academicYearId = $this->createAcademicYear($school);

            DB::table('sm_general_settings')
                ->where('school_id', $school->id)
                ->update(['session_id' => $academicYearId, 'academic_id' => $academicYearId]);

            $username = Str::slug(Str::before($data['admin_email'], '@'), '.');
            if (DB::table('users')->where('username', $username)->exists()) {
                $username .= '-'.$school->id;
            }

            DB::table('users')->insert([
                'full_name' => $data['admin_name'],
                'username' => $username,
                'email' => $data['admin_email'],
                'password' => Hash::make($data['admin_password']),
                'usertype' => 'Admin',
                'role_id' => 5,
                'school_id' => $school->id,
                'active_status' => 1,
                'access_status' => 1,
                'is_administrator' => 'no',
                'is_registered' => 1,
                'selected_session' => $academicYearId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });

        return redirect()->route('schools.index')->with('success', 'School created.');
    }

    public function toggle($id)
    {
        $this->authorizePlatformAdmin();

        $school = SmSchool::findOrFail($id);

        if ((int) $school->id === 1) {
            return redirect()->route('schools.index')->with('error', 'The main school cannot be disabled.');
        }

        $school->active_status = $school->active_status ? 0 : 1;
        $school->is_enabled = $school->active_status ? 'yes' : 'no';
        $school->save();

        return redirect()->route('schools.index')->with('success', 'School status updated.');
    }

    private function createSettings(SmSchool $school, array $data, string $baseHost): void
    {
        $source = DB::table('sm_general_settings')->where('school_id', 1)->first();
        $now = now();

        if ($source) {
            $settings = (array) $source;
            unset($settings['id']);
            $settings['school_id'] = $school->id;
            $settings['school_name'] = $data['school_name'];
            $settings['site_title'] = $data['school_name'];
            $settings['email'] = $data['admin_email'];
            $settings['system_domain'] = $data['domain'].'.'.$baseHost;
            $settings['active_status'] = 1;
            $settings['fcm_key'] = null;
            $settings['system_purchase_code'] = null;
            $settings['updated_at'] = $now;
            DB::table('sm_general_settings')->insert($settings);

            return;
        }

        DB::table('sm_general_settings')->insert([
            'school_id' => $school->id,
            'school_name' => $data['school_name'],
            'site_title' => $data['school_name'],
            'email' => $data['admin_email'],
            'system_domain' => $data['domain'].'.'.$baseHost,
            'active_status' => 1,
            'result_type' => 'mark',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function createAcademicYear(SmSchool $school): int
    {
        $year = (int) date('Y');

        return (int) DB::table('sm_academic_years')->insertGetId([
            'year' => (string) $year,
            'title' => (string) $year,
            'starting_date' => $year.'-01-01',
            'ending_date' => $year.'-12-31',
            'active_status' => 1,
            'school_id' => $school->id,
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
            'created_by' => 1,
            'updated_by' => 1,
        ]);
    }
}
