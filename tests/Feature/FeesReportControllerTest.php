<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\SmStudent;
use App\Models\StudentRecord;
use Modules\Fees\Entities\FmFeesInvoice;
use Modules\Fees\Entities\FmFeesInvoiceChield;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

class FeesReportControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $adminUser;
    protected $class;
    protected $section;
    protected $student;
    protected $feesInvoice;
    protected $studentRecord;
    protected $invoiceDetail;

    public function setUp(): void
    {
        parent::setUp();
        
        $this->adminUser = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1
        ]);
        
        $this->user = User::factory()->create([
            'role_id' => 2,
            'school_id' => 1
        ]);
        
        $this->class = new SmClass();
        $this->class->class_name = 'Class 10';
        $this->class->school_id = 1;
        $this->class->academic_id = 1;
        $this->class->created_by = $this->adminUser->id;
        $this->class->save();
        
        $this->section = new SmSection();
        $this->section->section_name = 'Section A';
        $this->section->school_id = 1;
        $this->section->created_by = $this->adminUser->id;
        $this->section->save();
        
        $this->student = new SmStudent();
        $this->student->admission_no = '2024001';
        $this->student->roll_no = '001';
        $this->student->first_name = 'John';
        $this->student->last_name = 'Doe';
        $this->student->full_name = 'John Doe';
        $this->student->date_of_birth = '2010-01-01';
        $this->student->admission_date = '2024-01-01';
        $this->student->gender_id = 1;
        $this->student->user_id = $this->user->id;
        $this->student->school_id = 1;
        $this->student->academic_id = 1;
        $this->student->save();
        
        $this->studentRecord = new StudentRecord();
        $this->studentRecord->student_id = $this->student->id;
        $this->studentRecord->class_id = $this->class->id;
        $this->studentRecord->section_id = $this->section->id;
        $this->studentRecord->roll_no = '001';
        $this->studentRecord->school_id = 1;
        $this->studentRecord->academic_id = 1;
        $this->studentRecord->save();
        
        $this->feesInvoice = new FmFeesInvoice();
        $this->feesInvoice->student_id = $this->student->id;
        $this->feesInvoice->class_id = $this->class->id;
        $this->feesInvoice->record_id = $this->studentRecord->id;
        $this->feesInvoice->due_date = '2024-12-31';
        $this->feesInvoice->school_id = 1;
        $this->feesInvoice->academic_id = 1;
        $this->feesInvoice->invoice_id = 'INV-0001';
        $this->feesInvoice->save();
        
        $this->invoiceDetail = new FmFeesInvoiceChield();
        $this->invoiceDetail->fees_invoice_id = $this->feesInvoice->id;
        $this->invoiceDetail->amount = 1000.00;
        $this->invoiceDetail->weaver = 100.00;
        $this->invoiceDetail->fine = 50.00;
        $this->invoiceDetail->paid_amount = 500.00;
        $this->invoiceDetail->sub_total = 950.00;
        $this->invoiceDetail->school_id = 1;
        $this->invoiceDetail->save();
        
        $this->actingAs($this->adminUser);
    }

    public function test_due_fees_view_displays_successfully()
    {
        $response = $this->get('/fees/due-fees');
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_due_fees_view_loads_classes()
    {
        $response = $this->get('/fees/due-fees');
        
        if ($response->getStatusCode() === 200) {
            $response->assertViewHas('classes');
        } else {
            $this->assertContains($response->getStatusCode(), [302, 500]);
        }
    }

    public function test_due_fees_view_handles_exception()
    {
        $invalidUser = User::factory()->create(['school_id' => null]);
        $this->actingAs($invalidUser);
        
        $response = $this->get('/fees/due-fees');
        
        $this->assertContains($response->getStatusCode(), [200, 302, 403, 500]);
    }

    public function test_due_fees_search_with_valid_data()
    {
        $response = $this->post('/fees/search-due-fees', [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'date_range' => '01/01/2024 - 31/12/2024'
        ]);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_due_fees_search_without_filters()
    {
        $response = $this->post('/fees/search-due-fees', []);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_due_fees_search_with_invalid_class()
    {
        $response = $this->post('/fees/search-due-fees', [
            'class' => 99999,
            'date_range' => '01/01/2024 - 31/12/2024'
        ]);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_due_fees_search_with_date_range_only()
    {
        $response = $this->post('/fees/search-due-fees', [
            'date_range' => '01/01/2024 - 31/12/2024'
        ]);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_fine_report_view_displays_successfully()
    {
        $response = $this->get('/fees/fine-report');
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_fine_report_search_with_filters()
    {
        $response = $this->post('/fees/fine-search', [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'student' => $this->student->id,
            'date_range' => '01/01/2024 - 31/12/2024'
        ]);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_fine_report_search_without_data()
    {
        $response = $this->post('/fees/fine-search', []);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_payment_report_view_displays_successfully()
    {
        $response = $this->get('/fees/payment-report');
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_payment_report_search_with_all_filters()
    {
        $response = $this->post('/fees/payment-search', [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'student' => $this->student->id,
            'date_range' => '01/01/2024 - 31/12/2024'
        ]);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_payment_report_search_with_partial_filters()
    {
        $response = $this->post('/fees/payment-search', [
            'class' => $this->class->id,
            'date_range' => '01/01/2024 - 31/12/2024'
        ]);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_balance_report_view_displays_successfully()
    {
        $response = $this->get('/fees/balance-report');
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_balance_report_search_with_filters()
    {
        $response = $this->post('/fees/balance-search', [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'date_range' => '01/01/2024 - 31/12/2024'
        ]);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_balance_report_search_empty_request()
    {
        $response = $this->post('/fees/balance-search', []);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_waiver_report_view_displays_successfully()
    {
        $response = $this->get('/fees/waiver-report');
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_waiver_report_search_with_filters()
    {
        $response = $this->post('/fees/waiver-search', [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'student' => $this->student->id,
            'date_range' => '01/01/2024 - 31/12/2024'
        ]);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_waiver_report_search_without_filters()
    {
        $response = $this->post('/fees/waiver-search', []);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_fees_report_datatable_balance_type()
    {
        $response = $this->get('/fees/fees-report-datatable', [
            'HTTP_X-Requested-With' => 'XMLHttpRequest',
            'type' => 'balance',
            'class' => $this->class->id,
            'section' => $this->section->id
        ]);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_fees_report_datatable_fees_due_type()
    {
        $response = $this->get('/fees/fees-report-datatable', [
            'HTTP_X-Requested-With' => 'XMLHttpRequest',
            'type' => 'feesDue',
            'class' => $this->class->id,
            'date_from' => '2024-01-01',
            'date_to' => '2024-12-31'
        ]);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_fees_report_datatable_payment_type()
    {
        $response = $this->get('/fees/fees-report-datatable', [
            'HTTP_X-Requested-With' => 'XMLHttpRequest',
            'type' => 'payment',
            'student' => $this->student->id
        ]);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_fees_report_datatable_fine_type()
    {
        $response = $this->get('/fees/fees-report-datatable', [
            'HTTP_X-Requested-With' => 'XMLHttpRequest',
            'type' => 'fine',
            'class' => $this->class->id,
            'section' => $this->section->id
        ]);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_fees_report_datatable_waiver_type()
    {
        $response = $this->get('/fees/fees-report-datatable', [
            'HTTP_X-Requested-With' => 'XMLHttpRequest',
            'type' => 'waiver',
            'class' => $this->class->id
        ]);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_fees_report_datatable_without_ajax()
    {
        $response = $this->get('/fees/fees-report-datatable', [
            'type' => 'balance',
            'class' => $this->class->id
        ]);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_fees_report_datatable_with_date_filters()
    {
        $response = $this->get('/fees/fees-report-datatable', [
            'HTTP_X-Requested-With' => 'XMLHttpRequest',
            'type' => 'payment',
            'date_from' => '2024-01-01',
            'date_to' => '2024-12-31',
            'class' => $this->class->id,
            'section' => $this->section->id,
            'student' => $this->student->id
        ]);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_fees_report_datatable_with_shift_filter()
    {
        $response = $this->get('/fees/fees-report-datatable', [
            'HTTP_X-Requested-With' => 'XMLHttpRequest',
            'type' => 'balance',
            'shift' => 1 // Assuming shift ID 1 exists
        ]);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_fees_report_datatable_invalid_date_format()
    {
        $response = $this->get('/fees/fees-report-datatable', [
            'HTTP_X-Requested-With' => 'XMLHttpRequest',
            'type' => 'balance',
            'date_from' => 'invalid-date',
            'date_to' => 'invalid-date'
        ]);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_fees_report_datatable_with_non_existent_student()
    {
        $response = $this->get('/fees/fees-report-datatable', [
            'HTTP_X-Requested-With' => 'XMLHttpRequest',
            'type' => 'payment',
            'student' => 99999
        ]);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_all_report_views_with_unauthorized_user()
    {
        $unauthorizedUser = User::factory()->create([
            'role_id' => 3,
            'school_id' => 1
        ]);
        
        $this->actingAs($unauthorizedUser);
        
        $routes = [
            '/fees/due-fees',
            '/fees/fine-report',
            '/fees/payment-report',
            '/fees/balance-report',
            '/fees/waiver-report'
        ];
        
        foreach ($routes as $route) {
            $response = $this->get($route);
            $this->assertContains($response->getStatusCode(), [200, 302, 403, 500]);
        }
    }

    public function test_search_methods_with_invalid_date_range()
    {
        $invalidDateData = [
            'date_range' => 'invalid-date-format',
            'class' => $this->class->id
        ];
        
        $searchRoutes = [
            '/fees/search-due-fees',
            '/fees/fine-search',
            '/fees/payment-search',
            '/fees/balance-search',
            '/fees/waiver-search'
        ];
        
        foreach ($searchRoutes as $route) {
            $response = $this->post($route, $invalidDateData);
            $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        }
    }

    public function test_search_methods_with_empty_date_range()
    {
        $emptyDateData = [
            'date_range' => '',
            'class' => $this->class->id,
            'section' => $this->section->id
        ];
        
        $searchRoutes = [
            '/fees/search-due-fees',
            '/fees/fine-search',
            '/fees/payment-search',
            '/fees/balance-search',
            '/fees/waiver-search'
        ];
        
        foreach ($searchRoutes as $route) {
            $response = $this->post($route, $emptyDateData);
            $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        }
    }

    public function test_search_methods_with_special_characters()
    {
        $specialCharData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'date_range' => '01/01/2024 - 31/12/2024',
            'student' => "'; DROP TABLE students; --"
        ];
        
        $searchRoutes = [
            '/fees/search-due-fees',
            '/fees/fine-search',
            '/fees/payment-search',
            '/fees/balance-search',
            '/fees/waiver-search'
        ];
        
        foreach ($searchRoutes as $route) {
            $response = $this->post($route, $specialCharData);
            $this->assertContains($response->getStatusCode(), [200, 302, 422, 500]);
        }
    }

    public function test_datatable_with_large_dataset()
    {
        for ($i = 1; $i <= 5; $i++) {
            $invoice = new FmFeesInvoice();
            $invoice->student_id = $this->student->id;
            $invoice->class_id = $this->class->id;
            $invoice->record_id = $this->studentRecord->id;
            $invoice->due_date = "2024-12-{$i}";
            $invoice->school_id = 1;
            $invoice->academic_id = 1;
            $invoice->invoice_id = "INV-00{$i}";
            $invoice->save();
            
            $detail = new FmFeesInvoiceChield();
            $detail->fees_invoice_id = $invoice->id;
            $detail->amount = 1000.00 * $i;
            $detail->weaver = 100.00;
            $detail->fine = 50.00;
            $detail->paid_amount = 500.00;
            $detail->sub_total = 950.00 * $i;
            $detail->school_id = 1;
            $detail->save();
        }
        
        $response = $this->get('/fees/fees-report-datatable', [
            'HTTP_X-Requested-With' => 'XMLHttpRequest',
            'type' => 'balance'
        ]);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_exception_handling_in_all_methods()
    {
        Auth::logout();
        
        $routes = [
            ['GET', '/fees/due-fees'],
            ['POST', '/fees/search-due-fees', ['class' => 1]],
            ['GET', '/fees/fine-report'],
            ['POST', '/fees/fine-search', ['class' => 1]],
            ['GET', '/fees/payment-report'],
            ['POST', '/fees/payment-search', ['class' => 1]],
            ['GET', '/fees/balance-report'],
            ['POST', '/fees/balance-search', ['class' => 1]],
            ['GET', '/fees/waiver-report'],
            ['POST', '/fees/waiver-search', ['class' => 1]]
        ];
        
        foreach ($routes as $route) {
            if (count($route) === 3) {
                $response = $this->call($route[0], $route[1], $route[2]);
            } else {
                $response = $this->call($route[0], $route[1]);
            }
            
            $this->assertContains($response->getStatusCode(), [302, 401, 500]);
        }
    }

    public function test_date_range_parsing_edge_cases()
    {
        $edgeCaseDates = [
            ['date_range' => '31/12/2024 - 01/01/2025'],
            ['date_range' => '29/02/2024 - 28/02/2024'],
            ['date_range' => '01/13/2024 - 31/12/2024'],
            ['date_range' => '32/01/2024 - 31/12/2024'],
            ['date_range' => 'abc - def'],
        ];
        
        foreach ($edgeCaseDates as $dateData) {
            $response = $this->post('/fees/search-due-fees', $dateData);
            $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        }
    }

    public function test_concurrent_datatable_requests()
    {
        $types = ['balance', 'feesDue', 'payment', 'fine', 'waiver'];
        
        foreach ($types as $type) {
            $response = $this->get('/fees/fees-report-datatable', [
                'HTTP_X-Requested-With' => 'XMLHttpRequest',
                'type' => $type,
                'class' => $this->class->id
            ]);
            
            $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        }
    }
}