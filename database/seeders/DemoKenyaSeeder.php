<?php

namespace Database\Seeders;

use App\Models\SmSchool;
use App\Services\Cbc\CbcService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoKenyaSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $password = Hash::make('DemoPass#2026');

        $school = SmSchool::withoutGlobalScopes()->where('domain', 'demo')->first();
        if (! $school) {
            $school = SmSchool::withoutGlobalScopes()->create([
                'school_name' => 'Megah Demo School',
                'email' => 'demo@megahschool.test',
                'domain' => 'demo',
                'school_code' => 'MEGAH-DEMO',
                'phone' => '0700000000',
                'address' => 'Nairobi, Kenya',
                'starting_date' => '2026-01-01',
                'ending_date' => '2026-12-31',
                'active_status' => 1,
                'is_enabled' => 'yes',
            ]);
        } else {
            DB::table('sm_schools')->where('id', $school->id)->update([
                'school_name' => 'Megah Demo School',
                'email' => 'demo@megahschool.test',
                'active_status' => 1,
                'is_enabled' => 'yes',
                'updated_at' => $now,
            ]);
        }
        $schoolId = (int) $school->id;

        $year = DB::table('sm_academic_years')->where('school_id', $schoolId)->where('year', '2026')->first();
        if (! $year) {
            $yearId = DB::table('sm_academic_years')->insertGetId([
                'year' => '2026',
                'title' => 'Jan-Dec',
                'starting_date' => '2026-01-01',
                'ending_date' => '2026-12-31',
                'active_status' => 1,
                'school_id' => $schoolId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } else {
            $yearId = (int) $year->id;
        }

        $sessionId = DB::table('sm_sessions')->where('school_id', $schoolId)->value('id');
        if (! $sessionId) {
            $sessionId = DB::table('sm_sessions')->insertGetId([
                'session' => '2026',
                'active_status' => 1,
                'school_id' => $schoolId,
                'created_by' => 1,
                'updated_by' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $settings = DB::table('sm_general_settings')->where('school_id', $schoolId)->first();
        if (! $settings) {
            $template = (array) DB::table('sm_general_settings')->where('school_id', 1)->first();
            unset($template['id']);
            $template = array_merge($template, [
                'school_id' => $schoolId,
                'school_name' => 'Megah Demo School',
                'site_title' => 'Megah Demo School',
                'email' => 'demo@megahschool.test',
                'phone' => '0700000000',
                'address' => 'Nairobi, Kenya',
                'system_domain' => 'demo.localhost',
                'currency' => 'KES',
                'currency_symbol' => 'KES',
                'currency_code' => 'KES',
                'logo' => 'public/uploads/settings/logo.png',
                'favicon' => 'public/uploads/settings/favicon.ico',
                'copyright_text' => 'Copyright © 2026 Megah School. All rights reserved.',
                'curriculum' => 'cbc',
                'session_id' => $yearId,
                'academic_id' => $yearId,
                'un_academic_id' => 1,
                'active_status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('sm_general_settings')->insert($template);
        } else {
            DB::table('sm_general_settings')->where('school_id', $schoolId)->update([
                'school_name' => 'Megah Demo School',
                'site_title' => 'Megah Demo School',
                'currency' => 'KES',
                'currency_symbol' => 'KES',
                'currency_code' => 'KES',
                'logo' => 'public/uploads/settings/logo.png',
                'favicon' => 'public/uploads/settings/favicon.ico',
                'copyright_text' => 'Copyright © 2026 Megah School. All rights reserved.',
                'curriculum' => 'cbc',
                'session_id' => $yearId,
                'academic_id' => $yearId,
                'updated_at' => $now,
            ]);
        }
        Cache::forget('general_settings_'.$schoolId);

        $classId = DB::table('sm_classes')->where('school_id', $schoolId)->where('class_name', 'Grade 4')->value('id');
        if (! $classId) {
            $classId = DB::table('sm_classes')->insertGetId([
                'class_name' => 'Grade 4',
                'pass_mark' => 40,
                'active_status' => 1,
                'school_id' => $schoolId,
                'academic_id' => $yearId,
                'created_by' => 1,
                'updated_by' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $sectionId = DB::table('sm_sections')->where('school_id', $schoolId)->where('section_name', 'A')->value('id');
        if (! $sectionId) {
            $sectionId = DB::table('sm_sections')->insertGetId([
                'parent_id' => 0,
                'section_name' => 'A',
                'active_status' => 1,
                'school_id' => $schoolId,
                'un_academic_id' => 1,
                'academic_id' => $yearId,
                'created_by' => 1,
                'updated_by' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Demo school admin (role 5, uses assigned permissions).
        $adminUserId = DB::table('users')->where('email', 'admin@demo.megahschool.test')->value('id');
        if (! $adminUserId) {
            $adminUserId = DB::table('users')->insertGetId([
                'full_name' => 'Demo School Admin',
                'username' => 'demo-admin',
                'email' => 'admin@demo.megahschool.test',
                'password' => $password,
                'usertype' => 'Admin',
                'active_status' => 1,
                'access_status' => 1,
                'school_id' => $schoolId,
                'role_id' => 5,
                'is_administrator' => 'no',
                'is_registered' => 1,
                'selected_session' => $yearId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Demo parent.
        $parentUserId = DB::table('users')->where('email', 'parent@demo.megahschool.test')->value('id');
        if (! $parentUserId) {
            $parentUserId = DB::table('users')->insertGetId([
                'full_name' => 'James Mwangi',
                'username' => 'demo-parent',
                'phone_number' => '254708374149',
                'email' => 'parent@demo.megahschool.test',
                'password' => $password,
                'usertype' => 'Parent',
                'active_status' => 1,
                'access_status' => 1,
                'school_id' => $schoolId,
                'role_id' => 3,
                'is_registered' => 1,
                'selected_session' => $yearId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $parentId = DB::table('sm_parents')->where('school_id', $schoolId)->where('guardians_email', 'parent@demo.megahschool.test')->value('id');
        if (! $parentId) {
            $parentId = DB::table('sm_parents')->insertGetId([
                'fathers_name' => 'James Mwangi',
                'fathers_mobile' => '254708374149',
                'mothers_name' => 'Grace Mwangi',
                'mothers_mobile' => '254708374150',
                'guardians_name' => 'James Mwangi',
                'guardians_mobile' => '254708374149',
                'guardians_email' => 'parent@demo.megahschool.test',
                'guardians_relation' => 'Father',
                'guardians_address' => 'Nairobi, Kenya',
                'is_guardian' => 1,
                'active_status' => 1,
                'user_id' => $parentUserId,
                'school_id' => $schoolId,
                'academic_id' => $yearId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Demo student.
        $studentUserId = DB::table('users')->where('email', 'student@demo.megahschool.test')->value('id');
        if (! $studentUserId) {
            $studentUserId = DB::table('users')->insertGetId([
                'full_name' => 'Amina Mwangi',
                'username' => 'demo-student',
                'email' => 'student@demo.megahschool.test',
                'password' => $password,
                'usertype' => 'Student',
                'active_status' => 1,
                'access_status' => 1,
                'school_id' => $schoolId,
                'role_id' => 2,
                'is_registered' => 1,
                'selected_session' => $yearId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $studentId = DB::table('sm_students')->where('school_id', $schoolId)->where('admission_no', 1001)->value('id');
        if (! $studentId) {
            $studentId = DB::table('sm_students')->insertGetId([
                'admission_no' => 1001,
                'roll_no' => 1,
                'first_name' => 'Amina',
                'last_name' => 'Mwangi',
                'full_name' => 'Amina Mwangi',
                'date_of_birth' => '2016-05-10',
                'email' => 'student@demo.megahschool.test',
                'mobile' => '254708374149',
                'admission_date' => '2026-01-05',
                'gender_id' => 1,
                'class_id' => $classId,
                'section_id' => $sectionId,
                'session_id' => $sessionId,
                'parent_id' => $parentId,
                'user_id' => $studentUserId,
                'role_id' => 2,
                'school_id' => $schoolId,
                'academic_id' => $yearId,
                'active_status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // KES 1 fee invoice plus a pending fee transaction for M-Pesa sandbox.
        $feeTypeId = DB::table('fm_fees_types')->where('school_id', $schoolId)->where('name', 'Tuition Fee')->value('id');
        if (! $feeTypeId) {
            $feeTypeId = DB::table('fm_fees_types')->insertGetId([
                'name' => 'Tuition Fee',
                'description' => 'Demo KES 1 M-Pesa sandbox test fee',
                'fees_group_id' => 1,
                'type' => 'fees',
                'school_id' => $schoolId,
                'academic_id' => $yearId,
                'created_by' => 1,
                'updated_by' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $invoiceId = DB::table('fm_fees_invoices')->where('school_id', $schoolId)->where('invoice_id', 'DEMO-KES1-001')->value('id');
        if (! $invoiceId) {
            $invoiceId = DB::table('fm_fees_invoices')->insertGetId([
                'invoice_id' => 'DEMO-KES1-001',
                'student_id' => $studentId,
                'class_id' => $classId,
                'create_date' => $now->toDateString(),
                'due_date' => $now->copy()->addDays(14)->toDateString(),
                'payment_status' => 'unpaid',
                'payment_method' => 'M-Pesa',
                'type' => 'fees',
                'school_id' => $schoolId,
                'academic_id' => $yearId,
                'active_status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $hasChild = DB::table('fm_fees_invoice_chields')->where('fees_invoice_id', $invoiceId)->exists();
        if (! $hasChild) {
            DB::table('fm_fees_invoice_chields')->insert([
                'fees_invoice_id' => $invoiceId,
                'fees_type' => $feeTypeId,
                'amount' => 1,
                'weaver' => 0,
                'fine' => 0,
                'sub_total' => 1,
                'paid_amount' => 0,
                'service_charge' => 0,
                'due_amount' => 1,
                'note' => 'KES 1 M-Pesa sandbox test',
                'school_id' => $schoolId,
                'academic_id' => $yearId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $transactionId = DB::table('fm_fees_transactions')->where('school_id', $schoolId)->where('fees_invoice_id', $invoiceId)->value('id');
        if (! $transactionId) {
            $transactionId = DB::table('fm_fees_transactions')->insertGetId([
                'invoice_number' => 'DEMO-MPESA-001',
                'student_id' => $studentId,
                'user_id' => $studentUserId,
                'payment_method' => 'M-Pesa',
                'paid_status' => 'pending',
                'fees_invoice_id' => $invoiceId,
                'payment_note' => 'KES 1 M-Pesa sandbox test',
                'school_id' => $schoolId,
                'academic_id' => $yearId,
                'active_status' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('fm_fees_transaction_chields')->insert([
                'fees_type' => (string) $feeTypeId,
                'paid_amount' => 1,
                'fees_transaction_id' => $transactionId,
                'school_id' => $schoolId,
                'academic_id' => $yearId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // CBC structure and sample ratings (EE/ME/AE/BE) for the report card screenshot.
        $cbc = app(CbcService::class);
        $cbc->setCurriculum($schoolId, 'cbc');
        $cbc->seedStructure($schoolId);

        $level = \App\Models\SmCbcLevel::where('school_id', $schoolId)->where('code', 'G4')->first();
        if ($level) {
            $areas = \App\Models\SmCbcLearningArea::where('school_id', $schoolId)
                ->where('level_id', $level->id)
                ->orderBy('id')
                ->limit(4)
                ->get();

            $samples = [
                ['EE', 'Numbers', 'Counts, orders and works with numbers up to 10,000 with confidence.'],
                ['ME', 'Reading', 'Reads grade-level texts fluently and answers questions correctly.'],
                ['AE', 'Writing', 'Writes short paragraphs with some help from the teacher.'],
                ['BE', 'Science', 'Needs extra practice with observing and recording simple experiments.'],
            ];

            foreach ($areas->values() as $index => $area) {
                [$rating, $strand, $comment] = $samples[$index % count($samples)];
                $cbc->saveAssessment($schoolId, $studentId, $level->id, $area->id, 'Term 1 2026', $rating, $comment, $strand, $now->toDateString());
            }
        }

        $this->command?->info('Demo school ready: school_id='.$schoolId.' admin=admin@demo.megahschool.test parent=parent@demo.megahschool.test student=student@demo.megahschool.test student_id='.$studentId.' invoice=DEMO-KES1-001 invoice_id='.$invoiceId.' transaction_id='.$transactionId.' amount=KES 1');
    }
}
