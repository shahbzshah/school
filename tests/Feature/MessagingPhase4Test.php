<?php

namespace Tests\Feature;

use App\Models\SmMessageLog;
use App\Models\SmMessageOptOut;
use App\Models\SmMessageSetting;
use App\Models\SmMessageTemplate;
use App\Models\SmSchool;
use App\Models\SmStudent;
use App\Services\Messaging\MessageService;
use App\Services\Messaging\Transports\SmsTransport;
use App\Services\Messaging\Transports\WhatsAppTransport;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FakeSmsTransport extends SmsTransport
{
    public array $sent = [];

    public int $failures = 0;

    public function send(SmMessageLog $log): array
    {
        if ($this->failures > 0) {
            $this->failures--;

            return ['ok' => false, 'retryable' => true, 'error' => 'Fake gateway down'];
        }

        $this->sent[] = [
            'to' => $log->recipient_phone,
            'message' => $log->message,
            'school_id' => $log->school_id,
        ];

        return ['ok' => true, 'id' => 'SMS-'.count($this->sent), 'retryable' => false];
    }
}

class FakeWhatsAppTransport extends WhatsAppTransport
{
    public array $sent = [];

    public function webhookForSchool(int $schoolId): ?string
    {
        return null;
    }

    public function send(SmMessageLog $log): array
    {
        $this->sent[] = ['to' => $log->recipient_phone, 'message' => $log->message, 'school_id' => $log->school_id];

        return ['ok' => true, 'id' => 'WA-'.count($this->sent), 'retryable' => false];
    }
}

class MessagingPhase4Test extends TestCase
{
    use RefreshDatabase;

    private FakeSmsTransport $sms;

    private FakeWhatsAppTransport $whatsapp;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'messaging.whatsapp_webhook' => null,
            'mpesa.whatsapp_webhook' => null,
        ]);

        $this->sms = new FakeSmsTransport();
        $this->whatsapp = new FakeWhatsAppTransport();
        $this->app->instance(SmsTransport::class, $this->sms);
        $this->app->instance(WhatsAppTransport::class, $this->whatsapp);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        date_default_timezone_set('UTC');
        foreach (['lakeview'] as $domain) {
            @unlink(storage_path('app/chat/'.$domain.'_settings.json'));
        }

        parent::tearDown();
    }

    private function service(): MessageService
    {
        return app(MessageService::class);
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
            'session_id' => $yearId,
            'academic_id' => $yearId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Cache::forget('general_settings_'.$schoolId);

        return $schoolId;
    }

    private function makeStudent(int $schoolId, string $mobile = '0712345678'): int
    {
        $yearId = (int) DB::table('sm_academic_years')->where('school_id', $schoolId)->value('id');
        $userId = DB::table('users')->insertGetId([
            'full_name' => 'Amina Otieno',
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
            'first_name' => 'Amina',
            'last_name' => 'Otieno',
            'full_name' => 'Amina Otieno',
            'mobile' => $mobile,
            'user_id' => $userId,
            'role_id' => 2,
            'school_id' => $schoolId,
            'academic_id' => $yearId,
            'active_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_default_templates_render_with_school_name_for_all_message_types(): void
    {
        $schoolTwo = $this->createSchoolTwo();

        $keys = ['fee_reminder', 'receipt', 'absent_alert', 'report_ready', 'term_opening'];
        foreach ($keys as $key) {
            $log = $this->service()->sendTemplate($schoolTwo, $key, 'sms', '0712345678', [
                'student_name' => 'Amina Otieno',
                'balance' => '1500.00',
                'amount' => '1500.00',
                'receipt' => 'QGH123',
                'admission_no' => '1024',
                'due_date' => '2027-01-10',
                'date' => '2026-12-30',
                'term' => 'Term 1',
                'report' => 'Report attached.',
                'note' => 'Welcome back.',
            ]);

            $this->assertSame('sent', $log->status, 'Template '.$key.' should send');
            $this->assertStringContainsString('Lakeview Primary School', $log->message);
        }

        $schoolOneLog = $this->service()->sendTemplate(1, 'receipt', 'sms', '0712345678', [
            'student_name' => 'Amina Otieno',
            'receipt' => 'QGH999',
            'amount' => '500.00',
            'admission_no' => '1024',
            'balance' => '0.00',
        ]);
        $this->assertStringContainsString('Test School', $schoolOneLog->message);
        $this->assertStringNotContainsString('Lakeview Primary School', $schoolOneLog->message);
        $this->assertCount(6, $this->sms->sent);
    }

    public function test_opt_out_blocks_messages_for_that_school_only(): void
    {
        $schoolTwo = $this->createSchoolTwo();
        $this->service()->optOut(1, '0712345678', 'sms', 'Parent request');

        $this->assertSame('254712345678', DB::table('sm_message_optouts')->where('school_id', 1)->value('phone'));

        $blocked = $this->service()->sendTemplate(1, 'fee_reminder', 'sms', '+254712345678', ['student_name' => 'Amina']);
        $this->assertSame('blocked', $blocked->status);
        $this->assertSame('opt_out', $blocked->block_reason);
        $this->assertCount(0, $this->sms->sent);

        $sent = $this->service()->sendTemplate($schoolTwo, 'fee_reminder', 'sms', '0712345678', ['student_name' => 'Amina']);
        $this->assertSame('sent', $sent->status);
        $this->assertCount(1, $this->sms->sent);
        $this->assertSame($schoolTwo, (int) $this->sms->sent[0]['school_id']);
    }

    public function test_duplicate_fee_reminder_same_day_is_blocked_but_next_day_allowed(): void
    {
        Carbon::setTestNow('2026-12-30 10:00:00');

        $first = $this->service()->feeReminder(1, '0712345678', ['student_name' => 'Amina', 'balance' => '1500.00', 'due_date' => '2027-01-10'], 55, 'Amina');
        $second = $this->service()->feeReminder(1, '0712345678', ['student_name' => 'Amina', 'balance' => '1500.00', 'due_date' => '2027-01-10'], 55, 'Amina');

        $this->assertCount(1, $first);
        $this->assertSame('sent', $first[0]->status);
        $this->assertSame($first[0]->id, $second[0]->id);
        $this->assertCount(1, $this->sms->sent);
        $this->assertSame(1, SmMessageLog::where('school_id', 1)->where('template_key', 'fee_reminder')->count());

        Carbon::setTestNow('2026-12-31 09:00:00');
        $third = $this->service()->feeReminder(1, '0712345678', ['student_name' => 'Amina', 'balance' => '1500.00', 'due_date' => '2027-01-10'], 55, 'Amina');

        $this->assertSame('sent', $third[0]->status);
        $this->assertCount(2, $this->sms->sent);
        $this->assertSame(2, SmMessageLog::where('school_id', 1)->where('template_key', 'fee_reminder')->count());
    }

    public function test_other_school_templates_logs_and_optouts_are_isolated(): void
    {
        $this->app->offsetUnset('school');
        $schoolTwo = $this->createSchoolTwo();

        SmMessageTemplate::create([
            'school_id' => $schoolTwo,
            'template_key' => 'fee_reminder',
            'channel' => 'sms',
            'subject' => 'Fee reminder',
            'body' => 'Lakeview custom [student_name] balance KES [balance] - [school_name]',
            'active_status' => 1,
        ]);

        $logTwo = $this->service()->sendTemplate($schoolTwo, 'fee_reminder', 'sms', '0700000002', ['student_name' => 'Amina', 'balance' => '900.00']);
        $logOne = $this->service()->sendTemplate(1, 'fee_reminder', 'sms', '0700000001', ['student_name' => 'Amina', 'balance' => '900.00']);

        $this->assertStringContainsString('Lakeview custom', $logTwo->message);
        $this->assertStringContainsString('Lakeview Primary School', $logTwo->message);
        $this->assertStringStartsWith('Dear parent', $logOne->message);
        $this->assertStringContainsString('Test School', $logOne->message);
        $this->assertStringNotContainsString('Lakeview custom', $logOne->message);

        $this->assertSame(1, SmMessageLog::where('school_id', 1)->count());
        $this->assertSame(1, SmMessageLog::where('school_id', $schoolTwo)->count());

        // School 1 opt-out cannot be removed by school 2 admin.
        $optout = $this->service()->optOut(1, '0700000001', 'all', 'Parent request');
        $schoolTwoAdmin = User::factory()->create([
            'role_id' => 5,
            'school_id' => $schoolTwo,
            'active_status' => 1,
            'access_status' => 1,
        ]);

        config(['app.url' => 'http://school.test', 'app.short_url' => 'school.test']);
        $this->actingAs($schoolTwoAdmin)
            ->withSession(['role_id' => 5])
            ->post('http://lakeview.school.test/messaging/opt-out/'.$optout->id.'/remove')
            ->assertRedirect();

        $this->assertDatabaseHas('sm_message_optouts', ['id' => $optout->id, 'school_id' => 1]);

        // School 2 settings page shows school 2 log only.
        $response = $this->actingAs($schoolTwoAdmin)
            ->withSession(['role_id' => 5])
            ->get('http://lakeview.school.test/messaging-settings');

        $response->assertOk();
        $response->assertSee('254700000002');
        $response->assertDontSee('254700000001');
    }

    public function test_rate_limit_queues_excess_messages_and_queue_command_sends_them(): void
    {
        $settings = $this->service()->settingsForSchool(1);
        $settings->rate_limit_per_minute = 1;
        $settings->save();

        $first = $this->service()->sendTemplate(1, 'term_opening', 'sms', '0712345678', ['term' => 'Term 1', 'date' => '2027-01-05']);
        $second = $this->service()->sendTemplate(1, 'term_opening', 'sms', '0712000000', ['term' => 'Term 1', 'date' => '2027-01-05']);

        $this->assertSame('sent', $first->status);
        $this->assertSame('queued', $second->status);
        $this->assertNotNull($second->next_retry_at);
        $this->assertCount(1, $this->sms->sent);

        Carbon::setTestNow(now()->addMinutes(2));
        $this->artisan('messages:process')->assertSuccessful();

        $this->assertSame('sent', $second->fresh()->status);
        $this->assertCount(2, $this->sms->sent);
    }

    public function test_failed_send_is_retried_from_queue(): void
    {
        $this->sms->failures = 1;

        $logs = $this->service()->receipt(1, '0712345678', [
            'receipt' => 'QGH555',
            'amount' => '1500.00',
            'student_name' => 'Amina',
            'admission_no' => '1024',
            'balance' => '0.00',
        ]);

        $log = $logs[0];
        $this->assertSame('failed', $log->status);
        $this->assertSame(1, $log->attempts);
        $this->assertNotNull($log->next_retry_at);
        $this->assertCount(0, $this->sms->sent);

        Carbon::setTestNow(now()->addMinutes(2));
        $processed = $this->service()->processDue(1);

        $this->assertSame(1, $processed);
        $log->refresh();
        $this->assertSame('sent', $log->status);
        $this->assertSame(2, $log->attempts);
        $this->assertNotNull($log->sent_at);
        $this->assertCount(1, $this->sms->sent);
    }

    public function test_cost_cap_blocks_new_messages_per_school(): void
    {
        $schoolTwo = $this->createSchoolTwo();
        $settings = $this->service()->settingsForSchool(1);
        $settings->sms_cost = 0.80;
        $settings->monthly_cost_cap = 1.00;
        $settings->monthly_message_cap = 1000;
        $settings->save();

        $first = $this->service()->sendTemplate(1, 'absent_alert', 'sms', '0712345678', ['student_name' => 'Amina', 'date' => '2026-12-30']);
        $second = $this->service()->sendTemplate(1, 'report_ready', 'sms', '0712000000', ['student_name' => 'Amina', 'term' => 'Term 3', 'report' => 'Ready']);

        $this->assertSame('sent', $first->status);
        $this->assertSame('blocked', $second->status);
        $this->assertSame('cost_cap', $second->block_reason);
        $this->assertCount(1, $this->sms->sent);

        // School 2 has its own cap and is not blocked by school 1's spend.
        $other = $this->service()->sendTemplate($schoolTwo, 'report_ready', 'sms', '0712345678', ['student_name' => 'Amina', 'term' => 'Term 3', 'report' => 'Ready']);
        $this->assertSame('sent', $other->status);
    }

    public function test_admin_can_save_templates_and_school_name_is_required(): void
    {
        $admin = User::factory()->create([
            'role_id' => 5,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);

        $this->actingAs($admin)
            ->withSession(['role_id' => 5])
            ->get(route('messaging.settings'))
            ->assertOk()
            ->assertSee('Messaging settings');

        $response = $this->actingAs($admin)
            ->withSession(['role_id' => 5])
            ->post(route('messaging.settings.save'), [
                'sms_enabled' => 1,
                'sms_cost' => 0.80,
                'whatsapp_cost' => 0.50,
                'monthly_message_cap' => 500,
                'monthly_cost_cap' => 2000,
                'rate_limit_per_minute' => 30,
                'templates' => [
                    'fee_reminder' => [
                        'sms' => 'Custom [student_name] pays [balance] - [school_name]',
                        'whatsapp' => 'Custom [student_name] pays [balance] - [school_name]',
                    ],
                ],
            ]);

        $response->assertRedirect(route('messaging.settings'));
        $this->assertDatabaseHas('sm_message_templates', [
            'school_id' => 1,
            'template_key' => 'fee_reminder',
            'channel' => 'sms',
            'body' => 'Custom [student_name] pays [balance] - [school_name]',
        ]);

        $bad = $this->actingAs($admin)
            ->withSession(['role_id' => 5])
            ->post(route('messaging.settings.save'), [
                'sms_enabled' => 1,
                'sms_cost' => 0.80,
                'whatsapp_cost' => 0.50,
                'monthly_message_cap' => 500,
                'monthly_cost_cap' => 2000,
                'rate_limit_per_minute' => 30,
                'templates' => [
                    'fee_reminder' => ['sms' => 'Missing school name here'],
                ],
            ]);

        $bad->assertSessionHasErrors('templates.fee_reminder.sms');
    }

    public function test_non_admin_cannot_access_messaging_settings_or_send(): void
    {
        $teacher = User::factory()->create([
            'role_id' => 4,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);

        $this->actingAs($teacher)
            ->withSession(['role_id' => 4])
            ->get(route('messaging.settings'))
            ->assertForbidden();

        $this->actingAs($teacher)
            ->withSession(['role_id' => 4])
            ->post(route('messaging.send'), ['template' => 'absent_alert', 'student_id' => 1])
            ->assertForbidden();
    }

    public function test_admin_can_send_single_absent_alert_and_report_ready_notice(): void
    {
        $admin = User::factory()->create([
            'role_id' => 5,
            'school_id' => 1,
            'active_status' => 1,
            'access_status' => 1,
        ]);
        $studentId = $this->makeStudent(1, '0712345678');

        $this->actingAs($admin)
            ->withSession(['role_id' => 5])
            ->post(route('messaging.send'), [
                'template' => 'absent_alert',
                'student_id' => $studentId,
                'date' => '2026-12-30',
            ])
            ->assertRedirect(route('messaging.settings'));

        $this->assertCount(1, $this->sms->sent);
        $this->assertStringContainsString('Amina Otieno', $this->sms->sent[0]['message']);
        $this->assertStringContainsString('Test School', $this->sms->sent[0]['message']);

        $this->actingAs($admin)
            ->withSession(['role_id' => 5])
            ->post(route('messaging.send'), [
                'template' => 'report_ready',
                'student_id' => $studentId,
                'term' => 'Term 1',
                'report' => 'Ready on portal.',
            ])
            ->assertRedirect(route('messaging.settings'));

        $this->assertCount(2, $this->sms->sent);
        $this->assertStringContainsString('Term 1', $this->sms->sent[1]['message']);
        $this->assertSame(2, SmMessageLog::where('school_id', 1)->where('status', 'sent')->count());
    }

    public function test_old_absent_cron_uses_messaging_service_with_optout_and_log(): void
    {
        $previousTz = date_default_timezone_get();
        $tzId = DB::table('sm_time_zones')->insertGetId([
            'code' => 'KE',
            'time_zone' => 'Africa/Nairobi',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('sm_general_settings')->where('school_id', 1)->update(['time_zone_id' => $tzId]);
        session()->forget('time_zone_setup');
        date_default_timezone_set(timeZone());
        $time = date('H:i');
        $date = date('Y-m-d');

        $studentId = $this->makeStudent(1, '0712345678');
        $optedOutId = $this->makeStudent(1, '0722000000');
        $this->service()->optOut(1, '0722000000', 'sms', 'Parent request');

        DB::table('absent_notification_time_setups')->insert([
            'time_from' => $time,
            'time_to' => $time,
            'active_status' => 1,
            'school_id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Present row makes today a school day for this school.
        DB::table('sm_subject_attendances')->insert([
            'attendance_type' => 'P',
            'attendance_date' => $date,
            'student_id' => $studentId,
            'school_id' => 1,
            'active_status' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ([$studentId, $optedOutId] as $id) {
            DB::table('sm_subject_attendances')->insert([
                'attendance_type' => 'A',
                'attendance_date' => $date,
                'student_id' => $id,
                'school_id' => 1,
                'active_status' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->artisan('absent_notification:sms')->assertSuccessful();
        date_default_timezone_set($previousTz);

        $this->assertCount(1, $this->sms->sent);
        $this->assertStringContainsString('absent', strtolower($this->sms->sent[0]['message']));

        $sent = SmMessageLog::where('school_id', 1)->where('template_key', 'absent_alert')->where('status', 'sent')->first();
        $this->assertNotNull($sent);
        $this->assertSame('254712345678', $sent->recipient_phone);

        $blocked = SmMessageLog::where('school_id', 1)->where('template_key', 'absent_alert')->where('status', 'blocked')->first();
        $this->assertNotNull($blocked);
        $this->assertSame('opt_out', $blocked->block_reason);
        $this->assertSame('254722000000', $blocked->recipient_phone);
    }
}
