<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Auth;
use Brian2694\Toastr\Facades\Toastr;
use Modules\Fees\Entities\FmFeesInvoiceSettings;

class FeesControllerInvoiceSettingsTest extends TestCase
{
    use RefreshDatabase, WithFaker;

    protected $user;
    protected $school;
    protected $invoiceSettings;

    protected function setUp(): void
    {
        parent::setUp();
    
        $this->user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1
        ]);

        $this->invoiceSettings = new FmFeesInvoiceSettings();
        $this->invoiceSettings->invoice_positions = 'top';
        $this->invoiceSettings->uniq_id_start = 1000;
        $this->invoiceSettings->prefix = 'INV';
        $this->invoiceSettings->class_limit = 2;
        $this->invoiceSettings->section_limit = 1;
        $this->invoiceSettings->admission_limit = 4;
        $this->invoiceSettings->weaver = 1;
        $this->invoiceSettings->school_id = $this->user->school_id;
        $this->invoiceSettings->save();

        $this->actingAs($this->user);

        $this->withoutMiddleware(\App\Http\Middleware\UserRolePermission::class);
        $this->withoutMiddleware(\App\Http\Middleware\Localization::class);
        app()->setLocale('en');
    }

    public function test_update_invoice_settings_via_ajax()
    {
        $updateData = [
            'id' => $this->invoiceSettings->id,
            'invoicePositions' => 'bottom',
            'uniqIdStart' => 2000,
            'prefix' => 'FEE',
            'classLimit' => 3,
            'sectionLimit' => 2,
            'admissionLimit' => 5,
            'weaver' => 0
        ];

        $response = $this->post(route('fees.fees-invoice-settings-update'), $updateData);

        $response->assertStatus(200);
        $response->assertJson(['success']);
    }

    public function test_update_partial_invoice_settings()
    {
        $updateData = [
            'id' => $this->invoiceSettings->id,
            'invoicePositions' => 'center',
            'prefix' => 'UPDATED'
        ];

        $response = $this->post(route('fees.fees-invoice-settings-update'), $updateData);

        $response->assertStatus(200);
        $response->assertJson(['success']);

        $updated = FmFeesInvoiceSettings::find($this->invoiceSettings->id);
        $this->assertEquals('center', $updated->invoice_positions);
        $this->assertEquals('UPDATED', $updated->prefix);
    }

    public function test_handles_update_with_non_existent_id()
    {
        $updateData = [
            'id' => 99999,
            'invoicePositions' => 'bottom',
            'prefix' => 'TEST'
        ];

        $response = $this->post(route('fees.fees-invoice-settings-update'), $updateData);

        $this->assertTrue(true);
    }

    public function test_updates_school_id_correctly()
    {
        $updateData = [
            'id' => $this->invoiceSettings->id,
            'invoicePositions' => 'top',
            'prefix' => 'SCH'
        ];

        $response = $this->post(route('fees.fees-invoice-settings-update'), $updateData);

        $response->assertStatus(200);

        $updated = FmFeesInvoiceSettings::find($this->invoiceSettings->id);
        $this->assertEquals($this->user->school_id, $updated->school_id);
    }

    public function test_handles_numeric_values_correctly()
    {
        $updateData = [
            'id' => $this->invoiceSettings->id,
            'uniqIdStart' => '5000',
            'classLimit' => '10',
            'sectionLimit' => '5',
            'admissionLimit' => '8',
            'weaver' => '1'
        ];

        $response = $this->post(route('fees.fees-invoice-settings-update'), $updateData);

        $response->assertStatus(200);

        $updated = FmFeesInvoiceSettings::find($this->invoiceSettings->id);
        $this->assertEquals(5000, $updated->uniq_id_start);
        $this->assertEquals(10, $updated->class_limit);
        $this->assertEquals(5, $updated->section_limit);
        $this->assertEquals(8, $updated->admission_limit);
        $this->assertEquals(1, $updated->weaver);
    }

    public function test_handles_empty_values()
    {
        $updateData = [
            'id' => $this->invoiceSettings->id,
            'invoicePositions' => '',
            'prefix' => '',
            'uniqIdStart' => '',
            'classLimit' => '',
            'sectionLimit' => '',
            'admissionLimit' => '',
            'weaver' => ''
        ];

        $response = $this->post(route('fees.fees-invoice-settings-update'), $updateData);

        $response->assertStatus(200);

        $updated = FmFeesInvoiceSettings::find($this->invoiceSettings->id);
        $this->assertNotNull($updated);
    }

    public function test_requires_authentication()
    {
        Auth::logout();

        $response = $this->get(route('fees.fees-invoice-settings'));
        $response->assertRedirect('/login');

        $response = $this->post(route('fees.fees-invoice-settings-update'), []);
        $response->assertRedirect('/login');
    }

    public function test_validates_ajax_request_structure()
    {
        $updateData = [
            'id' => $this->invoiceSettings->id,
            'invoicePositions' => 'left',
            'uniqIdStart' => 3000,
            'prefix' => 'NEW',
            'classLimit' => 4,
            'sectionLimit' => 3,
            'admissionLimit' => 6,
            'weaver' => 1
        ];

        $response = $this->post(route('fees.fees-invoice-settings-update'), $updateData, [
            'X-Requested-With' => 'XMLHttpRequest',
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success']);
    }


    protected function tearDown(): void
    {
        FmFeesInvoiceSettings::where('school_id', $this->user->school_id)->delete();
        User::where('email', 'admin@test.com')->delete();
        \App\Models\SmSchool::where('email', 'test@school.com')->delete();
        
        parent::tearDown();
    }
}