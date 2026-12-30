<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class KenyaIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_methods_page_has_mpesa_tab_and_sms_page_has_messaging_tab(): void
    {
        $this->actingAs(\App\User::findOrFail(1))
            ->withSession(['role_id' => 1]);

        $payment = $this->get(route('payment-method-settings'));
        $payment->assertOk();
        $payment->assertSee('M-Pesa settings');
        $payment->assertSee('id="M-Pesa"', false);
        $payment->assertSee('mpesa-settings');
        $payment->assertSee('Save M-Pesa settings');

        $sms = $this->get(route('sms-settings'));
        $sms->assertOk();
        $sms->assertSee('Messaging');
        $sms->assertSee('id="messaging_settings"', false);
        $sms->assertSee('Save messaging settings');
        $sms->assertSee('Send one notice');
        $sms->assertSee('messaging-settings');
    }

    public function test_role5_general_settings_parent_permission_is_auto_assigned(): void
    {
        $migration = require database_path('migrations/2026_12_31_000001_assign_general_settings_role5.php');
        $migration->up();

        foreach (['general_settings', 'payment-method-settings', 'sms-settings', 'mpesa.settings', 'messaging.settings', 'cbc.settings'] as $route) {
            $permission = DB::table('permissions')->where('school_id', 1)->where('route', $route)->first();
            $this->assertNotNull($permission, 'Permission missing: '.$route);
            $this->assertTrue(DB::table('assign_permissions')
                ->where('school_id', 1)
                ->where('role_id', 5)
                ->where('permission_id', $permission->id)
                ->exists(), 'Role 5 assignment missing: '.$route);
        }

        $migration->up();
        $this->assertSame(1, DB::table('permissions')->where('school_id', 1)->where('route', 'general_settings')->count());
        $this->assertSame(1, DB::table('assign_permissions')
            ->where('school_id', 1)
            ->where('role_id', 5)
            ->where('permission_id', DB::table('permissions')->where('school_id', 1)->where('route', 'general_settings')->value('id'))
            ->count());
    }

    public function test_ui_brand_is_megah_school_and_has_no_old_infix_brand_text(): void
    {
        $this->assertSame('Megah School', config('app.name'));
        $this->assertSame('Megah School', __('common.megah_school'));

        $views = [
            resource_path('views/auth/loginCodeCanyon.blade.php'),
            resource_path('views/backEnd/partials/header.blade.php'),
            resource_path('views/backEnd/partials/footer.blade.php'),
            resource_path('views/backEnd/systemSettings/cbcSettings.blade.php'),
            resource_path('views/cbc/reportCard.blade.php'),
        ];

        foreach ($views as $view) {
            $contents = file_get_contents($view);
            $this->assertStringNotContainsString('MegahEnt', $contents, $view);
            $this->assertStringNotContainsString('InfixEdu', $contents, $view);
            $this->assertStringNotContainsString('Codethemes', $contents, $view);
        }

        $this->assertStringContainsString('Megah School', file_get_contents(resource_path('views/auth/loginCodeCanyon.blade.php')));
        $this->assertStringContainsString('Megah School', file_get_contents(resource_path('views/backEnd/partials/header.blade.php')));
    }
}
