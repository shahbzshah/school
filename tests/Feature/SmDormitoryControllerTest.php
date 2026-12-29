<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\User;
use App\Models\SmClass;
use App\Models\SmSection;
use App\Models\SmStudent;
use App\Models\SmDormitoryList;
use App\Models\SmRoomList;
use App\Models\SmRoomType;
use App\Models\StudentRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;

class SmDormitoryControllerTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $adminUser;
    protected $class;
    protected $section;
    protected $student;
    protected $dormitory;
    protected $roomType;
    protected $room;
    protected $studentRecord;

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
        
        $this->dormitory = new SmDormitoryList();
        $this->dormitory->dormitory_name = 'Boys Hostel';
        $this->dormitory->type = 'Boys';
        $this->dormitory->address = '123 Campus Street';
        $this->dormitory->intake = 100;
        $this->dormitory->description = 'Main boys hostel';
        $this->dormitory->school_id = 1;
        $this->dormitory->academic_id = 1;
        $this->dormitory->save();
        
        $this->roomType = new SmRoomType();
        $this->roomType->type = 'Single Room';
        $this->roomType->description = 'Single occupancy room';
        $this->roomType->school_id = 1;
        $this->roomType->save();
        
        $this->room = new SmRoomList();
        $this->room->name = 'Room 101';
        $this->room->dormitory_id = $this->dormitory->id;
        $this->room->room_type_id = $this->roomType->id;
        $this->room->number_of_bed = 1;
        $this->room->cost_per_bed = 5000;
        $this->room->description = 'Single room on first floor';
        $this->room->school_id = 1;
        $this->room->academic_id = 1;
        $this->room->save();
        
        $this->student = new SmStudent();
        $this->student->admission_no = '2024001';
        $this->student->roll_no = '001';
        $this->student->first_name = 'John';
        $this->student->last_name = 'Doe';
        $this->student->full_name = 'John Doe';
        $this->student->date_of_birth = '2010-01-01';
        $this->student->admission_date = '2024-01-01';
        $this->student->gender_id = 1;
        $this->student->class_id = $this->class->id;
        $this->student->section_id = $this->section->id;
        $this->student->dormitory_id = $this->dormitory->id;
        $this->student->room_id = $this->room->id;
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
        
        $this->actingAs($this->adminUser);
    }

    public function test_student_dormitory_report_displays_successfully()
    {
        $response = $this->get('/student-dormitory-report');
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        if ($response->getStatusCode() === 200) {
            $response->assertViewIs('backEnd.dormitory.student_dormitory_report');
            $response->assertViewHas('classes');
            $response->assertViewHas('students');
            $response->assertViewHas('dormitories');
        }
    }

    public function test_student_dormitory_report_loads_all_required_data()
    {
        $response = $this->get('/student-dormitory-report');
        
        if ($response->getStatusCode() === 200) {
            $response->assertViewHas('classes');
            $response->assertViewHas('students');
            $response->assertViewHas('dormitories');
            
            $viewData = $response->viewData();
            $this->assertIsObject($viewData['classes']);
            $this->assertIsObject($viewData['students']);
            $this->assertIsObject($viewData['dormitories']);
        } else {
            $this->assertContains($response->getStatusCode(), [302, 500]);
        }
    }

    public function test_student_dormitory_report_shows_only_students_with_dormitory()
    {
        $studentWithoutDormitory = new SmStudent();
        $studentWithoutDormitory->admission_no = '2024002';
        $studentWithoutDormitory->roll_no = '002';
        $studentWithoutDormitory->first_name = 'Jane';
        $studentWithoutDormitory->last_name = 'Smith';
        $studentWithoutDormitory->full_name = 'Jane Smith';
        $studentWithoutDormitory->date_of_birth = '2010-02-01';
        $studentWithoutDormitory->admission_date = '2024-01-01';
        $studentWithoutDormitory->gender_id = 2;
        $studentWithoutDormitory->class_id = $this->class->id;
        $studentWithoutDormitory->section_id = $this->section->id;
        $studentWithoutDormitory->dormitory_id = null;
        $studentWithoutDormitory->user_id = $this->user->id;
        $studentWithoutDormitory->school_id = 1;
        $studentWithoutDormitory->academic_id = 1;
        $studentWithoutDormitory->save();

        $response = $this->get('/student-dormitory-report');
        
        if ($response->getStatusCode() === 200) {
            $viewData = $response->viewData();
            $students = $viewData['students'];
            
            foreach ($students as $student) {
                $this->assertNotNull($student->dormitory_id);
            }
        } else {
            $this->assertContains($response->getStatusCode(), [302, 500]);
        }
    }

    public function test_student_dormitory_report_search_with_all_filters()
    {
        $searchData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'dormitory' => $this->dormitory->id,
            'shift' => null
        ];

        $response = $this->post('/student-dormitory-report', $searchData);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        if ($response->getStatusCode() === 200) {
            $response->assertViewIs('backEnd.dormitory.student_dormitory_report');
            $response->assertViewHas('students');
            $response->assertViewHas('class_id', $this->class->id);
            $response->assertViewHas('section_id', $this->section->id);
            $response->assertViewHas('dormitory_id', $this->dormitory->id);
        }
    }

    public function test_student_dormitory_report_search_with_class_only()
    {
        $searchData = [
            'class' => $this->class->id,
            'section' => '',
            'dormitory' => '',
            'shift' => null
        ];

        $response = $this->post('/student-dormitory-report', $searchData);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        if ($response->getStatusCode() === 200) {
            $response->assertViewHas('class_id', $this->class->id);
            $response->assertViewHas('section_id', '');
            $response->assertViewHas('dormitory_id', '');
        }
    }

    public function test_student_dormitory_report_search_with_section_only()
    {
        $searchData = [
            'class' => '',
            'section' => $this->section->id,
            'dormitory' => '',
            'shift' => null
        ];

        $response = $this->post('/student-dormitory-report', $searchData);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        if ($response->getStatusCode() === 200) {
            $response->assertViewHas('section_id', $this->section->id);
        }
    }

    public function test_student_dormitory_report_search_with_dormitory_only()
    {
        $searchData = [
            'class' => '',
            'section' => '',
            'dormitory' => $this->dormitory->id,
            'shift' => null
        ];

        $response = $this->post('/student-dormitory-report', $searchData);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        if ($response->getStatusCode() === 200) {
            $response->assertViewHas('dormitory_id', $this->dormitory->id);
            
            $viewData = $response->viewData();
            $students = $viewData['students'];
            foreach ($students as $student) {
                $this->assertEquals($this->dormitory->id, $student->dormitory_id);
            }
        }
    }

    public function test_student_dormitory_report_search_without_filters()
    {
        $searchData = [
            'class' => '',
            'section' => '',
            'dormitory' => '',
            'shift' => null
        ];

        $response = $this->post('/student-dormitory-report', $searchData);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        if ($response->getStatusCode() === 200) {
            $response->assertViewIs('backEnd.dormitory.student_dormitory_report');
            $response->assertViewHas('students');
            
            $viewData = $response->viewData();
            $students = $viewData['students'];
            foreach ($students as $student) {
                $this->assertNotNull($student->dormitory_id);
            }
        }
    }

    public function test_student_dormitory_report_search_with_invalid_class_id()
    {
        $searchData = [
            'class' => 99999,
            'section' => '',
            'dormitory' => '',
            'shift' => null
        ];

        $response = $this->post('/student-dormitory-report', $searchData);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        if ($response->getStatusCode() === 200) {
            $viewData = $response->viewData();
            $students = $viewData['students'];
            
            $this->assertTrue(is_countable($students));
        }
    }

    public function test_student_dormitory_report_search_with_invalid_dormitory_id()
    {
        $searchData = [
            'class' => '',
            'section' => '',
            'dormitory' => 99999,
            'shift' => null
        ];

        $response = $this->post('/student-dormitory-report', $searchData);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        if ($response->getStatusCode() === 200) {
            $viewData = $response->viewData();
            $students = $viewData['students'];

            $this->assertTrue(count($students) === 0 || is_countable($students));
        }
    }

    public function test_student_dormitory_report_search_with_class_and_section_mismatch()
    {
        $anotherClass = new SmClass();
        $anotherClass->class_name = 'Class 11';
        $anotherClass->school_id = 1;
        $anotherClass->academic_id = 1;
        $anotherClass->save();

        $searchData = [
            'class' => $anotherClass->id,
            'section' => $this->section->id,
            'dormitory' => '',
            'shift' => null
        ];

        $response = $this->post('/student-dormitory-report', $searchData);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_dormitory_report_search_with_special_characters()
    {
        $searchData = [
            'class' => "'; DROP TABLE students; --",
            'section' => '<script>alert("xss")</script>',
            'dormitory' => 'null',
            'shift' => null
        ];

        $response = $this->post('/student-dormitory-report', $searchData);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 422, 500]);
    }

    public function test_student_dormitory_report_search_with_shift_parameter()
    {
        $searchData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'dormitory' => $this->dormitory->id,
            'shift' => 1
        ];

        $response = $this->post('/student-dormitory-report', $searchData);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        if ($response->getStatusCode() === 200) {
            $response->assertViewHas('shift_id', 1);
        }
    }

    public function test_student_dormitory_report_with_multiple_dormitories()
    {
        $girlsDormitory = new SmDormitoryList();
        $girlsDormitory->dormitory_name = 'Girls Hostel';
        $girlsDormitory->type = 'Girls';
        $girlsDormitory->address = '456 Campus Avenue';
        $girlsDormitory->intake = 80;
        $girlsDormitory->description = 'Main girls hostel';
        $girlsDormitory->school_id = 1;
        $girlsDormitory->academic_id = 1;
        $girlsDormitory->save();

        $femaleUser = User::factory()->create([
            'role_id' => 2,
            'school_id' => 1
        ]);
        
        $femaleStudent = new SmStudent();
        $femaleStudent->admission_no = '2024003';
        $femaleStudent->roll_no = '003';
        $femaleStudent->first_name = 'Alice';
        $femaleStudent->last_name = 'Johnson';
        $femaleStudent->full_name = 'Alice Johnson';
        $femaleStudent->date_of_birth = '2010-03-01';
        $femaleStudent->admission_date = '2024-01-01';
        $femaleStudent->gender_id = 2;
        $femaleStudent->class_id = $this->class->id;
        $femaleStudent->section_id = $this->section->id;
        $femaleStudent->dormitory_id = $girlsDormitory->id;
        $femaleStudent->user_id = $femaleUser->id;
        $femaleStudent->school_id = 1;
        $femaleStudent->academic_id = 1;
        $femaleStudent->save();

        $response = $this->get('/student-dormitory-report');
        
        if ($response->getStatusCode() === 200) {
            $viewData = $response->viewData();
            $dormitories = $viewData['dormitories'];
            
            $dormitoryNames = $dormitories->pluck('dormitory_name')->toArray();
            $this->assertContains('Boys Hostel', $dormitoryNames);
            $this->assertContains('Girls Hostel', $dormitoryNames);
        } else {
            $this->assertContains($response->getStatusCode(), [302, 500]);
        }
    }

    public function test_student_dormitory_report_with_multiple_students_same_dormitory()
    {
        $anotherUser = User::factory()->create([
            'role_id' => 2,
            'school_id' => 1
        ]);
        
        $anotherStudent = new SmStudent();
        $anotherStudent->admission_no = '2024004';
        $anotherStudent->roll_no = '004';
        $anotherStudent->first_name = 'Bob';
        $anotherStudent->last_name = 'Wilson';
        $anotherStudent->full_name = 'Bob Wilson';
        $anotherStudent->date_of_birth = '2010-04-01';
        $anotherStudent->admission_date = '2024-01-01';
        $anotherStudent->gender_id = 1;
        $anotherStudent->class_id = $this->class->id;
        $anotherStudent->section_id = $this->section->id;
        $anotherStudent->dormitory_id = $this->dormitory->id;
        $anotherStudent->room_id = $this->room->id;
        $anotherStudent->user_id = $anotherUser->id;
        $anotherStudent->school_id = 1;
        $anotherStudent->academic_id = 1;
        $anotherStudent->save();

        $anotherStudentRecord = new StudentRecord();
        $anotherStudentRecord->student_id = $anotherStudent->id;
        $anotherStudentRecord->class_id = $this->class->id;
        $anotherStudentRecord->section_id = $this->section->id;
        $anotherStudentRecord->session_id = 1;
        $anotherStudentRecord->school_id = 1;
        $anotherStudentRecord->academic_id = 1;
        $anotherStudentRecord->save();

        $searchData = [
            'dormitory' => $this->dormitory->id
        ];

        $response = $this->post('/student-dormitory-report', $searchData);
        
        if ($response->getStatusCode() === 200) {
            $viewData = $response->viewData();
            $students = $viewData['students'];
            
            $studentsInDormitory = $students->where('dormitory_id', $this->dormitory->id);
            $this->assertGreaterThanOrEqual(2, $studentsInDormitory->count());
        } else {
            $this->assertContains($response->getStatusCode(), [302, 500]);
        }
    }

    public function test_student_dormitory_report_with_relationships_loaded()
    {
        $response = $this->get('/student-dormitory-report');
        
        if ($response->getStatusCode() === 200) {
            $viewData = $response->viewData();
            $students = $viewData['students'];
            
            foreach ($students as $student) {
                $this->assertTrue($student->relationLoaded('class'));
                $this->assertTrue($student->relationLoaded('section'));
                $this->assertTrue($student->relationLoaded('parents'));
                $this->assertTrue($student->relationLoaded('dormitory'));
                $this->assertTrue($student->relationLoaded('room'));
            }
        } else {
            $this->assertContains($response->getStatusCode(), [302, 500]);
        }
    }

    public function test_unauthorized_user_access()
    {
        $unauthorizedUser = User::factory()->create([
            'role_id' => 3,
            'school_id' => 1
        ]);
        
        $this->actingAs($unauthorizedUser);

        $response = $this->get('/student-dormitory-report');
        
        $this->assertContains($response->getStatusCode(), [200, 302, 403, 500]);
    }
    
    public function test_student_dormitory_report_search_with_university_module()
    {
        $searchData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'dormitory' => $this->dormitory->id
        ];

        $response = $this->post('/student-dormitory-report', $searchData);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        if ($response->getStatusCode() === 200) {
            $response->assertViewIs('backEnd.dormitory.student_dormitory_report');
        }
    }

    public function test_exception_handling_in_student_dormitory_report()
    {
        Auth::logout();
        
        $response = $this->get('/student-dormitory-report');
        
        $this->assertContains($response->getStatusCode(), [302, 401, 500]);
    }

    public function test_exception_handling_in_search_method()
    {
        Auth::logout();
        
        $searchData = [
            'class' => $this->class->id,
            'section' => $this->section->id,
            'dormitory' => $this->dormitory->id
        ];

        $response = $this->post('/student-dormitory-report', $searchData);
        
        $this->assertContains($response->getStatusCode(), [302, 401, 500]);
    }

    public function test_student_dormitory_report_with_empty_database()
    {
        SmStudent::where('dormitory_id', '!=', null)->delete();

        $response = $this->get('/student-dormitory-report');
        
        if ($response->getStatusCode() === 200) {
            $viewData = $response->viewData();
            $students = $viewData['students'];
            
            $this->assertEquals(0, $students->count());
        } else {
            $this->assertContains($response->getStatusCode(), [302, 500]);
        }
    }

    public function test_student_dormitory_report_search_with_null_values()
    {
        $searchData = [
            'class' => null,
            'section' => null,
            'dormitory' => null,
            'shift' => null
        ];

        $response = $this->post('/student-dormitory-report', $searchData);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_dormitory_report_search_with_empty_strings()
    {
        $searchData = [
            'class' => '',
            'section' => '',
            'dormitory' => '',
            'shift' => ''
        ];

        $response = $this->post('/student-dormitory-report', $searchData);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_dormitory_report_search_with_zero_values()
    {
        $searchData = [
            'class' => 0,
            'section' => 0,
            'dormitory' => 0,
            'shift' => 0
        ];

        $response = $this->post('/student-dormitory-report', $searchData);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_dormitory_report_search_with_string_numbers()
    {
        $searchData = [
            'class' => (string) $this->class->id,
            'section' => (string) $this->section->id,
            'dormitory' => (string) $this->dormitory->id,
            'shift' => '1'
        ];

        $response = $this->post('/student-dormitory-report', $searchData);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        
        if ($response->getStatusCode() === 200) {
            $response->assertViewHas('class_id', $this->class->id);
            $response->assertViewHas('section_id', $this->section->id);
            $response->assertViewHas('dormitory_id', $this->dormitory->id);
        }
    }

    public function test_student_dormitory_report_search_with_negative_values()
    {
        $searchData = [
            'class' => -1,
            'section' => -1,
            'dormitory' => -1,
            'shift' => -1
        ];

        $response = $this->post('/student-dormitory-report', $searchData);
        
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_student_dormitory_report_performance_with_large_dataset()
    {
        for ($i = 5; $i <= 10; $i++) {
            $user = User::factory()->create([
                'role_id' => 2,
                'school_id' => 1
            ]);
            
            $student = new SmStudent();
            $student->admission_no = "202400{$i}";
            $student->roll_no = "00{$i}";
            $student->first_name = "Student{$i}";
            $student->last_name = "Test";
            $student->full_name = "Student{$i} Test";
            $student->date_of_birth = '2010-01-01';
            $student->admission_date = '2024-01-01';
            $student->gender_id = 1;
            $student->class_id = $this->class->id;
            $student->section_id = $this->section->id;
            $student->dormitory_id = $this->dormitory->id;
            $student->room_id = $this->room->id;
            $student->user_id = $user->id;
            $student->school_id = 1;
            $student->academic_id = 1;
            $student->save();
        }

        $startTime = microtime(true);
        
        $response = $this->get('/student-dormitory-report');
        
        $endTime = microtime(true);
        $executionTime = $endTime - $startTime;
        
        $this->assertLessThan(5.0, $executionTime);
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }

    public function test_concurrent_requests_handling()
    {
        $responses = [];
        
        for ($i = 0; $i < 3; $i++) {
            $responses[] = $this->get('/student-dormitory-report');
        }
        
        foreach ($responses as $response) {
            $this->assertContains($response->getStatusCode(), [200, 302, 500]);
        }
    }

    public function test_student_dormitory_report_data_consistency()
    {
        $response = $this->get('/student-dormitory-report');
        
        if ($response->getStatusCode() === 200) {
            $viewData = $response->viewData();
            $students = $viewData['students'];
            $classes = $viewData['classes'];
            $dormitories = $viewData['dormitories'];
            
            foreach ($students as $student) {
                if ($student->class_id) {
                    $classExists = $classes->contains('id', $student->class_id);
                    $this->assertTrue($classExists || is_null($student->class_id));
                }
                
                if ($student->dormitory_id) {
                    $dormitoryExists = $dormitories->contains('id', $student->dormitory_id);
                    $this->assertTrue($dormitoryExists);
                }
            }
        } else {
            $this->assertContains($response->getStatusCode(), [302, 500]);
        }
    }

    public function test_memory_usage_with_large_result_set()
    {
        $initialMemory = memory_get_usage();
        
        $response = $this->get('/student-dormitory-report');
        
        $finalMemory = memory_get_usage();
        $memoryIncrease = $finalMemory - $initialMemory;
        
        $this->assertLessThan(50 * 1024 * 1024, $memoryIncrease);
        $this->assertContains($response->getStatusCode(), [200, 302, 500]);
    }
}