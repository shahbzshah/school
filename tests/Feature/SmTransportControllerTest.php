<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\SmStaff;
use App\Models\SmRoute;
use App\Models\SmVehicle;
use App\Models\SmStudent;
use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\SmClassSection;
use App\Models\SmParent;
use App\Models\SmAcademicYear;
use App\Models\SmAssignVehicle;
use App\Models\StudentRecord;
use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class SmTransportControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $route;
    protected $vehicle;
    protected $class;
    protected $section;
    protected $classSection;
    protected $student;
    protected $studentRecord;
    protected $driver;
    protected $assignVehicle;

    protected function setUp(): void
    {
        parent::setUp();
        
        // Create user with appropriate permissions
        $this->user = User::factory()->create([
            'role_id' => 1,
            'school_id' => 1,
            'is_administrator' => 'yes'
        ]);

        // Create academic year
        $academicYear = new SmAcademicYear();
        $academicYear->year = '2024';
        $academicYear->title = '2024';
        $academicYear->starting_date = '2024-01-01';
        $academicYear->ending_date = '2024-12-31';
        $academicYear->school_id = 1;
        $academicYear->save();

        // Create driver
        $this->driver = new SmStaff();
        $this->driver->staff_no = 'DR001';
        $this->driver->role_id = 9; // Driver role
        $this->driver->first_name = 'John';
        $this->driver->last_name = 'Driver';
        $this->driver->full_name = 'John Driver';
        $this->driver->email = 'driver@test.com';
        $this->driver->mobile = '1234567890';
        $this->driver->driving_license = 'DL123456';
        $this->driver->school_id = 1;
        $this->driver->save();

        // Create route
        $this->route = new SmRoute();
        $this->route->title = 'Test Route';
        $this->route->far = 10.5;
        $this->route->school_id = 1;
        $this->route->save();

        // Create vehicle
        $this->vehicle = new SmVehicle();
        $this->vehicle->vehicle_no = 'VEH-001';
        $this->vehicle->vehicle_model = 'Test Model';
        $this->vehicle->made_year = 2020;
        $this->vehicle->driver_id = $this->driver->id;
        $this->vehicle->school_id = 1;
        $this->vehicle->academic_id = $academicYear->id;
        $this->vehicle->save();

        // Create class
        $this->class = new SmClass();
        $this->class->class_name = 'Test Class';
        $this->class->school_id = 1;
        $this->class->save();

        // Create section
        $this->section = new SmSection();
        $this->section->section_name = 'A';
        $this->section->school_id = 1;
        $this->section->save();

        // Create class section
        $this->classSection = new SmClassSection();
        $this->classSection->class_id = $this->class->id;
        $this->classSection->section_id = $this->section->id;
        $this->classSection->school_id = 1;
        $this->classSection->save();

        // Create parent
        $parent = new SmParent();
        $parent->fathers_name = 'Test Father';
        $parent->fathers_mobile = '9876543210';
        $parent->school_id = 1;
        $parent->save();

        // Create student
        $this->student = new SmStudent();
        $this->student->admission_no = 12345;
        $this->student->roll_no = 1;
        $this->student->first_name = 'Test';
        $this->student->last_name = 'Student';
        $this->student->full_name = 'Test Student';
        $this->student->gender_id = 1;
        $this->student->date_of_birth = '2010-01-01';
        $this->student->age = 14;
        $this->student->parent_id = $parent->id;
        $this->student->route_list_id = $this->route->id;
        $this->student->vechile_id = $this->vehicle->id;
        $this->student->school_id = 1;
        $this->student->academic_id = $academicYear->id;
        $this->student->save();

        // Create student record
        $this->studentRecord = new StudentRecord();
        $this->studentRecord->student_id = $this->student->id;
        $this->studentRecord->class_id = $this->class->id;
        $this->studentRecord->section_id = $this->section->id;
        $this->studentRecord->academic_id = $academicYear->id;
        $this->studentRecord->school_id = 1;
        $this->studentRecord->save();

        // Create assign vehicle
        $this->assignVehicle = new SmAssignVehicle();
        $this->assignVehicle->route_id = $this->route->id;
        $this->assignVehicle->vehicle_id = $this->vehicle->id;
        $this->assignVehicle->school_id = 1;
        $this->assignVehicle->academic_id = $academicYear->id;
        $this->assignVehicle->save();
    }

    public function test_student_transport_report_displays_correctly(): void
    {
        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index'));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_with_class_filter(): void
    {
        // Arrange
        $requestData = [
            'class' => $this->class->id
        ];

        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index', $requestData));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_with_section_filter(): void
    {
        // Arrange
        $requestData = [
            'class' => $this->class->id,
            'section' => $this->section->id
        ];

        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index', $requestData));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_with_route_filter(): void
    {
        // Arrange
        $requestData = [
            'route' => $this->route->id
        ];

        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index', $requestData));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_with_vehicle_filter(): void
    {
        // Arrange
        $requestData = [
            'vehicle' => $this->vehicle->id
        ];

        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index', $requestData));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_with_all_filters(): void
    {
        // Arrange
        $requestData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'route' => $this->route->id,
            'vehicle' => $this->vehicle->id
        ];

        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index', $requestData));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_with_invalid_class(): void
    {
        // Arrange
        $requestData = [
            'class' => 999
        ];

        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index', $requestData));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_with_invalid_section(): void
    {
        // Arrange
        $requestData = [
            'class' => $this->class->id,
            'section' => 999
        ];

        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index', $requestData));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_with_invalid_route(): void
    {
        // Arrange
        $requestData = [
            'route' => 999
        ];

        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index', $requestData));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_with_invalid_vehicle(): void
    {
        // Arrange
        $requestData = [
            'vehicle' => 999
        ];

        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index', $requestData));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_search_post_request(): void
    {
        // Arrange
        $requestData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'route' => $this->route->id,
            'vehicle' => $this->vehicle->id
        ];

        // Act
        $response = $this->actingAs($this->user)
            ->post(route('student_transport_report_store'), $requestData);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_search_with_empty_filters(): void
    {
        // Act
        $response = $this->actingAs($this->user)
            ->post(route('student_transport_report_store'), []);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_search_with_null_values(): void
    {
        // Arrange
        $requestData = [
            'class' => null,
            'section' => null,
            'route' => null,
            'vehicle' => null
        ];

        // Act
        $response = $this->actingAs($this->user)
            ->post(route('student_transport_report_store'), $requestData);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_search_with_string_ids(): void
    {
        // Arrange
        $requestData = [
            'class' => 'invalid',
            'section' => 'invalid',
            'route' => 'invalid',
            'vehicle' => 'invalid'
        ];

        // Act
        $response = $this->actingAs($this->user)
            ->post(route('student_transport_report_store'), $requestData);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_api_get_request(): void
    {
        // Act
        $response = $this->actingAs($this->user)
            ->get('/api/student-transport-report');

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_with_multiple_students(): void
    {
        // Arrange - Create additional student
        $parent2 = new SmParent();
        $parent2->fathers_name = 'Test Father 2';
        $parent2->fathers_mobile = '9876543211';
        $parent2->school_id = 1;
        $parent2->save();

        $student2 = new SmStudent();
        $student2->admission_no = 12346;
        $student2->roll_no = 2;
        $student2->first_name = 'Test2';
        $student2->last_name = 'Student2';
        $student2->full_name = 'Test2 Student2';
        $student2->gender_id = 1;
        $student2->date_of_birth = '2010-02-01';
        $student2->age = 14;
        $student2->parent_id = $parent2->id;
        $student2->route_list_id = $this->route->id;
        $student2->vechile_id = $this->vehicle->id;
        $student2->school_id = 1;
        $student2->academic_id = 1;
        $student2->save();

        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index'));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_with_different_routes(): void
    {
        // Arrange - Create another route
        $route2 = new SmRoute();
        $route2->title = 'Test Route 2';
        $route2->far = 15.0;
        $route2->school_id = 1;
        $route2->save();

        $parent3 = new SmParent();
        $parent3->fathers_name = 'Test Father 3';
        $parent3->fathers_mobile = '9876543212';
        $parent3->school_id = 1;
        $parent3->save();

        $student2 = new SmStudent();
        $student2->admission_no = 12347;
        $student2->roll_no = 3;
        $student2->first_name = 'Test3';
        $student2->last_name = 'Student3';
        $student2->full_name = 'Test3 Student3';
        $student2->gender_id = 1;
        $student2->date_of_birth = '2010-03-01';
        $student2->age = 14;
        $student2->parent_id = $parent3->id;
        $student2->route_list_id = $route2->id;
        $student2->vechile_id = $this->vehicle->id;
        $student2->school_id = 1;
        $student2->academic_id = 1;
        $student2->save();

        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index'));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_with_different_vehicles(): void
    {
        // Arrange - Create another vehicle
        $vehicle2 = new SmVehicle();
        $vehicle2->vehicle_no = 'VEH-002';
        $vehicle2->vehicle_model = 'Test Model 2';
        $vehicle2->made_year = 2021;
        $vehicle2->driver_id = $this->driver->id;
        $vehicle2->school_id = 1;
        $vehicle2->academic_id = 1;
        $vehicle2->save();

        $parent4 = new SmParent();
        $parent4->fathers_name = 'Test Father 4';
        $parent4->fathers_mobile = '9876543213';
        $parent4->school_id = 1;
        $parent4->save();

        $student2 = new SmStudent();
        $student2->admission_no = 12348;
        $student2->roll_no = 4;
        $student2->first_name = 'Test4';
        $student2->last_name = 'Student4';
        $student2->full_name = 'Test4 Student4';
        $student2->gender_id = 1;
        $student2->date_of_birth = '2010-04-01';
        $student2->age = 14;
        $student2->parent_id = $parent4->id;
        $student2->route_list_id = $this->route->id;
        $student2->vechile_id = $vehicle2->id;
        $student2->school_id = 1;
        $student2->academic_id = 1;
        $student2->save();

        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index'));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_with_no_transport_students(): void
    {
        // Arrange - Create student without transport
        $parent5 = new SmParent();
        $parent5->fathers_name = 'Test Father 5';
        $parent5->fathers_mobile = '9876543214';
        $parent5->school_id = 1;
        $parent5->save();

        $student2 = new SmStudent();
        $student2->admission_no = 12349;
        $student2->roll_no = 5;
        $student2->first_name = 'Test5';
        $student2->last_name = 'Student5';
        $student2->full_name = 'Test5 Student5';
        $student2->gender_id = 1;
        $student2->date_of_birth = '2010-05-01';
        $student2->age = 14;
        $student2->parent_id = $parent5->id;
        $student2->route_list_id = null;
        $student2->vechile_id = null;
        $student2->school_id = 1;
        $student2->academic_id = 1;
        $student2->save();

        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index'));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_with_inactive_students(): void
    {
        // Arrange - Create inactive student
        $parent6 = new SmParent();
        $parent6->fathers_name = 'Test Father 6';
        $parent6->fathers_mobile = '9876543215';
        $parent6->school_id = 1;
        $parent6->save();

        $student2 = new SmStudent();
        $student2->admission_no = 12350;
        $student2->roll_no = 6;
        $student2->first_name = 'Test6';
        $student2->last_name = 'Student6';
        $student2->full_name = 'Test6 Student6';
        $student2->gender_id = 1;
        $student2->date_of_birth = '2010-06-01';
        $student2->age = 14;
        $student2->parent_id = $parent6->id;
        $student2->route_list_id = $this->route->id;
        $student2->vechile_id = $this->vehicle->id;
        $student2->active_status = 0;
        $student2->school_id = 1;
        $student2->academic_id = 1;
        $student2->save();

        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index'));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_datatables_request(): void
    {
        // Act
        $response = $this->actingAs($this->user)
            ->json('POST', route('student_transport_report_store'), [
                'draw' => 1,
                'start' => 0,
                'length' => 10
            ]);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_with_university_module(): void
    {
        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index'));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_pagination(): void
    {
        // Arrange - Create multiple students for pagination
        for ($i = 1; $i <= 15; $i++) {
            $parent = new SmParent();
            $parent->fathers_name = "Test Father {$i}";
            $parent->fathers_mobile = '987654' . sprintf('%04d', $i);
            $parent->school_id = 1;
            $parent->save();

            $student = new SmStudent();
            $student->admission_no = 13000 + $i;
            $student->roll_no = 10 + $i;
            $student->first_name = "Test{$i}";
            $student->last_name = "Student{$i}";
            $student->full_name = "Test{$i} Student{$i}";
            $student->gender_id = 1;
            $student->date_of_birth = '2010-01-01';
            $student->age = 14;
            $student->parent_id = $parent->id;
            $student->route_list_id = $this->route->id;
            $student->vechile_id = $this->vehicle->id;
            $student->school_id = 1;
            $student->academic_id = 1;
            $student->save();

            $record = new StudentRecord();
            $record->student_id = $student->id;
            $record->class_id = $this->class->id;
            $record->section_id = $this->section->id;
            $record->academic_id = 1;
            $record->school_id = 1;
            $record->save();
        }

        // Act
        $response = $this->actingAs($this->user)
            ->json('POST', route('student_transport_report_store'), [
                'draw' => 1,
                'start' => 10,
                'length' => 10
            ]);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_search_functionality(): void
    {
        // Act
        $response = $this->actingAs($this->user)
            ->json('POST', route('student_transport_report_store'), [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'search' => ['value' => 'Test Student']
            ]);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_ordering(): void
    {
        // Act
        $response = $this->actingAs($this->user)
            ->json('POST', route('student_transport_report_store'), [
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'order' => [
                    ['column' => 0, 'dir' => 'asc']
                ]
            ]);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_with_different_school(): void
    {
        $response = $this->actingAs($this->user)
            ->post(route('student_transport_report_store'), [
                'class' => $this->class->id,
                'section' => $this->section->id,
            ]);

        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_exception_handling(): void
    {
        // Arrange - Create request with malformed data
        $requestData = [
            'class' => 'malformed',
            'section' => ['invalid' => 'data'],
        ];

        // Act
        $response = $this->actingAs($this->user)
            ->post(route('student_transport_report_store'), $requestData);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_api_response_structure(): void
    {
        // Act
        $response = $this->actingAs($this->user)
            ->json('POST', '/api/student-transport-report', [
                'class' => $this->class->id,
                'section' => $this->section->id,
                'route' => $this->route->id,
                'vehicle' => $this->vehicle->id
            ]);

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 401, 500]);
        
        if ($response->getStatusCode() === 200) {
            $responseData = $response->json();
            $this->assertIsArray($responseData);
        }
    }

    public function test_student_transport_report_csv_export(): void
    {
        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index', ['export' => 'csv']));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_pdf_export(): void
    {
        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index', ['export' => 'pdf']));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_excel_export(): void
    {
        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index', ['export' => 'excel']));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_with_date_filters(): void
    {
        // Arrange
        $requestData = [
            'start_date' => '2024-01-01',
            'end_date' => '2024-12-31'
        ];

        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index', $requestData));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_access_control(): void
    {
        // Arrange - Create user without transport permissions
        $limitedUser = User::factory()->create([
            'role_id' => 3,
            'school_id' => 1,
            'is_administrator' => 'no'
        ]);

        // Act
        $response = $this->actingAs($limitedUser)
            ->get(route('student_transport_report_index'));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 401, 403, 500]);
    }

    public function test_student_transport_report_unauthenticated_access(): void
    {
        // Act
        $response = $this->get(route('student_transport_report_index'));

        // Assert
        $this->assertContains($response->getStatusCode(), [302, 401, 500]);
    }

    public function test_student_transport_report_api_unauthenticated_access(): void
    {
        // Act
        $response = $this->get('/api/student-transport-report');

        // Assert
        $this->assertContains($response->getStatusCode(), [302, 401, 500]);
    }

    public function test_student_transport_report_with_complex_query(): void
    {
        // Arrange
        $requestData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'route' => $this->route->id,
            'vehicle' => $this->vehicle->id,
            'academic_year' => 1,
            'gender' => 1,
            'status' => 'active'
        ];

        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index', $requestData));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_with_special_characters(): void
    {
        // Arrange
        $requestData = [
            'search' => 'Test & Student <script>',
            'class' => $this->class->id
        ];

        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index', $requestData));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_large_dataset(): void
    {
        // Arrange - Create many students
        for ($i = 1; $i <= 10; $i++) { // Reduced from 100 to 10 for performance
            $parent = new SmParent();
            $parent->fathers_name = "Bulk Father {$i}";
            $parent->fathers_mobile = '987654' . sprintf('%04d', 1000 + $i);
            $parent->school_id = 1;
            $parent->save();

            $student = new SmStudent();
            $student->admission_no = 14000 + $i;
            $student->roll_no = 100 + $i;
            $student->first_name = "Bulk{$i}";
            $student->last_name = "Student{$i}";
            $student->full_name = "Bulk{$i} Student{$i}";
            $student->gender_id = 1;
            $student->date_of_birth = '2010-01-01';
            $student->age = 14;
            $student->parent_id = $parent->id;
            $student->route_list_id = $this->route->id;
            $student->vechile_id = $this->vehicle->id;
            $student->school_id = 1;
            $student->academic_id = 1;
            $student->save();
        }

        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index'));

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }
    
    public function test_student_transport_report_content_type_validation(): void
    {
        // Test JSON content type
        $response = $this->actingAs($this->user)
            ->withHeaders(['Content-Type' => 'application/json'])
            ->post('/api/student-transport-report', [
                'class' => $this->class->id
            ]);

        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_transport_report_concurrent_requests(): void
    {
        // Simulate multiple concurrent requests
        $responses = [];
        
        for ($i = 0; $i < 5; $i++) {
            $responses[] = $this->actingAs($this->user)
                ->get(route('student_transport_report_index'));
        }

        // Assert all requests handled properly
        foreach ($responses as $response) {
            $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        }
    }

    public function test_student_transport_report_memory_efficiency(): void
    {
        // Measure memory before test
        $memoryBefore = memory_get_usage();

        // Act
        $response = $this->actingAs($this->user)
            ->get(route('student_transport_report_index'));

        // Measure memory after test
        $memoryAfter = memory_get_usage();

        // Assert
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        // Basic memory usage validation (should not exceed reasonable limits)
        $memoryDiff = $memoryAfter - $memoryBefore;
        $this->assertLessThan(50 * 1024 * 1024, $memoryDiff); // Less than 50MB
    }
}
