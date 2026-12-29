<?php

namespace App\Http\Controllers\Admin\StudentInfo;

use App\Exports\AllStudentExport;
use App\Http\Controllers\Admin\Hr\StaffAsParentController;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StudentInfo\SmStudentAdmissionRequest;
use App\Imports\BulkImport;
use App\Models\CustomResultSetting;
use App\Models\Shift;
use App\Models\SmAcademicYear;
use App\Models\SmAssignClassTeacher;
use App\Models\SmBaseSetup;
use App\Models\SmClass;
use App\Models\SmClassTeacher;
use App\Models\SmCustomField;
use App\Models\SmDormitoryList;
use App\Models\SmExamSchedule;
use App\Models\SmExamType;
use App\Models\SmGeneralSettings;
use App\Models\SmLeaveDefine;
use App\Models\SmLibraryMember;
use App\Models\SmMarksGrade;
use App\Models\SmParent;
use App\Models\SmRoute;
use App\Models\SmSchool;
use App\Models\SmSection;
use App\Models\SmStaff;
use App\Models\SmStudent;
use App\Models\SmStudentAttendance;
use App\Models\SmStudentCategory;
use App\Models\SmStudentGroup;
use App\Models\SmStudentPromotion;
use App\Models\SmStudentRegistrationField;
use App\Models\SmStudentTimeline;
use App\Models\SmSubjectAttendance;
use App\Models\SmVehicle;
use App\Models\StudentRecord;
use App\Scopes\StatusAcademicSchoolScope;
use App\Traits\CustomFields;
use App\Traits\DirectFeesAssignTrait;
use App\Traits\FeesAssignTrait;
use App\Traits\NotificationSend;
use App\User;
use Brian2694\Toastr\Facades\Toastr;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\HeadingRowImport;
use Modules\BehaviourRecords\Entities\AssignIncident;
use Modules\BehaviourRecords\Entities\BehaviourRecordSetting;
use Modules\Branch\Entities\Branch;
use Modules\Lead\Entities\Lead;
use Modules\Lead\Entities\LeadCity;
use Modules\Lead\Entities\Source;
use Modules\ParentRegistration\Entities\SmStudentRegistration;
use Modules\Saas\Entities\SmPackagePlan;
use Modules\University\Entities\UnAcademicYear;
use Modules\University\Entities\UnAssignSubject;
use Modules\University\Entities\UnSemesterLabel;
use Modules\University\Entities\UnSubject;
use Modules\University\Entities\UnSubjectAssignStudent;
use Modules\University\Entities\UnSubjectComplete;
use Modules\University\Repositories\Interfaces\UnCommonRepositoryInterface;

class SmStudentAdmissionController extends Controller
{
    use CustomFields;
    use DirectFeesAssignTrait;
    use FeesAssignTrait;
    use NotificationSend;

    public static function loadData()
    {
        $base_setup = SmBaseSetup::get(['id', 'base_setup_name', 'base_group_id']);
        $data['classes'] = SmClass::get(['id', 'class_name']);
        $data['religions'] = $base_setup->where('base_group_id', '=', '2');
        $data['blood_groups'] = $base_setup->where('base_group_id', '=', '3');
        $data['genders'] = $base_setup->where('base_group_id', '=', '1');
        $data['route_lists'] = SmRoute::get(['id', 'title']);
        $data['dormitory_lists'] = SmDormitoryList::get(['id', 'dormitory_name']);
        $data['categories'] = SmStudentCategory::get(['id', 'category_name']);
        $data['groups'] = SmStudentGroup::get(['id', 'group']);
        $data['sessions'] = SmAcademicYear::get(['id', 'year', 'title']);
        $data['custom_fields'] = SmCustomField::where('form_name', 'student_registration')->where('school_id', Auth::user()->school_id)->get();
        $data['staffs'] = SmStaff::where('role_id', '!=', 1)->get(['first_name', 'last_name', 'full_name', 'id', 'user_id', 'parent_id']);
        $data['lead_city'] = [];
        $data['sources'] = [];

        if (moduleStatusCheck('Lead') === true) {
            $data['lead_city'] = LeadCity::where('school_id', auth()->user()->school_id)->get(['id', 'city_name']);
            $data['sources'] = Source::where('school_id', auth()->user()->school_id)->get(['id', 'source_name']);
        }

        if (moduleStatusCheck('University') === true) {
            $data['un_session'] = \Modules\University\Entities\UnSession::where('school_id', auth()->user()->school_id)->get(['id', 'name']);
            $data['un_academic_year'] = UnAcademicYear::where('school_id', auth()->user()->school_id)->get(['id', 'name']);
        }

        session()->forget(['fathers_photo', 'mothers_photo', 'guardians_photo', 'student_photo']);

        return $data;
    }

    public static function staffAsParent(int $staff_id) {}

    public function index()
    {

        /*
        try {
        */
        if (isSubscriptionEnabled() && auth()->user()->school_id !== 1) {
            $active_student = SmStudent::where('school_id', Auth::user()->school_id)->where('active_status', 1)->count();
            if (SmPackagePlan::student_limit() <= $active_student) {
                Toastr::error('Your student limit has been crossed.', 'Failed');

                return redirect()->back();
            }
        }
        $data = static::loadData();
        $data['max_admission_id'] = SmStudent::where('school_id', Auth::user()->school_id)->max('admission_no');
        $data['max_roll_id'] = SmStudent::where('school_id', Auth::user()->school_id)->max('roll_no');

        if (moduleStatusCheck('University')) {
            return view('university::admission.add_student_admission', $data);
        }

        return view('backEnd.studentInformation.student_admission', $data);
        /*
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
        */
    }

    public function store(SmStudentAdmissionRequest $smStudentAdmissionRequest)
    {
        $parentInfo = $smStudentAdmissionRequest->fathers_name || $smStudentAdmissionRequest->fathers_phone || $smStudentAdmissionRequest->mothers_name || $smStudentAdmissionRequest->mothers_phone || $smStudentAdmissionRequest->guardians_email || $smStudentAdmissionRequest->guardians_phone;
        // add student record
        if ($smStudentAdmissionRequest->filled('phone_number') || $smStudentAdmissionRequest->filled('email_address')) {
            $user = User::where('school_id', auth()->user()->school_id)
                ->when($smStudentAdmissionRequest->filled('phone_number') && ! $smStudentAdmissionRequest->email_address, function ($q) use ($smStudentAdmissionRequest): void {
                    $q->where(function ($q) use ($smStudentAdmissionRequest) {
                        return $q->where('phone_number', $smStudentAdmissionRequest->phone_number)->orWhere('username', $smStudentAdmissionRequest->phone_number);
                    });
                })
                ->when($smStudentAdmissionRequest->filled('email_address') && ! $smStudentAdmissionRequest->phone_number, function ($q) use ($smStudentAdmissionRequest): void {
                    $q->where(function ($q) use ($smStudentAdmissionRequest) {
                        return $q->where('email', $smStudentAdmissionRequest->email_address)->orWhere('username', $smStudentAdmissionRequest->email_address);
                    });
                })
                ->when($smStudentAdmissionRequest->filled('email_address') && $smStudentAdmissionRequest->filled('phone_number'), function ($q) use ($smStudentAdmissionRequest): void {
                    $q->where('phone_number', $smStudentAdmissionRequest->phone_number);
                })

                ->first();
            if ($user && $user->role_id === 2) {
                if (moduleStatusCheck('University')) {
                    $model = StudentRecord::query();
                    $studentRecord = universityFilter($model, $smStudentAdmissionRequest)->first();
                } elseif (moduleStatusCheck('Branch')) {
                    $studentRecord = StudentRecord::where('branch_id', $smStudentAdmissionRequest->branch_id)
                        ->where('class_id', $smStudentAdmissionRequest->class)
                        ->where('section_id', $smStudentAdmissionRequest->section)
                        ->where('academic_id', $smStudentAdmissionRequest->session)
                        ->where('student_id', $user->student->id)
                        ->where('school_id', auth()->user()->school_id)
                        ->first();
                } else {
                    $studentRecord = StudentRecord::where('class_id', $smStudentAdmissionRequest->class)
                        ->where('section_id', $smStudentAdmissionRequest->section)
                        ->where('academic_id', $smStudentAdmissionRequest->session)
                        ->where('student_id', $user->student->id)
                        ->where('school_id', auth()->user()->school_id)
                        ->first();
                }
                if (! $studentRecord) {
                    if ($smStudentAdmissionRequest->edit_info === 'yes') {
                        $this->updateStudentInfo($smStudentAdmissionRequest->merge([
                            'id' => $user->student->id,
                        ]));
                    }
                    $this->insertStudentRecord($smStudentAdmissionRequest->merge([
                        'student_id' => $user->student->id,
                    ]));
                    if (moduleStatusCheck('Lead') === true && $smStudentAdmissionRequest->lead_id) {
                        Lead::where('id', $smStudentAdmissionRequest->lead_id)->update(['is_converted' => 1]);
                        Toastr::success('Operation successful', 'Success');

                        return redirect()->route('lead.index');
                    }
                    if ($smStudentAdmissionRequest->has('parent_registration_student_id') && moduleStatusCheck('ParentRegistration') === true) {
                        $registrationStudent = SmStudentRegistration::find($smStudentAdmissionRequest->parent_registration_student_id);
                        if ($registrationStudent) {
                            $registrationStudent->delete();
                        }
                        Toastr::success('Operation successful', 'Success');

                        return redirect()->route('parentregistration.student-list');
                    }
                    Toastr::success('Operation successful', 'Success');

                    return redirect()->back();
                }
                Toastr::warning('Already Enroll', 'Warning');

                return redirect()->back();
            }
        }

        // end student record

        // staff as parent
        $guardians_phone = $smStudentAdmissionRequest->guardians_phone;
        $guardians_email = $smStudentAdmissionRequest->guardians_email;

        $staffAsParentController = new StaffAsParentController();
        $staff = $staffAsParentController->staff($guardians_email, $guardians_phone, $smStudentAdmissionRequest->staff_parent);
        $exitStaffParent = $staffAsParentController->parent($guardians_email, $guardians_phone);
        // end

        $destination = 'public/uploads/student/document/';
        $student_file_destination = 'public/uploads/student/';

        if ($smStudentAdmissionRequest->relation === 'Father') {
            $guardians_photo = session()->get('fathers_photo');
        } elseif ($smStudentAdmissionRequest->relation === 'Mother') {
            $guardians_photo = session()->get('mothers_photo');
        } else {
            $guardians_photo = session()->get('guardians_photo');
        }

        DB::beginTransaction();

        try {

            if (moduleStatusCheck('University')) {
                $academic_year = UnAcademicYear::find($smStudentAdmissionRequest->un_academic_id);
            } else {
                $academic_year = SmAcademicYear::find($smStudentAdmissionRequest->session);
            }

            $currentLanguage = userLanguage();

            $user_stu = new User();
            $user_stu->role_id = 2;
            $user_stu->full_name = $smStudentAdmissionRequest->first_name.' '.$smStudentAdmissionRequest->last_name;
            $user_stu->username = $smStudentAdmissionRequest->phone_number ?: ($smStudentAdmissionRequest->email_address ?: $smStudentAdmissionRequest->admission_number);
            $user_stu->email = $smStudentAdmissionRequest->email_address;
            $user_stu->phone_number = $smStudentAdmissionRequest->phone_number;
            $user_stu->password = Hash::make(123456);
            $user_stu->language = $currentLanguage;
            $user_stu->school_id = Auth::user()->school_id;
            $user_stu->created_at = $academic_year->year.'-01-01 12:00:00';
            if (moduleStatusCheck('Branch')) {
                $user_stu->branch_id = $smStudentAdmissionRequest->branch_id;
            }
            $user_stu->save();
            $user_stu->toArray();

            if (! $smStudentAdmissionRequest->parent_id) {
                $userIdParent = null;
                $hasParent = null;
                if ($smStudentAdmissionRequest->filled('guardians_phone') || $smStudentAdmissionRequest->filled('guardians_email')) {

                    if (! $staff) {
                        $user_parent = new User();
                        $user_parent->role_id = 3;
                        $user_parent->username = $guardians_phone ?: $guardians_email;
                        $user_parent->full_name = $smStudentAdmissionRequest->fathers_name;
                        if (! empty($guardians_email)) {
                            $user_parent->username = $guardians_phone ?: $guardians_email;
                        }

                        $user_parent->email = $guardians_email;
                        $user_parent->phone_number = $guardians_phone;
                        $user_parent->password = Hash::make(123456);
                        $user_parent->language = $currentLanguage;
                        $user_parent->school_id = Auth::user()->school_id;
                        $user_parent->created_at = $academic_year->year.'-01-01 12:00:00';
                        if (moduleStatusCheck('Branch')) {
                            $user_parent->branch_id = $smStudentAdmissionRequest->branch_id;
                        }
                        $user_parent->save();
                        $user_parent->toArray();
                    }

                    $userIdParent = $staff ? $staff->user_id : $user_parent->id;
                }

                if ($parentInfo && ! $smStudentAdmissionRequest->staff_parent) {

                    $parent = new SmParent();
                    $parent->user_id = $staff ? $staff->user_id : $userIdParent;
                    $parent->fathers_name = $smStudentAdmissionRequest->fathers_name;
                    $parent->fathers_mobile = $smStudentAdmissionRequest->fathers_phone;
                    $parent->fathers_occupation = $smStudentAdmissionRequest->fathers_occupation;
                    $parent->fathers_photo = session()->get('fathers_photo') ?? fileUpload($smStudentAdmissionRequest->file('fathers_photo'), $student_file_destination);
                    $parent->mothers_name = $smStudentAdmissionRequest->mothers_name;
                    $parent->mothers_mobile = $smStudentAdmissionRequest->mothers_phone;
                    $parent->mothers_occupation = $smStudentAdmissionRequest->mothers_occupation;
                    $parent->mothers_photo = session()->get('mothers_photo') ?? fileUpload($smStudentAdmissionRequest->file('mothers_photo'), $student_file_destination);
                    $parent->guardians_name = $smStudentAdmissionRequest->guardians_name;
                    $parent->guardians_mobile = $smStudentAdmissionRequest->guardians_phone;
                    $parent->guardians_email = $smStudentAdmissionRequest->guardians_email;
                    $parent->guardians_occupation = $smStudentAdmissionRequest->guardians_occupation;
                    $parent->guardians_relation = $smStudentAdmissionRequest->relation;
                    $parent->relation = $smStudentAdmissionRequest->relationButton;
                    $parent->guardians_photo = $guardians_photo;
                    $parent->guardians_address = $smStudentAdmissionRequest->guardians_address;
                    $parent->is_guardian = $smStudentAdmissionRequest->is_guardian;
                    $parent->school_id = Auth::user()->school_id;
                    $parent->academic_id = $smStudentAdmissionRequest->session;
                    $parent->created_at = $academic_year->year.'-01-01 12:00:00';
                    if (moduleStatusCheck('Branch')) {
                        $parent->branch_id = $smStudentAdmissionRequest->branch_id;
                    }
                    $parent->save();
                    $parent->toArray();
                    $hasParent = $parent->id;
                    if ($staff) {
                        $staff->update(['parent_id' => $hasParent]);
                    }
                }
            } else {
                $parent = SmParent::find($smStudentAdmissionRequest->parent_id);
                $hasParent = $parent->id;
            }

            if ($smStudentAdmissionRequest->staff_parent) {
                $hasParent = $staffAsParentController->staffParentStore($staff, $smStudentAdmissionRequest, $academic_year);
                $staff->update(['parent_id' => $hasParent]);
                $parent = SmParent::find($hasParent);
            }

            $smStudent = new SmStudent();
            $smStudent->user_id = $user_stu->id;
            $smStudent->parent_id = $exitStaffParent ? $exitStaffParent->id : (! $smStudentAdmissionRequest->parent_id ? $hasParent : $smStudentAdmissionRequest->parent_id);
            $smStudent->role_id = 2;
            $smStudent->admission_no = $smStudentAdmissionRequest->admission_number;
            if ($smStudentAdmissionRequest->roll_number) {
                $smStudent->roll_no = $smStudentAdmissionRequest->roll_number;
            }

            $smStudent->first_name = $smStudentAdmissionRequest->first_name;
            $smStudent->last_name = $smStudentAdmissionRequest->last_name;
            $smStudent->full_name = $smStudentAdmissionRequest->first_name.' '.$smStudentAdmissionRequest->last_name;
            $smStudent->gender_id = $smStudentAdmissionRequest->gender;
            $smStudent->date_of_birth = date('Y-m-d', strtotime($smStudentAdmissionRequest->date_of_birth));
            $smStudent->caste = $smStudentAdmissionRequest->caste;
            $smStudent->email = $smStudentAdmissionRequest->email_address;
            $smStudent->mobile = $smStudentAdmissionRequest->phone_number;
            $smStudent->admission_date = date('Y-m-d', strtotime($smStudentAdmissionRequest->admission_date));
            $smStudent->student_photo = session()->get('student_photo') ?? fileUpload($smStudentAdmissionRequest->photo, $student_file_destination);
            $smStudent->bloodgroup_id = $smStudentAdmissionRequest->blood_group;
            $smStudent->religion_id = $smStudentAdmissionRequest->religion;
            $smStudent->height = $smStudentAdmissionRequest->height;
            $smStudent->weight = $smStudentAdmissionRequest->weight;
            $smStudent->current_address = $smStudentAdmissionRequest->current_address;
            $smStudent->permanent_address = $smStudentAdmissionRequest->permanent_address;
            $smStudent->route_list_id = $smStudentAdmissionRequest->route;
            $smStudent->dormitory_id = $smStudentAdmissionRequest->dormitory_name;
            $smStudent->room_id = $smStudentAdmissionRequest->room_number;
            if (moduleStatusCheck('Branch')) {
                $smStudent->branch_id = $smStudentAdmissionRequest->branch_id;
            }

            if (! empty($smStudentAdmissionRequest->vehicle)) {
                $driver = SmVehicle::where('id', '=', $smStudentAdmissionRequest->vehicle)
                    ->select('driver_id')
                    ->first();
                if (! empty($driver)) {
                    $smStudent->vechile_id = $smStudentAdmissionRequest->vehicle;
                    $smStudent->driver_id = $driver->driver_id;
                }
            }

            $smStudent->national_id_no = $smStudentAdmissionRequest->national_id_number;
            $smStudent->local_id_no = $smStudentAdmissionRequest->local_id_number;
            $smStudent->bank_account_no = $smStudentAdmissionRequest->bank_account_number;
            $smStudent->bank_name = $smStudentAdmissionRequest->bank_name;
            $smStudent->previous_school_details = $smStudentAdmissionRequest->previous_school_details;
            $smStudent->aditional_notes = $smStudentAdmissionRequest->additional_notes;
            $smStudent->ifsc_code = $smStudentAdmissionRequest->ifsc_code;
            $this->fillStudentDocuments($smStudent, $smStudentAdmissionRequest, $destination);
            $smStudent->school_id = Auth::user()->school_id;
            if (moduleStatusCheck('University')) {
                $smStudent->un_academic_id = $smStudentAdmissionRequest->un_academic_id ?: getUniversityAcademicId();
            } else {
                $smStudent->academic_id = $smStudentAdmissionRequest->session;
            }
            $smStudent->student_category_id = $smStudentAdmissionRequest->student_category_id;
            $smStudent->student_group_id = $smStudentAdmissionRequest->student_group_id;
            $smStudent->created_at = $academic_year->year.'-01-01 12:00:00';

            if ($smStudentAdmissionRequest->customF) {
                $dataImage = $smStudentAdmissionRequest->customF;
                foreach ($dataImage as $label => $field) {
                    if (is_object($field) && $field ) {
                        $dataImage[$label] = fileUpload($field, 'public/uploads/customFields/');
                    }
                }

                // Custom Field Start
                $smStudent->custom_field_form_name = 'student_registration';
                $smStudent->custom_field = json_encode($dataImage, true);
                // Custom Field End
            }

            // add by abu nayem for lead convert to student
            if (moduleStatusCheck('Lead')) {
                $smStudent->lead_id = $smStudentAdmissionRequest->lead_id;
                $smStudent->lead_city_id = $smStudentAdmissionRequest->lead_city;
                $smStudent->source_id = $smStudentAdmissionRequest->source_id;
            }
            if (moduleStatusCheck('Branch')) {
                $smStudent->branch_id = $smStudentAdmissionRequest->branch_id;
            }

            // end lead convert to student
            $smStudent->save();

            $paren_s = @$parent;
            $childrens = ! empty($paren_s) ? $paren_s?->childrens : null;
            Session::put('childrens', $childrens);

            generateQRCode('student-'.$smStudent->id);
            // instert into student define leave
            $st_role_id = 2;
            $school_id = Auth::user()->school_id;
            $academic_id = moduleStatusCheck('University') ? getUniversityAcademicId() : getAcademicId();
            $user_id = $user_stu->id;

            $existingLeaveDefines = SmLeaveDefine::where('role_id', $st_role_id)
                ->where('school_id', $school_id)
                ->where('academic_id', $academic_id)
                ->get();

            $existingTypes = [];

            foreach ($existingLeaveDefines as $existingLeaveDefine) {
                if (! isset($existingTypes[$existingLeaveDefine->type_id])) {
                    $leaveDefineInstance = new SmLeaveDefine();
                    $leaveDefineInstance->role_id = $st_role_id;
                    $leaveDefineInstance->type_id = $existingLeaveDefine->type_id;
                    $leaveDefineInstance->days = $existingLeaveDefine->days;
                    $leaveDefineInstance->school_id = $school_id;
                    $leaveDefineInstance->user_id = $user_id;

                    if (moduleStatusCheck('University')) {
                        $leaveDefineInstance->un_academic_id = $academic_id;
                    } else {
                        $leaveDefineInstance->academic_id = $academic_id;
                    }
                    if (moduleStatusCheck('Branch')) {
                        $leaveDefineInstance->branch_id = $smStudentAdmissionRequest->branch_id;
                    }
                    $leaveDefineInstance->save();
                    $existingTypes[$existingLeaveDefine->type_id] = true;
                }
            }

            if (! empty($smStudentAdmissionRequest->route) && ! empty($smStudentAdmissionRequest->vehicle)) {
                $data['route'] = $smStudent->route->title;
                $data['vehicle_no'] = $smStudent->vehicle->vehicle_no;
                $this->sent_notifications('Assign_Vehicle', [$user_stu->id], $data, ['Student', 'Parent']);
            }

            if (! empty($smStudentAdmissionRequest->dormitory_name) && ! empty($smStudentAdmissionRequest->room_number)) {
                $data['dormitory'] = $smStudent->dormitory->dormitory_name;
                $data['room'] = $smStudent->room->name;
                $this->sent_notifications('Assign_Dormitory', [$user_stu->id], $data, ['Student', 'Parent']);
            }

            $class_teacher = SmClassTeacher::whereHas('teacherClass', function ($q) use ($smStudentAdmissionRequest): void {
                $q->where('active_status', 1)
                    ->where('class_id', $smStudentAdmissionRequest->class)
                    ->where('section_id', $smStudentAdmissionRequest->section);
            })
                ->where('academic_id', getAcademicId())
                ->where('school_id', auth()->user()->school_id)
                ->first();
            $data['class_id'] = $smStudentAdmissionRequest->class;
            $data['section_id'] = $smStudentAdmissionRequest->section;
            if (! is_null($class_teacher)) {
                $data['teacher_name'] = $class_teacher->teacher->full_name;
                $this->sent_notifications('Student_Admission', (array) $class_teacher->teacher->user_id, $data, ['Teacher']);
            }

            $this->sent_notifications('Student_Admission', [$user_stu->id], $data, ['Student', 'Parent', 'Super admin']);

            $smStudent->toArray();
            if (moduleStatusCheck('Lead') === true) {
                Lead::where('id', $smStudentAdmissionRequest->lead_id)->update(['is_converted' => 1]);
            }

            // insert Into student record
            $this->insertStudentRecord($smStudentAdmissionRequest->merge([
                'student_id' => $smStudent->id,
                'is_default' => 1,

            ]));
            // end insert
            if ($smStudent) {
                $compact['user_email'] = $smStudentAdmissionRequest->email_address;
                $compact['slug'] = 'student';
                $compact['id'] = $smStudent->id;
                @send_mail($smStudentAdmissionRequest->email_address, $smStudentAdmissionRequest->first_name.' '.$smStudentAdmissionRequest->last_name, 'student_login_credentials', $compact);
                @send_sms($smStudentAdmissionRequest->phone_number, 'student_admission', $compact);
            }

            if ($parentInfo && $parent) {
                $compact['user_email'] = $parent->guardians_email;
                $compact['slug'] = 'parent';
                $compact['parent_name'] = $smStudentAdmissionRequest->guardians_name;
                $compact['id'] = $parent->id;
                @send_mail($parent->guardians_email, $smStudentAdmissionRequest->fathers_name, 'parent_login_credentials', $compact);
                @send_sms($smStudentAdmissionRequest->guardians_phone, 'student_admission_for_parent', $compact);
            }

            // add by abu nayem for lead convert to student
            if (moduleStatusCheck('Lead') === true && $smStudentAdmissionRequest->lead_id) {
                $lead = Lead::find($smStudentAdmissionRequest->lead_id);
                $lead->class_id = $smStudentAdmissionRequest->class;
                $lead->section_id = $smStudentAdmissionRequest->section;
                $lead->save();
            }

            // end lead convert to student
            DB::commit();
            if ($smStudentAdmissionRequest->has('parent_registration_student_id') && moduleStatusCheck('ParentRegistration') === true) {
                $registrationStudent = SmStudentRegistration::find($smStudentAdmissionRequest->parent_registration_student_id);
                if ($registrationStudent) {
                    $registrationStudent->delete();
                }
                Toastr::success('Operation successful', 'Success');

                return redirect()->route('parentregistration.student-list');
            }

            if (moduleStatusCheck('Lead') === true && $smStudentAdmissionRequest->lead_id) {
                Toastr::success('Operation successful', 'Success');

                return redirect()->route('lead.index');
            }
            Toastr::success('Operation successful', 'Success');

            return redirect()->back();
        } catch (Exception $exception) {
            DB::rollback();
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back()->withInput();
        }
    }

    public function edit(Request $request, $id)
    {
        /*
        try {
        */
        $data = static::loadData();
        $data['student'] = SmStudent::with('sections')->select('sm_students.*')->find($id);
        $data['siblings'] = SmStudent::where('parent_id', $data['student']->parent_id)->whereNotNull('parent_id')->where('id', '!=', $id)->get();
        $data['custom_filed_values'] = json_decode($data['student']->custom_field);
        if (moduleStatusCheck('University')) {
            return view('university::admission.edit_student_admission', $data);
        }

        return view('backEnd.studentInformation.student_edit', $data);
        /*
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
        */
    }

    public function updateStudentInfo($request, $studentRecord = null)
    {
        $parentInfo = $request->fathers_name || $request->fathers_phone || $request->fathers_occupation || $request->mothers_name || $request->mothers_phone || $request->mothers_occupation || $request->guardians_name || $request->guardians_email || $request->guardians_phone || $request->guardians_occupation || $request->relation;
        
        $student_detail = SmStudent::find($request->id);
        $parentUserId = $student_detail->parents ? $student_detail->parents->user_id : null;

        // custom field validation start
        $validator = Validator::make($request->all(), $this->generateValidateRules('student_registration', $student_detail));
        if ($validator->fails()) {
            $errors = $validator->errors();
            foreach ($errors->all() as $error) {
                Toastr::error(str_replace('custom f.', '', $error), 'Failed');
            }

            return redirect()->back()->withInput();
        }

        // custom field validation End

        $destination = 'public/uploads/student/document/';
        $student_file_destination = 'public/uploads/student/';
        $student = SmStudent::find($request->id);
        if ($request->relation === 'Father') {
            $guardians_photo = fileUpdate($student->parents->guardians_photo, $request->fathers_photo, $student_file_destination);
        } elseif ($request->relation === 'Mother') {
            if ($request->mothers_photo !== null) {
                $guardians_photo = fileUpdate($student->parents->guardians_photo, $request->mothers_photo, $student_file_destination);
            }
        } elseif ($request->guardians_photo !== null) {
            $guardians_photo = fileUpdate($student->parents->guardians_photo, $request->guardians_photo, $student_file_destination);
        }
        DB::beginTransaction();
        try {
            $parent = null;

            $username = $request->phone_number ?: $request->admission_number;
            $phone_number = $request->phone_number;
            $user_stu = $this->add_user($student_detail->user_id, 2, $username, $request->email_address, $phone_number, $request->first_name.' '.$request->last_name);
            $sibling_id = (int)$request->sibling_id;
            if (($sibling_id === 0 || $sibling_id === 1) && ! $request->parent_id) {
                $username = $request->guardians_phone ?: $request->guardians_email;
                $phone_number = $request->guardians_phone;
                if ($request->guardians_phone || $request->guardians_email) {
                    $user_parent = $this->add_user($parentUserId, 3, $username, $request->guardians_email, $phone_number, $request->guardians_name);
                }
            } elseif ($sibling_id === 0 && $request->parent_id) {
                User::destroy($student_detail->parents->user_id);
            } elseif (($sibling_id === 2 || $sibling_id === 1) && $request->parent_id) {
            } elseif ($sibling_id === 2 && ! $request->parent_id) {
                $username = $request->guardians_phone ?: $request->guardians_email;
                $phone_number = $request->guardians_phone;
                if ($request->guardians_phone || $request->guardians_email) {
                    $user_parent = $this->add_user(null, 3, $username, $request->guardians_email, $phone_number, $request->guardians_name);
                }
            }

            if ($sibling_id === 0 && $request->parent_id) {
                SmParent::destroy($student_detail->parent_id);
            } elseif (($sibling_id === 2 || $sibling_id === 1) && $request->parent_id) {
            } elseif ($parentInfo || $student_detail->parent_id) {
                if (($sibling_id === 0 || $sibling_id === 1) && ! $request->parent_id) {
                    // when find parent
                    $parent = $student_detail->parent_id ? SmParent::find($student_detail->parent_id) : new SmParent();
                } elseif ($sibling_id === 2 && ! $request->parent_id) {
                    $parent = new SmParent();
                }

                if ($parent !== null) {
                    $parent->user_id = $user_parent->id ?? null;
                    $parent->fathers_name = $request->fathers_name;
                    $parent->fathers_mobile = $request->fathers_phone;
                    $parent->fathers_occupation = $request->fathers_occupation;
                    if ($request->fathers_photo !== null) {
                        $parent->fathers_photo = fileUpdate($parent->fathers_photo, $request->fathers_photo, $student_file_destination);
                    }

                    $parent->mothers_name = $request->mothers_name;
                    $parent->mothers_mobile = $request->mothers_phone;
                    $parent->mothers_occupation = $request->mothers_occupation;
                    if ($request->mothers_photo !== null) {
                        $parent->mothers_photo = fileUpdate($parent->mothers_photo, $request->mothers_photo, $student_file_destination);
                    }

                    $parent->guardians_name = $request->guardians_name;
                    $parent->guardians_mobile = $request->guardians_phone;
                    $parent->guardians_email = $request->guardians_email;
                    $parent->guardians_occupation = $request->guardians_occupation;
                    $parent->guardians_relation = $request->relation;
                    $parent->relation = $request->relationButton;
                    if ($request->guardians_photo !== null) {
                        $parent->guardians_photo = $guardians_photo;
                    }

                    $parent->guardians_address = $request->guardians_address;
                    $parent->is_guardian = $request->is_guardian;
                    $parent->save();
                }
            }

            $student = SmStudent::find($request->id);
            if (($sibling_id === 0 || $sibling_id === 1) && $request->parent_id== '') {
                $student->parent_id = @$parent->id ?? null;
            } elseif ($sibling_id === 0 && $request->parent_id ) {
                $student->parent_id = $request->parent_id;
            } elseif (($sibling_id === 2 || $sibling_id === 1) && $request->parent_id ) {
                $student->parent_id = $request->parent_id;
            } elseif ($sibling_id === 2 && $request->parent_id== '' && $parent !== null) {
                $student->parent_id = $parent->id;
            }

            $student->user_id = $user_stu->id;

            if (! empty($request->admission_number)) {
                $student->admission_no = $request->admission_number;
            }

            if ($request->roll_number) {
                $student->roll_no = $request->roll_number;
            }

            $student->first_name = $request->first_name;
            $student->last_name = $request->last_name;
            $student->full_name = $request->first_name.' '.$request->last_name;
            $student->gender_id = $request->gender;
            $student->date_of_birth = date('Y-m-d', strtotime($request->date_of_birth));
            $student->age = $request->age;
            $student->caste = $request->caste;
            $student->email = $request->email_address;
            $student->mobile = $request->phone_number;
            $student->admission_date = date('Y-m-d', strtotime($request->admission_date));
            if ($request->photo) {
                $student->student_photo = fileUpdate($student->student_photo, $request->photo, $student_file_destination);
            }

            $student->bloodgroup_id = $request->blood_group;
            $student->religion_id = $request->religion;
            $student->height = $request->height;
            $student->weight = $request->weight;
            $student->current_address = $request->current_address;
            $student->permanent_address = $request->permanent_address;
            $student->student_category_id = $request->student_category_id;
            $student->student_group_id = $request->student_group_id;
            $student->route_list_id = $request->route;
            $student->dormitory_id = $request->dormitory_name;
            $student->room_id = $request->room_number;
            if (! empty($request->vehicle)) {
                $driver = SmVehicle::where('id', '=', $request->vehicle)
                    ->select('driver_id')
                    ->first();
                $student->vechile_id = $request->vehicle;
                $student->driver_id = $driver->driver_id;
            } else {
                $student->vechile_id = null;
                $student->driver_id = null;
            }

            $student->national_id_no = $request->national_id_number;
            $student->local_id_no = $request->local_id_number;
            $student->bank_account_no = $request->bank_account_number;
            $student->bank_name = $request->bank_name;
            $student->previous_school_details = $request->previous_school_details;
            $student->aditional_notes = $request->additional_notes;
            $student->ifsc_code = $request->ifsc_code;
            $this->fillStudentDocuments($student, $request, $destination, true);
            if ($request->customF) {
                $dataImage = $request->customF;
                foreach ($dataImage as $label => $field) {
                    if (is_object($field) && $field ) {
                        $key = '';
                        $maxFileSize = generalSetting()->file_size;
                        $file = $field;
                        $fileSize = filesize($file);
                        $fileSizeKb = ($fileSize / 1000000);
                        if ($fileSizeKb >= $maxFileSize) {
                            Toastr::error('Max upload file size '.$maxFileSize.' Mb is set in system', 'Failed');

                            return redirect()->back();
                        }

                        $file = $field;
                        $key = $file->getClientOriginalName();
                        $file->move('public/uploads/customFields/', $key);
                        $dataImage[$label] = 'public/uploads/customFields/'.$key;
                    }
                }

                // Custom Field Start
                $student->custom_field_form_name = 'student_registration';
                $student->custom_field = json_encode($dataImage, true);
                // Custom Field End
            }

            if (moduleStatusCheck('Lead')) {
                $student->lead_city_id = $request->lead_city;
                $student->source_id = $request->source_id;
            }

            if (! empty($request->route) && ! empty($request->vehicle)) {
                $data['route'] = $student->route->title;
                $data['vehicle_no'] = $student->vehicle->vehicle_no;
                $this->sent_notifications('Assign_Vehicle', [$user_stu->id], $data, ['Student', 'Parent']);
            }

            if (! empty($request->dormitory_name) && ! empty($request->room_number)) {
                $data['dormitory'] = $student->dormitory->dormitory_name;
                $data['room'] = $student->room->name;
                $this->sent_notifications('Assign_Dormitory', [$user_stu->id], $data, ['Student', 'Parent']);
            }

            $student->save();
            if ($studentRecord && generalSetting()->multiple_roll === 0 && $request->roll_number) {
                $studentRecord->update(['roll_no' => $request->roll_number]);
            }

            DB::commit();
        } catch (Exception $exception) {
            DB::rollback();
            \Log::error($exception);
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }

        return null;
    }

    public function update(SmStudentAdmissionRequest $smStudentAdmissionRequest)
    {
        // try {
        
        $academic_id = getAcademicId();
        $studentRecord = StudentRecord::where('student_id', $smStudentAdmissionRequest->id)
            ->where('is_promote', 0)
            ->when(moduleStatusCheck('University') === false, function ($q) use ($academic_id): void {
                $q->where('academic_id', $academic_id);
            })
            ->where('school_id', auth()->user()->school_id)
            ->first();

        if (! $studentRecord) {
            $studentRecord = StudentRecord::where('student_id', $smStudentAdmissionRequest->id)
                ->where('school_id', auth()->user()->school_id)
                ->latest()
                ->first();
        }

        if (generalSetting()->multiple_roll == 0 && $smStudentAdmissionRequest->roll_number && $studentRecord) {
            $exitRoll = StudentRecord::where('class_id', $studentRecord->class_id)
                ->where('section_id', $studentRecord->section_id)
                ->where('roll_no', $smStudentAdmissionRequest->roll_number)
                ->where('is_promote', 0)
                ->when(moduleStatusCheck('University') === false, function ($q) use ($studentRecord, $academic_id): void {
                    $q->where('academic_id', $studentRecord->academic_id ?? $academic_id);
                })
                ->when(moduleStatusCheck('Branch') && $studentRecord->branch_id, function ($q) use ($studentRecord): void {
                    $q->where('branch_id', $studentRecord->branch_id);
                })
                ->where('id', '!=', $studentRecord->id)
                ->where('school_id', auth()->user()->school_id)->first();
            if ($exitRoll) {
                Toastr::error('Sorry! Roll Number Already Exists.', 'Failed');

                return redirect()->route('student_edit', [$smStudentAdmissionRequest->id]);
            }
        }

        $updateResult = $this->updateStudentInfo($smStudentAdmissionRequest, $studentRecord);
        if ($updateResult instanceof \Illuminate\Http\RedirectResponse) {
            return $updateResult;
        }
        
        Toastr::success('Operation successful', 'Success');

        return redirect('student-list');
        
        // } catch (\Throwable $th) {
        //     throw $th;
        //     DB::rollback();
        //     Toastr::error('Operation Failed', 'Failed');
        //     return redirect()->back();
        // }
        
    }

    public function view(Request $request, $id, $type = null)
    {

        /*
        try {
        */
        $next_labels = null;
        $student_detail = SmStudent::withoutGlobalScope(StatusAcademicSchoolScope::class)->find($id);
        $records = $student_detail->allRecords;
        $siblings = SmStudent::where('parent_id', '!=', 0)->where('parent_id', $student_detail->parent_id)->where('id', '!=', $id)->status()->withoutGlobalScope(StatusAcademicSchoolScope::class)->get();
        $exams = SmExamSchedule::where('class_id', $student_detail->class_id)
            ->where('section_id', $student_detail->section_id)
            ->where('school_id', Auth::user()->school_id)
            ->get();

        $academic_year = $student_detail->academicYear;

        $result_setting = CustomResultSetting::where('school_id', auth()->user()->school_id)->where('academic_id', getAcademicId())->get();

        $grades = SmMarksGrade::where('active_status', 1)
            ->where('academic_id', getAcademicId())
            ->where('school_id', Auth::user()->school_id)
            ->get();

        $max_gpa = $grades->max('gpa');

        $fail_gpa = $grades->min('gpa');

        $fail_gpa_name = $grades->where('gpa', $fail_gpa)
            ->first();

        $timelines = SmStudentTimeline::where('staff_student_id', $id)
            ->where('type', 'stu')->where('academic_id', getAcademicId())
            ->where('school_id', Auth::user()->school_id)
            ->get();

        if (! empty($student_detail->vechile_id)) {
            $driver_id = SmVehicle::where('id', '=', $student_detail->vechile_id)->first();
            $driver_info = SmStaff::where('id', '=', $driver_id->driver_id)->first();
        } else {
            $driver_id = '';
            $driver_info = '';
        }

        $exam_terms = SmExamType::where('school_id', Auth::user()->school_id)
            ->where('academic_id', getAcademicId())
            ->get();

        $custom_field_data = $student_detail->custom_field;

        $custom_field_values = is_null($custom_field_data) ? null : json_decode($custom_field_data);
        $sessions = SmAcademicYear::get(['id', 'year', 'title']);

        $now = Carbon::now();
        $year = $now->year;
        $month = $now->month;
        $days = (int) date('t', strtotime("{$now->month}-{$now->year}-01"));
        $studentRecord = StudentRecord::where('student_id', $student_detail->id)
            ->where('academic_id', getAcademicId())
            ->where('school_id', $student_detail->school_id)
            ->get();
        $attendance = SmStudentAttendance::where('student_id', $student_detail->id)
            ->whereIn('academic_id', $studentRecord->pluck('academic_id'))
            ->whereIn('student_record_id', $studentRecord->pluck('id'))
            ->get();

        $subjectAttendance = SmSubjectAttendance::with('student')
            ->whereIn('academic_id', $studentRecord->pluck('academic_id'))
            ->whereIn('student_record_id', $studentRecord->pluck('id'))
            ->where('school_id', $student_detail->school_id)
            ->get();

        $studentBehaviourRecords = (moduleStatusCheck('BehaviourRecords')) ? AssignIncident::where('student_id', $id)->with('incident', 'user', 'academicYear')->get() : null;
        $behaviourRecordSetting = BehaviourRecordSetting::where('id', 1)->first();

        // generate barcode
        generateQRCode('student-'.$student_detail->id);

        if (moduleStatusCheck('University')) {
            $next_labels = null;
            $assinged_exam_types = [];
            if ($student_detail->defaultClass) {
                $next_labels = UnSemesterLabel::where('un_department_id', $student_detail->defaultClass->un_department_id)
                    ->where('un_faculty_id', $student_detail->defaultClass->un_faculty_id)
                    ->whereNotIn('id', $student_detail->studentRecords->pluck('un_semester_label_id')->toArray())->get()->map(function ($item) {
                        return [
                            'id' => $item->id,
                            'name' => $item->name,
                            'title' => $item->semesterDetails->name.'['.$item->academicYearDetails->name.'] '.$item->name,
                        ];
                    });
            }
            $student_id = $student_detail->id;
            $studentDetails = SmStudent::find($student_id);
            $studentRecordDetails = StudentRecord::where('student_id', $student_id);
            $studentRecords = StudentRecord::where('student_id', $student_id)->distinct('un_academic_id')->get();

            return view('backEnd.studentInformation.student_view', compact('timelines', 'student_detail', 'driver_info', 'exams', 'siblings', 'grades', 'academic_year', 'exam_terms', 'max_gpa', 'fail_gpa_name', 'custom_field_values', 'sessions', 'records', 'next_labels', 'type', 'studentRecordDetails', 'studentDetails', 'studentRecords', 'result_setting', 'assinged_exam_types', 'studentBehaviourRecords', 'behaviourRecordSetting'));
        }

        return view('backEnd.studentInformation.student_view', compact('timelines', 'student_detail', 'driver_info', 'exams', 'siblings', 'grades', 'academic_year', 'exam_terms', 'max_gpa', 'fail_gpa_name', 'custom_field_values', 'sessions', 'records', 'next_labels', 'type', 'result_setting', 'attendance', 'subjectAttendance', 'days', 'year', 'month', 'studentBehaviourRecords', 'behaviourRecordSetting'));

        /*
        } catch (\Exception $e) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
        */
    }

    public function studentDetails(Request $request)
    {
        /*
        try {
        */
        $classes = branchWise(SmClass::active()
            ->where('academic_id', getAcademicId())
            ->where('school_id', Auth::user()->school_id)
            ->get());

        $sessions = SmAcademicYear::active()
            ->where('school_id', Auth::user()->school_id)
            ->get();
        $academic_year = moduleStatusCheck('University') ? getUniversityAcademicId() : getAcademicId();
        $branch_id = moduleStatusCheck('Branch') ? userBranch() : null;
        $class_id = null;
        $section_id = null;
        $shift_id = null;
        $name = null;
        $roll_no = null;

        if (generalSetting()->student_grid_view === 1) {
            $user = auth()->user();
            $records = StudentRecord::query()
                ->where('is_promote', 0)
                ->when(moduleStatusCheck('University'), function ($query) use ($academic_year) {
                    $query->where('un_academic_id', $academic_year);
                }, function ($query) use ($academic_year) {
                    $query->where('academic_id', $academic_year);
                })
                ->where('school_id', $user->school_id)
                ->when(moduleStatusCheck('Branch'), function ($query) use ($branch_id): void {
                    $query->where(function ($query) use ($branch_id): void {
                        $query->where('branch_id', $branch_id)
                            ->orWhereNull('branch_id')
                            ->orWhere('branch_id', 0);
                    });
                });
            $student_records = $records
                ->whereHas('student')
                ->pluck('student_id')
                ->unique()
                ->toArray();
            $all_students = SmStudent::with([
                'studentRecords' => function ($query) use ($academic_year): void {
                    if (moduleStatusCheck('University')) {
                        $query->where('un_academic_id', $academic_year);
                    } else {
                        $query->where('academic_id', $academic_year);
                    }
                },
                'studentRecords.class',
                'studentRecords.section',
                'studentRecords.shift',
                'parents:id,fathers_name',
                'gender:id,base_setup_name',
                'category:id,category_name',
            ])
                ->whereIn('id', $student_records)
                ->where('active_status', 1);

            if ($user->role_id === 4 && ! userPermission('student.show-all-student')) {

                $classTeacherIds = SmClassTeacher::where('teacher_id', $user->staff->id)
                    ->pluck('assign_class_teacher_id');

                $assignClassTeacher = branchWise(SmAssignClassTeacher::whereIn('id', $classTeacherIds)->get());

                $all_students->whereHas('studentRecords', function ($q) use ($assignClassTeacher) {
                    $q->whereIn('class_id', $assignClassTeacher->pluck('class_id'))
                        ->whereIn('section_id', $assignClassTeacher->pluck('section_id'));
                });
            }
            $all_students = $all_students->paginate(12);

            if (request()->ajax()) {
                return view(
                    'backEnd.studentInformation.partial.student-grid',
                    compact('all_students')
                )->render();
            }

            return view('backEnd.studentInformation.student_details', [
                'classes' => $classes,
                'sessions' => $sessions,
                'all_students' => $all_students,
                'academic_year' => $academic_year,
                'branch_id' => $branch_id,
                'class_id' => $class_id,
                'section_id' => $section_id,
                'shift_id' => $shift_id,
                'name' => $name,
                'roll_no' => $roll_no,
            ]);
        }

        return view('backEnd.studentInformation.student_details', compact('classes', 'sessions', 'academic_year', 'branch_id', 'class_id', 'section_id', 'shift_id', 'name', 'roll_no'));
        /*
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
        */
    }

    public function settings()
    {
        /*
        try {
        */
        $student_settings = SmStudentRegistrationField::where('school_id', auth()->user()->school_id)->where('active_status', 1)->get()->filter(function ($field): bool {
            return ! $field->admin_section || isMenuAllowToShow($field->admin_section);
        });

        return view('backEnd.studentInformation.student_settings', ['student_settings' => $student_settings]);
        /*
        } catch (Throwable $throwable) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
        */
    }

    public function statusUpdate(Request $request)
    {
        $user = auth()->user();
        $field = SmStudentRegistrationField::where('school_id', $user->school_id)
            ->where('id', $request->filed_id)->firstOrFail();
        if ($field) {
            if ($request->type === 'required') {
                // A field that is always required can never be turned off.
                if ($field->is_system_required) {
                    $field->is_required = 1;
                    $field->is_show = 1;
                    $field->save();
                    Cache::forget('student_field_'.$user->school_id);

                    return response()->json(['error' => 'This field is always required and cannot be turned off.']);
                }

                $field->is_required = (int) $request->field_status;

                // Marking a field as required also enables (shows) it.
                if ((int) $request->field_status === 1) {
                    $field->is_show = 1;
                }
            }

            if ($request->type === 'student') {
                $field->student_edit = $request->field_status;
            }

            if ($request->type === 'parent') {
                $field->parent_edit = $request->field_status;
            }

            $field->save();
            Cache::forget('student_field_'.$user->school_id);

            return response()->json(['message' => 'Operation Success']);
        }

        return response()->json(['error' => 'Operation Failed']);
    }

    public function studentFieldShow(Request $request)
    {
        $user = auth()->user();
        $field = SmStudentRegistrationField::where('school_id', $user->school_id)
            ->where('id', $request->filed_id)->firstOrFail();
        if ($field) {
            // A required field can never be hidden.
            if ((int) $request->field_show === 0 && ($field->is_required == 1 || $field->is_system_required == 1)) {
                return response()->json(['error' => 'Required field cannot be hidden.']);
            }

            $field->is_show = (int) $request->field_show;
            if ((int) $field->is_show === 0) {
                $field->is_required = 0;
                $field->student_edit = 0;
                $field->parent_edit = 0;
            }
            $field->save();
            Cache::forget('student_field_'.$user->school_id);

            return response()->json(['message' => 'Operation Success']);
        }

        return response()->json(['error' => 'Operation Failed']);

    }

    public function updateRecord(Request $request): void
    {
        $this->insertStudentRecord($request);
    }

    public function recordStore(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($input, [
            'session' => 'required',
            'class' => 'required',
            'section' => 'required',
        ]);
        if ($validator->fails()) {
            Toastr::error('Please fill up the required fields', 'Failed');

            return redirect()->back()->withErrors($validator)->withInput();
        }
        /*
        try {
        */
        $exitRoll = null;
        if (moduleStatusCheck('University')) {
            $model = StudentRecord::query();
            $model->where('student_id', $request->student_id);
            $studentRecord = universityFilter($model, $request)->first();
            $pre_record = StudentRecord::where('student_id', $request->student_id)->orderBy('id', 'DESC')->first();
        } else {
            $studentRecord = StudentRecord::where('class_id', $request->class)
                ->where('section_id', $request->section)
                ->where('academic_id', $request->session)
                ->where('student_id', $request->student_id)
                ->where('school_id', auth()->user()->school_id)
                ->when(moduleStatusCheck('Branch'), function ($query) use ($request): void {
                    $query->where('branch_id', $request->branch_id ?: userBranch());
                })
                ->when($request->shift, function ($query, $shift) {
                    return $query->where('shift_id', $shift);
                })
                ->first();

            $pre_record = null;
        }
        if ($studentRecord) {
            Toastr::error('Already Assign', 'Failed');

            return redirect()->back();
        }
        $this->insertStudentRecord($request, $pre_record);

        Toastr::success('Operation successful', 'Success');

        return redirect()->back();
        /*
        } catch (\Throwable $th) {
            throw $th;
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
        */
    }

    public function insertStudentRecord($request, $pre_record = null): void
    {
        $user = auth()->user();

        if (! $request->filled('is_default') || $request->is_default) {
            StudentRecord::when(moduleStatusCheck('University'), function ($query): void {
                $query->where('un_academic_id', getUniversityAcademicId());
            }, function ($query): void {
                $query->where('academic_id', getAcademicId());
            })->where('student_id', $request->student_id)
                ->where('school_id', $user->school_id)->update([
                    'is_default' => 0,
                ]);
        }

        if (generalSetting()->multiple_roll === 0 && $request->roll_number) {

            StudentRecord::where('student_id', $request->student_id)
                ->where('school_id', $user->school_id)
                ->when(moduleStatusCheck('University'), function ($query): void {
                    $query->where('un_academic_id', getUniversityAcademicId());
                }, function ($query): void {
                    $query->where('academic_id', getAcademicId());
                })->update([
                    'roll_no' => $request->roll_number,
                ]);
        }

        if ($request->record_id) {
            $studentRecord = StudentRecord::with('studentDetail')->find($request->record_id);
            $groups = \Modules\Chat\Entities\Group::where([
                'class_id' => $studentRecord->class_id,
                'section_id' => $studentRecord->section_id,
                'shift_id' => $studentRecord->shift_id,
                'academic_id' => $studentRecord->academic_id,
                'school_id' => $studentRecord->school_id,
            ])->get();
            if ($studentRecord->studentDetail) {
                $user = $studentRecord->studentDetail->user;
                if ($user) {
                    foreach ($groups as $group) {
                        removeGroupUser($group, $user->id);
                    }
                }
            }
        } else {
            $studentRecord = new StudentRecord;
        }

        $studentRecord->student_id = $request->student_id;
        if ($request->roll_number) {
            $studentRecord->roll_no = $request->roll_number;
        }

        $studentRecord->is_promote = $request->is_promote ?? 0;
        $studentRecord->is_default = ! $request->filled('is_default') || $request->is_default;

        if (moduleStatusCheck('Lead') === true) {
            $studentRecord->lead_id = $request->lead_id;
        }

        if (moduleStatusCheck('University')) {
            $label = $request->un_semester_label_id
                ? UnSemesterLabel::find($request->un_semester_label_id)
                : null;

            $studentRecord->un_academic_id = $request->un_academic_id
                ?: ($label->un_academic_id ?? getUniversityAcademicId());
            $studentRecord->un_section_id = $request->un_section_id ?: ($label->un_section_id ?? null);
            $studentRecord->un_session_id = $request->un_session_id ?: ($label->un_session_id ?? null);
            $studentRecord->un_department_id = $request->un_department_id ?: ($label->un_department_id ?? null);
            $studentRecord->un_faculty_id = $request->un_faculty_id ?: ($label->un_faculty_id ?? null);
            $studentRecord->un_semester_id = $request->un_semester_id ?: ($label->un_semester_id ?? null);
            $studentRecord->un_semester_label_id = $request->un_semester_label_id;
        } else {
            $studentRecord->class_id = $request->class;
            $studentRecord->section_id = $request->section;
            $studentRecord->shift_id = shiftEnable() ? $request->shift : '';
            $studentRecord->session_id = $request->session;
        }
        if (moduleStatusCheck('Branch')) {
            $studentRecord->branch_id = $request->branch_id ?: userBranch();
        }
        $studentRecord->school_id = $user->school_id;
        $studentRecord->academic_id = $request->session;

        $studentRecord->save();

        if (moduleStatusCheck('University')) {
            $subjectIds = [];
            $this->assignSubjectStudent($studentRecord, $subjectIds, $pre_record);
        }

        if (directFees()) {
            $this->assignDirectFees($studentRecord->id, $studentRecord->class_id, $studentRecord->section_id, null);
        }

        $groups = \Modules\Chat\Entities\Group::where([
            'class_id' => $request->class,
            'section_id' => $request->section,
            'shift_id' => shiftEnable() ? $request->shift : '',
            'academic_id' => $request->session,
            'school_id' => $user->school_id,
        ])->get();
        $student = SmStudent::where('school_id', $user->school_id)->find($request->student_id);

        if ($student) {
            $student->roll_no = $request->roll_number;
            $student->save();
            $user = $student->user;
            foreach ($groups as $group) {
                createGroupUser($group, $user->id, 2, $user->id);
            }
        }
    }

    public function assignClass($id)
    {
        $data['schools'] = SmSchool::get();
        $data['sessions'] = SmAcademicYear::get(['id', 'year', 'title']);
        $data['student_records'] = StudentRecord::where('student_id', $id)->where('active_status', 1)
            ->when(moduleStatusCheck('University'), function ($query): void {
                $query->whereNull('class_id');
            })->get();
        $data['student_detail'] = SmStudent::where('id', $id)->first();
        $data['classes'] = SmClass::get(['id', 'class_name']);
        $data['siblings'] = SmStudent::where('parent_id', $data['student_detail']->parent_id)->whereNotNull('parent_id')->where('id', '!=', $id)->status()->withoutGlobalScope(StatusAcademicSchoolScope::class)->get();

        return view('backEnd.studentInformation.assign_class', $data);
    }

    public function recordEdit($student_id, $record_id)
    {
        $data['schools'] = SmSchool::get();
        $data['record'] = StudentRecord::where('id', $record_id)->first();
        $data['editData'] = $data['record'];
        $data['modelId'] = $data['record'];
        $data['sessions'] = SmAcademicYear::get(['id', 'year', 'title']);
        $data['student_records'] = branchWise(StudentRecord::where('student_id', $student_id)->get());
        $data['student_detail'] = SmStudent::where('id', $student_id)->first();
        $data['classes'] = branchWise(SmClass::get());
        $data['siblings'] = branchWise(SmStudent::where('parent_id', $data['student_detail']->parent_id)->where('id', '!=', $student_id)->status()->withoutGlobalScope(StatusAcademicSchoolScope::class)->get());
        if (moduleStatusCheck('University')) {
            $interface = App::make(UnCommonRepositoryInterface::class);
            $data += $interface->getCommonData($data['record']);
        }

        return view('backEnd.studentInformation.assign_class_edit', $data);
    }

    public function recordUpdate(Request $request)
    {
        /*
        try {
        */
        $user = auth()->user();
        $exitRoll = null;
        if (moduleStatusCheck('University')) {
            $studentRecord = StudentRecord::where('un_faculty_id', $request->un_faculty_id)
                ->where('un_department_id', $request->un_department_id)
                ->where('un_academic_id', $request->un_academic_id)
                ->where('un_semester_id', $request->un_semester_id)
                ->where('un_semester_label_id', $request->un_semester_label_id)
                ->where('un_academic_id', $request->un_academic_id)
                ->where('student_id', $request->student_id)
                ->where('id', '!=', $request->record_id)
                ->where('school_id', $user->school_id)
                ->first();
        } else {
            $studentRecord = StudentRecord::where('class_id', $request->class)
                ->where('section_id', $request->section)
                ->where('academic_id', $request->session)
                ->where('student_id', $request->student_id)
                ->where('id', '!=', $request->record_id)
                ->where('school_id', $user->school_id)
                ->when($request->shift, function ($query, $shift) {
                    return $query->where('shift_id', $shift);
                })
                ->first();
        }
        if ($studentRecord) {
            Toastr::error('Already Assign', 'Failed');

            return redirect()->back();
        }
        $this->insertStudentRecord($request);
        if (directFees() && $studentRecord) {
            $this->assignDirectFees($studentRecord->id, $studentRecord->class_id, $studentRecord->section_id, null);
        } else {
            $studentRecord = StudentRecord::find($request->record_id);
            $this->assignDirectFees($studentRecord->id, $studentRecord->class_id, $studentRecord->section_id, null);
        }

        Toastr::success('Operation successful', 'Success');

        return redirect()->back();
        /*
        } catch (\Throwable $th) {
            throw $th;
            Toastr::error('Operation Failed', 'Failed');
            return redirect()->back();
        }
        */
    }

    public function checkExitStudent(Request $request)
    {
        /*
        try {
        */
        $email = $request->email;
        $phone = $request->phone;
        $student = null;
        if ($email || $phone) {
            $x_student = SmStudent::query();
            if ($email && $phone) {
                $x_student->where('mobile', $phone);
            } elseif ($email) {
                $x_student->where('email', $email);
            } elseif ($phone) {
                $x_student->where('mobile', $phone);
            }

            $student = $x_student->first();
        }

        return response()->json(['student' => $student]);
        /*
        } catch (Exception $exception) {
            return response()->json('', 404);
        }
        */
    }

    public function assignSubjectStudent($studentRecord, $subjectIds = null, $pre_record = null): ?bool
    {

        if (! $studentRecord) {
            return false;
        }

        if ($subjectIds) {
            $assignSubjects = UnSubject::whereIn('id', $subjectIds)
                ->where('school_id', auth()->user()->school_id)
                ->get()->map(function ($item, $key): array {
                    return [
                        'un_subject_id' => $item->id,

                    ];
                });
        } else {
            $assignSubjects = UnAssignSubject::where('un_semester_label_id', $studentRecord->un_semester_label_id)
                ->where('school_id', auth()->user()->school_id)->get()->map(function ($item, $key): array {
                    return [
                        'un_subject_id' => $item->un_subject_id,
                    ];
                });
        }

        if ($assignSubjects) {
            foreach ($assignSubjects as $assignSubject) {
                $studentSubject = new UnSubjectAssignStudent;
                $studentSubject->student_record_id = $studentRecord->id;
                $studentSubject->student_id = $studentRecord->student_id;
                $studentSubject->un_academic_id = $studentRecord->un_academic_id;
                $studentSubject->un_semester_id = $studentRecord->un_semester_id;
                $studentSubject->un_semester_label_id = $studentRecord->un_semester_label_id;
                $studentSubject->un_subject_id = $assignSubject['un_subject_id'];
                $result = $studentSubject->save();
                if ($result) {
                    $this->assignSubjectFees($studentRecord->id, $assignSubject['un_subject_id'], $studentRecord->un_semester_label_id);
                }
            }

            $have_credit = $studentRecord->student->feesCredits->sum('amount');
            if ($have_credit) {
                $this->adjustCreditWithFees($studentRecord->id);
            }
        }

        if ($pre_record) {
            $preSubjects = UnSubjectAssignStudent::where('student_record_id', $pre_record->id)
                ->where('un_semester_label_id', $pre_record->un_semester_label_id)
                ->where('student_id', $pre_record->student_id)
                ->where('un_academic_id', $pre_record->un_academic_id)
                ->where('un_semester_id', $pre_record->un_semester_id)
                ->get();
            foreach ($preSubjects as $preSubject) {
                $result = labelWiseStudentResult($pre_record, $preSubject->un_subject_id);
                $completeSubject = new UnSubjectComplete();
                $completeSubject->student_id = $pre_record->student_id;
                $completeSubject->student_record_id = $pre_record->id;
                $completeSubject->un_semester_label_id = $pre_record->un_semester_label_id;
                $completeSubject->un_subject_id = $preSubject->un_subject_id;
                $completeSubject->un_academic_id = $pre_record->un_academic_id;
                $completeSubject->is_pass = $result['result'];
                $completeSubject->total_mark = $result['total_mark'];
                $completeSubject->save();
            }
        }

        return null;
    }

    public function getSchool(Request $request)
    {
        /*
        try {
        */
        $academic_years = SmAcademicYear::where('school_id', $request->school_id)->get();

        return response()->json([$academic_years]);
        /*
        } catch (Exception $exception) {
            return response()->json('', 404);
        }
        */
    }

    public function deleteRecord(Request $request)
    {
        /*
        try {
        */
        $record = StudentRecord::with('studentDetail')->where('id', $request->record_id)
            ->where('student_id', $request->student_id)
            ->first();
        $type = $request->type ? 'delete' : 'disable';

        // code...

        if ($record && $type === 'delete') {
            $groups = \Modules\Chat\Entities\Group::where([
                'class_id' => $record->class_id,
                'section_id' => $record->section_id,
                'shift_id' => $record->shift_id,
                'academic_id' => $record->academic_id,
                'school_id' => $record->school_id,
            ])->get();
            if ($record->studentDetail) {
                $user = $record->studentDetail->user;
                if ($user) {
                    foreach ($groups as $group) {
                        removeGroupUser($group, $user->id);
                    }
                }
            }
            $record->delete();
        } else {
            $studentMultiRecordController = new StudentMultiRecordController();
            $studentMultiRecordController->deleteRecordCondition($record->student_id, $record->id, $type);
        }

        Toastr::success('Operation successful', 'Success');

        return redirect()->back();
        /*
        } catch (Throwable $throwable) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
        */
    }

    public function importStudent()
    {
        try {
            // start check student limitation for subscription
            if (isSubscriptionEnabled()) {
                $active_student = SmStudent::where('school_id', Auth::user()->school_id)->where('active_status', 1)->count();
                if (SmPackagePlan::student_limit() <= $active_student && saasDomain() !== 'school') {
                    Toastr::error('Your student limit has been crossed.', 'Failed');

                    return redirect()->back();
                }
            }

            // End check student limitation for subscription

            $classes = branchWise(SmClass::active()->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get());
            $genders = SmBaseSetup::where('base_group_id', 1)->where('school_id', Auth::user()->school_id)->get();
            $blood_groups = SmBaseSetup::where('base_group_id', 3)->where('school_id', Auth::user()->school_id)->get();
            $religions = SmBaseSetup::where('base_group_id', 2)->where('school_id', Auth::user()->school_id)->get();
            $sessions = SmAcademicYear::where('school_id', Auth::user()->school_id)->get();

            return view('backEnd.studentInformation.import_student', ['classes' => $classes, 'genders' => $genders, 'blood_groups' => $blood_groups, 'religions' => $religions, 'sessions' => $sessions]);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }

    public function studentBulkStore(Request $request)
    {
        ini_set('max_execution_time', 0);
        $file = $request->file('file');
        $step = $request->get('step', 'upload');

        if ($step === 'upload' || $step === 'map') {
            $validate_rules = [
                'file' => 'required|mimes:csv,xls,xlsx|max:2048',
            ];
        } elseif ($step === 'import') {
            $validate_rules = [
                'index' => ['required', 'array'],
            ];
        } else {
            $validate_rules = [
            ];
        }

        $request->validate($validate_rules, validationMessage($validate_rules));

        $expectedHeaders = [
            'Session',
            'Admission Number',
            'Roll No',
            'First Name',
            'Last Name',
            'Date of Birth',
            'Gender',
            'Caste',
            'Mobile',
            'Email',
            'Admission Date',
            'Blood Group',
            'Height',
            'Weight',
            'Father Name',
            'Father Phone',
            'Father Occupation',
            'Mother Name',
            'Mother Phone',
            'Mother Occupation',
            'Guardian Name',
            'Guardian Relation',
            'Guardian Email',
            'Guardian Phone',
            'Guardian Occupation',
            'Current Address',
            'Bank Account No',
            'Bank Name',
            'National Identification No',
            'Previous School Details',
            'Note',
            'Religion',
        ];

        $requiredHeaders = [
            'admission_number',
            'first_name',
            'last_name',
            'mobile',
            'email',
            'date_of_birth',
            'gender',
            'guardian_email',
        ];
        if (moduleStatusCheck('Branch')) {
            $branch_id = $request->branch_id;
            $branch = Branch::findOrFail($request->branch_id);
        } else {
            $branch_id = '';
            $branch = '';
        }

        if (moduleStatusCheck('University')) {
            $session_id = $request->session_id;
            $faculty_id = $request->faculty_id;
            $dept_id = $request->dept_id;
            $academic_id = $request->academic_id;
            $semester_id = $request->semester_id;
            $semester_label_id = $request->semester_label_id;
            $section_id = $request->section_id;
        } else {
            $session = SmAcademicYear::findOrFail($request->session_id);
            $class = SmClass::findOrFail($request->class_id);
            $section = SmSection::findOrFail($request->section_id);
            if (shiftEnable()) {
                $shift = Shift::findOrFail($request->shift_id);
            } else {
                $shift = '';
            }
        }

        if ($step === 'upload') {
            $headers = (new HeadingRowImport())->toArray($file);

            $headers = $headers[0][0];
            $filteredHeaders = array_filter($headers, fn ($header): bool => ! is_numeric($header));
            $filteredHeaders = array_values($filteredHeaders);
            if (moduleStatusCheck('University')) {
                return view('backEnd.partials.student-import._map', ['filteredHeaders' => $filteredHeaders, 'expectedHeaders' => $expectedHeaders, 'file' => $file, 'session_id' => $session_id, 'faculty_id' => $faculty_id, 'dept_id' => $dept_id, 'academic_id' => $academic_id, 'semester_id' => $semester_id, 'semester_label_id' => $semester_label_id, 'section_id' => $section_id, 'branch_id' => $branch_id, 'branch' => $branch]);
            }

            return view('backEnd.partials.student-import._map', ['filteredHeaders' => $filteredHeaders, 'expectedHeaders' => $expectedHeaders, 'file' => $file, 'session' => $session, 'class' => $class, 'section' => $section, 'shift' => $shift, 'branch_id' => $branch_id, 'branch' => $branch]);

        }
        if ($step === 'map') {
            $allData = Excel::toArray(new BulkImport(), $file)[0];
            $mappedHeaders = json_decode((string) $request->get('headers'));
            $url = route('student_bulk_store');

            if (moduleStatusCheck('University')) {
                return view('backEnd.partials.student-import._import', ['expectedHeaders' => $expectedHeaders, 'allData' => $allData, 'mappedHeaders' => $mappedHeaders, 'url' => $url, 'requiredHeaders' => $requiredHeaders, 'session_id' => $session_id, 'faculty_id' => $faculty_id, 'dept_id' => $dept_id, 'academic_id' => $academic_id, 'semester_id' => $semester_id, 'semester_label_id' => $semester_label_id, 'section_id' => $section_id, 'branch_id' => $branch_id, 'branch' => $branch]);
            }

            return view('backEnd.partials.student-import._import', ['expectedHeaders' => $expectedHeaders, 'allData' => $allData, 'mappedHeaders' => $mappedHeaders, 'url' => $url, 'requiredHeaders' => $requiredHeaders, 'session' => $session, 'class' => $class, 'section' => $section, 'shift' => $shift, 'branch_id' => $branch_id, 'branch' => $branch]);

        }

        if ($step === 'import') {
            DB::beginTransaction();
            try {
                $count = count($request->admission_number);
                $school_id = Auth::user()->school_id;
                $session_id = $request->session_id;
                $branch_id = $request->branch_id ?? null;

                for ($i = 0; $i < $count; $i++) {
                    $admission_number = $request->admission_number[$i];
                    $email = $request->email[$i];
                    $guardian_email = $request->guardian_email[$i];

                    // Admission number uniqueness check
                    if (SmStudent::where('admission_no', $admission_number)->where('school_id', $school_id)->exists()) {
                        Toastr::error("Duplicate admission number: $admission_number", 'Failed');
                        DB::rollBack();

                        return redirect()->back();
                    }

                    // Student email uniqueness
                    if (! empty($email) && SmStudent::where('email', $email)->where('school_id', $school_id)->exists()) {
                        Toastr::error("Duplicate student email: $email", 'Failed');
                        DB::rollBack();

                        return redirect()->back();
                    }

                    // Guardian email uniqueness
                    if (! empty($guardian_email) && SmParent::where('guardians_email', $guardian_email)->where('school_id', $school_id)->exists()) {
                        Toastr::error("Duplicate guardian email: $guardian_email", 'Failed');
                        DB::rollBack();

                        return redirect()->back();
                    }

                    // Subscription limit check
                    if (isSubscriptionEnabled()) {
                        $active_student = SmStudent::where('school_id', auth()->user()->school_id)->count();

                        if (SmPackagePlan::staff_limit() <= $active_student && saasDomain() !== 'school') {
                            DB::rollBack();
                            Toastr::error('Your staff limit has been exceeded.', 'Failed');

                            return redirect()->route('staff_directory');
                        }
                    }

                    // Create Student User
                    $user = new User();
                    $user->role_id = 2;
                    $user->full_name = $request->first_name[$i].' '.$request->last_name[$i];
                    $user->username = $request->mobile[$i] ?? $request->email[$i] ?? $admission_number;
                    $user->email = $email;
                    $user->phone_number = $request->mobile[$i] ?? null;
                    $user->school_id = $school_id;
                    if (moduleStatusCheck('Branch')) {
                        $user->branch_id = $branch_id;
                    }
                    $user->password = Hash::make('123456');
                    $user->save();

                    $user_id = $user->id;

                    // Create Guardian User & Parent
                    $parent_id = null;
                    if (! empty($guardian_email) || ! empty($request->guardian_phone[$i])) {
                        $guardianUser = new User();
                        $guardianUser->role_id = 3;
                        $guardianUser->full_name = $request->father_name[$i] ?? null;
                        $guardianUser->username = $request->guardian_phone[$i] ?? ('par_'.$admission_number);
                        $guardianUser->email = $guardian_email;
                        $guardianUser->password = Hash::make('123456');
                        $guardianUser->school_id = $school_id;
                        if (moduleStatusCheck('Branch')) {
                            $guardianUser->branch_id = $branch_id;
                        }
                        $guardianUser->save();

                        $guardian_user_id = $guardianUser->id;

                        $parent = new SmParent();
                        $parent->user_id = $guardian_user_id;
                        $parent->fathers_name = $request->father_name[$i] ?? null;
                        $parent->fathers_mobile = $request->father_phone[$i] ?? null;
                        $parent->fathers_occupation = $request->father_occupation[$i] ?? null;
                        $parent->mothers_name = $request->mother_name[$i] ?? null;
                        $parent->mothers_mobile = $request->mother_phone[$i] ?? null;
                        $parent->mothers_occupation = $request->mother_occupation[$i] ?? null;
                        $parent->guardians_name = $request->guardian_name[$i] ?? null;
                        $parent->guardians_mobile = $request->guardian_phone[$i] ?? null;
                        $parent->guardians_occupation = $request->guardian_occupation[$i] ?? null;
                        $parent->guardians_address = $request->guardian_address[$i] ?? null;
                        $parent->guardians_email = $guardian_email;
                        $parent->school_id = $school_id;
                        $parent->academic_id = $session_id;
                        if (moduleStatusCheck('Branch')) {
                            $parent->branch_id = $branch_id;
                        }
                        $parent->relation = $request->guardian_relation[$i] ?? null;

                        $relation = match ($request->guardian_relation[$i]) {
                            'F' => 'Father',
                            'M' => 'Mother',
                            default => 'Other',
                        };

                        $parent->guardians_relation = $relation ?? null;
                        $parent->save();

                        $parent_id = $parent->id;
                    }

                    // Format dates from Excel
                    try {
                        $dob = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($request->date_of_birth[$i])->format('Y-m-d');
                        $admission_date = \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($request->admission_date[$i])->format('Y-m-d');
                    } catch (Exception $dateEx) {
                        throw new Exception("Invalid date format at row $i");
                    }

                    // Create Student
                    $student = new SmStudent();
                    $student->user_id = $user_id;
                    $student->parent_id = $parent_id;
                    $student->role_id = 2;
                    $student->admission_no = $admission_number;
                    $student->roll_no = $request->roll_no[$i] ?? null;
                    $student->first_name = $request->first_name[$i] ?? null;
                    $student->last_name = $request->last_name[$i] ?? null;
                    $student->full_name = $request->first_name[$i].' '.$request->last_name[$i];
                    $student->gender_id = $request->gender[$i] ?? null;
                    $student->date_of_birth = $dob;
                    $student->caste = $request->caste[$i] ?? null;
                    $student->email = $email;
                    $student->mobile = $request->mobile[$i] ?? null;
                    $student->admission_date = $admission_date;
                    $student->bloodgroup_id = $request->blood_group[$i] ?? null;
                    $student->height = $request->height[$i] ?? null;
                    $student->weight = $request->weight[$i] ?? null;
                    $student->school_id = $school_id;
                    $student->academic_id = $session_id;
                    if (moduleStatusCheck('Branch')) {
                        $student->branch_id = $branch_id;
                    }
                    $student->save();
                    // Insert Student Record

                    if (moduleStatusCheck('University')) {
                        if (moduleStatusCheck('Branch')) {
                            $recordData = (object) [
                                'un_session_id' => $request->un_session_id,
                                'un_faculty_id' => $request->un_faculty_id,
                                'un_dept_id' => $request->un_dept_id,
                                'un_academic_id' => $request->un_academic_id,
                                'un_semester_id' => $request->un_semester_id,
                                'un_semester_label_id' => $request->un_semester_label_id,
                                'un_section_id' => $request->un_section_id,
                                'student_id' => $student->id,
                                'is_default' => 1,
                                'roll_number' => $request->roll_no[$i],
                                'branch_id' => $branch_id,
                            ];
                        } else {
                            $recordData = (object) [
                                'un_session_id' => $request->un_session_id,
                                'un_faculty_id' => $request->un_faculty_id,
                                'un_dept_id' => $request->un_dept_id,
                                'un_academic_id' => $request->un_academic_id,
                                'un_semester_id' => $request->un_semester_id,
                                'un_semester_label_id' => $request->un_semester_label_id,
                                'un_section_id' => $request->un_section_id,
                                'student_id' => $student->id,
                                'is_default' => 1,
                                'roll_number' => $request->roll_no[$i],
                            ];
                        }

                        $this->insertStudentRecord($recordData);
                    } else {
                        if (moduleStatusCheck('Branch')) {
                            $recordData = StudentRecord::create([
                                'student_id' => $student->id,
                                'class_id' => $request->class_id,
                                'section_id' => $request->section_id,
                                'shift_id' => $request->shift_id,
                                'academic_id' => $request->session_id,
                                'session_id' => $request->session_id,
                                'is_default' => 1,
                                'roll_no' => $request->roll_no[$i],
                                'school_id' => Auth::user()->school_id,
                                'branch_id' => $branch_id,
                            ]);
                        } else {
                            $recordData = StudentRecord::create([
                                'student_id' => $student->id,
                                'class_id' => $request->class_id,
                                'section_id' => $request->section_id,
                                'shift_id' => $request->shift_id,
                                'academic_id' => $request->session_id,
                                'session_id' => $request->session_id,
                                'is_default' => 1,
                                'roll_no' => $request->roll_no[$i],
                                'school_id' => Auth::user()->school_id,
                            ]);
                        }
                    }
                }

                DB::commit();
                Toastr::success('Students imported successfully.', 'Success');

                return redirect()->back();
            } catch (Exception $e) {
                DB::rollBack();
                Toastr::error('Import failed: '.$e->getMessage(), 'Error');

                return redirect()->back();
            }
        }
    }

    // public function ab(Request $request)
    // {

    //     /*
    //         try {
    //         */
    //         DB::beginTransaction();
    //         $path = $request->file('file');
    //         Excel::import(new StudentsImport, $request->file('file'), \Maatwebsite\Excel\Excel::XLSX);
    //         $data = StudentBulkTemporary::where('user_id', Auth::user()->id)->where('email', '!=', '')->get();

    //         $emailCounts = $data->groupBy('email')->map(function ($rows) {
    //             return $rows->count();
    //         });

    //         $duplicateEmails = $emailCounts->filter(function ($count, $row): bool {
    //             return $count > 1;
    //         });

    //         if ($duplicateEmails->isNotEmpty()) {
    //             foreach ($duplicateEmails as $email => $count) {
    //                 toastr()->error('Duplicate email found: '.$email);
    //             }

    //             StudentBulkTemporary::where('user_id', Auth::user()->id)->delete();

    //             return redirect()->back();
    //         }

    //         $data = StudentBulkTemporary::where('user_id', Auth::user()->id)->get();
    //         $shcool_details = SmGeneralSettingss::where('school_id', auth()->user()->school_id)->first();
    //         $school_name = explode(' ', $shcool_details->school_name);
    //         $short_form = '';
    //         foreach ($school_name as $value) {
    //             $ch = mb_str_split($value);
    //             $short_form = $short_form.''.$ch[0];
    //         }

    //         if (! empty($data)) {
    //             foreach ($data as $value) {

    //                 if (isSubscriptionEnabled()) {

    //                     $active_student = SmStudent::where('school_id', Auth::user()->school_id)->where('active_status', 1)->count();

    //                     if (SmPackagePlan::student_limit() <= $active_student && saasDomain() != 'school') {

    //                         DB::commit();
    //                         StudentBulkTemporary::where('user_id', Auth::user()->id)->delete();
    //                         Toastr::error('Your student limit has been crossed.', 'Failed');

    //                         return redirect('student-list');
    //                     }
    //                 }

    //                 $ad_check = SmStudent::where('admission_no', (int) $value->admission_number)->where('school_id', Auth::user()->school_id)->get();
    //                 //  return $ad_check;

    //                 if ($ad_check->count() > 0) {
    //                     if ($value->phone_number || $value->email) {
    //                         $user = User::when($value->phone_number && ! $value->email, function ($q) use ($value): void {
    //                             $q->where('phone_number', $value->phone_number)->orWhere('username', $value->phone_number);
    //                         })
    //                             ->when($value->email && ! $value->phone_number, function ($q) use ($value): void {
    //                                 $q->where('email', $value->email)->orWhere('username', $value->email);
    //                             })
    //                             ->when($value->email && $value->phone_number, function ($q) use ($value): void {
    //                                 $q->where('email', $value->email);
    //                             })->first();
    //                         if ($user && $user->role_id == 2) {
    //                             if (moduleStatusCheck('University')) {
    //                                 $model = StudentRecord::query();
    //                                 $studentRecord = universityFilter($model, $request)->first();
    //                             } else {
    //                                 $studentRecord = StudentRecord::where('class_id', $request->class)
    //                                     ->when($request->shift, function($query) use ($request) {
    //                                         $query->where('shift_id', $request->shift);
    //                                     })
    //                                     ->where('section_id', $request->section)
    //                                     ->where('academic_id', $request->session)
    //                                     ->where('student_id', $user->student->id)
    //                                     ->when(shiftEnable() && !empty($request->shift),function($query) use($request){
    //                                         $query->where('shift_id',$request->shift);
    //                                     })
    //                                     ->where('school_id', auth()->user()->school_id)
    //                                     ->first();
    //                             }

    //                             if (! $studentRecord) {
    //                                 $this->insertStudentRecord($request->merge([
    //                                     'student_id' => $user->student->id,
    //                                     'roll_number' => $request->roll_no,
    //                                 ]));
    //                             }
    //                         }
    //                     }

    //                     DB::rollback();
    //                     StudentBulkTemporary::where('user_id', Auth::user()->id)->delete();
    //                     Toastr::error('Admission number should be unique.', 'Failed');

    //                     return redirect()->back();
    //                 }

    //                 if ($value->email != '') {
    //                     $chk = DB::table('sm_students')->where('email', $value->email)->where('school_id', Auth::user()->school_id)->count();
    //                     if ($chk >= 1) {
    //                         DB::rollback();
    //                         StudentBulkTemporary::where('user_id', Auth::user()->id)->delete();
    //                         Toastr::error('Student Email address should be unique.', 'Failed');

    //                         return redirect()->back();
    //                     }
    //                 }

    //                 if ($value->guardian_email != '') {
    //                     $chk = DB::table('sm_parents')->where('guardians_email', $value->guardian_email)->where('school_id', Auth::user()->school_id)->count();
    //                     if ($chk >= 1) {
    //                         DB::rollback();
    //                         StudentBulkTemporary::where('user_id', Auth::user()->id)->delete();
    //                         Toastr::error('Guardian Email address should be unique.', 'Failed');

    //                         return redirect()->back();
    //                     }
    //                 }

    //                 $parentInfo = $value->father_name || $value->father_phone || $value->mother_name || $value->mother_phone || $value->guardian_email || $value->guardian_phone;
    //                 try {

    //                     if ($value->admission_number == null) {
    //                         continue;
    //                     }

    //                     $academic_year = moduleStatusCheck('University')
    //                         ? UnAcademicYear::find($request->un_session_id) : SmAcademicYear::find($request->session);

    //                     $user_stu = new User();
    //                     $user_stu->role_id = 2;
    //                     $user_stu->full_name = $value->first_name.' '.$value->last_name;
    //                     $user_stu->username = $value->mobile ?: ($value->email ?: $value->admission_number);
    //                     $user_stu->email = $value->email;
    //                     $user_stu->phone_number = $value->mobile ?? null;
    //                     $user_stu->school_id = Auth::user()->school_id;
    //                     $user_stu->password = Hash::make(123456);
    //                     $user_stu->created_at = $academic_year->year.'-01-01 12:00:00';
    //                     $user_stu->save();

    //                     $user_stu->toArray();

    //                     try {
    //                         $userIdParent = null;
    //                         $hasParent = null;
    //                         if ($value->guardian_email || $value->guardian_phone) {
    //                             $user_parent = new User();
    //                             $user_parent->role_id = 3;
    //                             $user_parent->full_name = $value->father_name;

    //                             if (empty($value->guardian_email)) {
    //                                 $data_parent['email'] = 'par_'.$value->admission_number;

    //                                 $user_parent->username = $value->guardian_phone ?: 'par_'.$value->admission_number;
    //                             } else {

    //                                 $data_parent['email'] = $value->guardian_email;

    //                                 $user_parent->username = $value->guardian_phone ?: $value->guardian_email;
    //                             }

    //                             $user_parent->email = $value->guardian_email;

    //                             $user_parent->password = Hash::make(123456);
    //                             $user_parent->school_id = Auth::user()->school_id;

    //                             $user_parent->created_at = $academic_year->year.'-01-01 12:00:00';

    //                             $user_parent->save();
    //                             $user_parent->toArray();
    //                             $userIdParent = $user_parent->id;
    //                         }

    //                         try {
    //                             if ($parentInfo) {
    //                                 $parent = new SmParent();

    //                                 if (
    //                                     $value->relation == 'F' ||
    //                                     $value->guardian_relation == 'F' ||
    //                                     $value->guardian_relation == 'F' ||
    //                                     mb_strtolower($value->guardian_relation) == 'father' ||
    //                                     mb_strtolower($value->guardian_relation) == 'father'
    //                                 ) {
    //                                     $relationFull = 'Father';
    //                                     $relation = 'F';
    //                                 } elseif (
    //                                     $value->relation == 'M' ||
    //                                     $value->guardian_relation == 'M' ||
    //                                     $value->guardian_relation == 'M' ||
    //                                     mb_strtolower($value->guardian_relation) == 'mother' ||
    //                                     mb_strtolower($value->guardian_relation) == 'mother'
    //                                 ) {
    //                                     $relationFull = 'Mother';
    //                                     $relation = 'M';
    //                                 } else {
    //                                     $relationFull = 'Other';
    //                                     $relation = 'O';
    //                                 }

    //                                 $parent->guardians_relation = $relationFull;
    //                                 $parent->relation = $relation;

    //                                 $parent->user_id = $userIdParent;
    //                                 $parent->fathers_name = $value->father_name;
    //                                 $parent->fathers_mobile = $value->father_phone;
    //                                 $parent->fathers_occupation = $value->fathe_occupation;
    //                                 $parent->mothers_name = $value->mother_name;
    //                                 $parent->mothers_mobile = $value->mother_phone;
    //                                 $parent->mothers_occupation = $value->mother_occupation;
    //                                 $parent->guardians_name = $value->guardian_name;
    //                                 $parent->guardians_mobile = $value->guardian_phone;
    //                                 $parent->guardians_occupation = $value->guardian_occupation;
    //                                 $parent->guardians_address = $value->guardian_address;
    //                                 $parent->guardians_email = $value->guardian_email;
    //                                 $parent->school_id = Auth::user()->school_id;
    //                                 $parent->academic_id = $request->session;

    //                                 $parent->created_at = $academic_year->year.'-01-01 12:00:00';

    //                                 $parent->save();
    //                                 $parent->toArray();
    //                                 $hasParent = $parent->id;
    //                             }

    //                             try {
    //                                 $student = new SmStudent();
    //                                 // $student->siblings_id = $value->sibling_id;
    //                                 // $student->class_id = $request->class;
    //                                 // $student->section_id = $request->section;
    //                                 $student->session_id = $request->session;
    //                                 $student->user_id = $user_stu->id;

    //                                 $student->parent_id = $hasParent ? $parent->id : null;
    //                                 $student->role_id = 2;

    //                                 $student->admission_no = $value->admission_number;
    //                                 $student->roll_no = $value->roll_no;
    //                                 $student->first_name = $value->first_name;
    //                                 $student->last_name = $value->last_name;
    //                                 $student->full_name = $value->first_name.' '.$value->last_name;
    //                                 $student->gender_id = $value->gender;
    //                                 $student->date_of_birth = date('Y-m-d', strtotime($value->date_of_birth));
    //                                 $student->caste = $value->caste;
    //                                 $student->email = $value->email;
    //                                 $student->mobile = $value->mobile;
    //                                 $student->admission_date = date('Y-m-d', strtotime($value->admission_date));
    //                                 $student->bloodgroup_id = $value->blood_group;
    //                                 $student->religion_id = $value->religion;
    //                                 $student->height = $value->height;
    //                                 $student->weight = $value->weight;
    //                                 $student->current_address = $value->current_address;
    //                                 $student->permanent_address = $value->permanent_address;
    //                                 $student->national_id_no = $value->national_identification_no;
    //                                 $student->local_id_no = $value->local_identification_no;
    //                                 $student->bank_account_no = $value->bank_account_no;
    //                                 $student->bank_name = $value->bank_name;
    //                                 $student->previous_school_details = $value->previous_school_details;
    //                                 $student->aditional_notes = $value->note;
    //                                 $student->school_id = Auth::user()->school_id;
    //                                 $student->academic_id = $request->session;
    //                                 if (moduleStatusCheck('University')) {

    //                                     $student->un_academic_id = $request->un_academic_id;
    //                                 }

    //                                 $student->created_at = $academic_year->year.'-01-01 12:00:00';
    //                                 $student->save();
    //                                 $this->insertStudentRecord($request->merge([
    //                                     'student_id' => $student->id,
    //                                     'is_default' => 1,
    //                                     'roll_number' => $value->roll_no,
    //                                 ]));

    //                                 $user_info = [];

    //                                 if ($value->email != '') {
    //                                     $user_info[] = ['email' => $value->email, 'username' => $value->email];
    //                                 }

    //                                 if ($value->guardian_email != '') {
    //                                     $user_info[] = ['email' => $value->guardian_email, 'username' => $data_parent['email']];
    //                                 }
    //                             } catch (\Illuminate\Database\QueryException|Exception $e) {
    //                                 DB::rollback();
    //                                 Toastr::error('Operation Failed', 'Failed');

    //                                 return redirect()->back();
    //                             }
    //                         } catch (Exception $e) {
    //                             DB::rollback();
    //                             Toastr::error('Operation Failed', 'Failed');

    //                             return redirect()->back();
    //                         }
    //                     } catch (Exception $e) {
    //                         DB::rollback();
    //                         Toastr::error('Operation Failed', 'Failed');

    //                         return redirect()->back();
    //                     }
    //                 } catch (Exception $e) {
    //                     DB::rollback();
    //                     Toastr::error('Operation Failed', 'Failed');

    //                     return redirect()->back();
    //                 }
    //             }

    //             StudentBulkTemporary::where('user_id', Auth::user()->id)->delete();

    //                 DB::commit();
    //                 Toastr::success('Operation successful', 'Success');
    //                 return redirect()->back();
    //             }
    //         /*
    //         } catch (\Exception $e) {
    //             Toastr::error('Operation Failed', 'Failed');
    //             return redirect()->back();
    //         }
    //         */

    // }

    public function toggleView(Request $request)
    {
        $request->validate([
            'student_grid_view' => 'required|boolean',
        ]);

        try {
            $setting = SmGeneralSettings::first();
            if ($setting) {
                $setting->student_grid_view = $request->student_grid_view;
                $setting->save();
            }

            session()->forget('generalSetting');

            return response()->json(['success' => true]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ]);
        }
    }

    public function studentGrid(Request $request)
    {
        $user = auth()->user();
        $records = StudentRecord::query()
            ->where('is_promote', 0)
            ->where('school_id', $user->school_id);

        if (moduleStatusCheck('University')) {
            $records
                ->when($request->filled('un_academic_id'), fn ($q) => $q->where('un_academic_id', $request->un_academic_id))
                ->when($request->filled('un_faculty_id'), fn ($q) => $q->where('un_faculty_id', $request->un_faculty_id))
                ->when($request->filled('un_department_id'), fn ($q) => $q->where('un_department_id', $request->un_department_id))
                ->when($request->filled('un_session_id'), fn ($q) => $q->where('un_session_id', $request->un_session_id))
                ->when($request->filled('un_semester_label_id'), fn ($q) => $q->where('un_semester_label_id', $request->un_semester_label_id));
        } else {
            $records
                ->when(! $request->academic_year, fn ($q) => $q->where('academic_id', getAcademicId()), fn ($q) => $q->where('academic_id', $request->academic_year))
                ->when($request->section, fn ($q) => $q->where('section_id', $request->section))
                ->when($request->shift_id, fn ($q) => $q->where('shift_id', $request->shift_id))
                ->when($request->class, fn ($q) => $q->where('class_id', $request->class));
        }

        if (generalSetting()->multiple_roll && $request->roll_no) {
            $records->where('roll_no', 'like', '%'.$request->roll_no.'%');
        }

        if ($request->quick_search) {
            $keyword = $request->quick_search;
            $records->whereHas('student', function ($q) use ($keyword) {
                $q->where('full_name', 'like', "%{$keyword}%")
                    ->orWhere('admission_no', 'like', "%{$keyword}%")
                    ->orWhere('roll_no', 'like', "%{$keyword}%")
                    ->orWhere('mobile', 'like', "%{$keyword}%");
            });
        }

        $student_ids = $records->whereHas('student')->pluck('student_id')->unique()->values();

        $all_students = SmStudent::with([
            'studentRecords',
            'studentRecords.class',
            'studentRecords.section',
            'studentRecords.shift',
            'parents:id,fathers_name',
            'gender:id,base_setup_name',
            'category:id,category_name',
        ])
            ->whereIn('id', $student_ids)
            ->where('active_status', 1)
            ->when($request->name, fn ($q) => $q->where('full_name', 'like', '%'.$request->name.'%'));

        if (! generalSetting()->multiple_roll && $request->roll_no) {
            $all_students->where('roll_no', 'like', '%'.$request->roll_no.'%');
        }

        if ($user->role_id === 4 && ! userPermission('student.show-all-student')) {
            $classTeacherIds = SmClassTeacher::where('teacher_id', $user->staff->id)
                ->pluck('assign_class_teacher_id');
            $assignClassTeacher = SmAssignClassTeacher::whereIn('id', $classTeacherIds)->get();
            $all_students->whereHas('studentRecords', function ($q) use ($assignClassTeacher) {
                $q->whereIn('class_id', $assignClassTeacher->pluck('class_id'))
                    ->whereIn('section_id', $assignClassTeacher->pluck('section_id'));
            });
        }

        $all_students = $all_students->paginate(12);

        if ($request->ajax()) {
            return view('backEnd.studentInformation.partial.student-grid', compact('all_students'))->render();
        }

        return view('backEnd.studentInformation.student_details', [
            'all_students' => $all_students,
        ]);
    }

    public function mm()
    {
        return view('backEnd.studentInformation.mm');
    }

    private function fillStudentDocuments(SmStudent $student, Request $request, string $destination, bool $isUpdate = false): void
    {
        for ($i = 1; $i <= 4; $i++) {
            $titleField = "document_title_{$i}";
            $fileField = "document_file_{$i}";

            if (! is_show($fileField)) {
                continue;
            }

            $student->{$titleField} = $request->input($titleField);
            $student->{$fileField} = $isUpdate
                ? fileUpdate($student->{$fileField}, $request->file($fileField), $destination)
                : fileUpload($request->file($fileField), $destination);
        }
    }

    private function add_user($user_id, $role_id, $username, $email, $phone_number, $full_name = null)
    {
        /*
        try {
        */
        $user = $user_id === null ? new User() : User::find($user_id);
        $user->role_id = $role_id;
        $user->username = $username;
        $user->email = $email;
        $user->phone_number = $phone_number;
        if ($full_name) {
            $user->full_name = $full_name;
        }
        $user->save();

        return $user;
        /*
        } catch (\Exception $e) {
            Log::info($e->getMessage());
        }
        */
    }
    public function admissionCheck($val)
    {
        $data = DB::table('sm_students')->where('admission_no', $val)->where('school_id', Auth::user()->school_id)->first();
        if (! is_null($data)) {
            $msg = 'found';
            $status = 200;

            return response()->json($msg, $status);
        }

        $msg = 'not_found';
        $status = 200;

        return response()->json($msg, $status);

    }


    public function admissionCheckUpdate($val, $id)
    {
        $data = DB::table('sm_students')->where('admission_no', $val)->where('school_id', Auth::user()->school_id)->first();

        $student = SmStudent::find($id);

        if (! is_null($data) && $student->admission_no !== $data->admission_no) {
            $msg = 'found';
            $status = 200;

            return response()->json($msg, $status);
        }

        $msg = 'not_found';
        $status = 200;

        return response()->json($msg, $status);

    }


    public function admission()
    {

        try {
            if (isSubscriptionEnabled()) {

                $active_student = SmStudent::where('school_id', Auth::user()->school_id)->where('active_status', 1)->count();

                if (\Modules\Saas\Entities\SmPackagePlan::student_limit() <= $active_student) {

                    Toastr::error('Your student limit has been crossed.', 'Failed');

                    return redirect()->back();
                }
            }

            $max_admission_id = SmStudent::where('school_id', Auth::user()->school_id)->max('admission_no');
            $max_roll_id = SmStudent::where('school_id', Auth::user()->school_id)->max('roll_no');

            $classes = SmClass::where('active_status', '=', '1')->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();

            $religions = SmBaseSetup::where('active_status', '=', '1')->where('base_group_id', '=', '2')->where('school_id', Auth::user()->school_id)->get();
            $blood_groups = SmBaseSetup::where('active_status', '=', '1')->where('base_group_id', '=', '3')->where('school_id', Auth::user()->school_id)->get();
            $genders = SmBaseSetup::where('active_status', '=', '1')->where('base_group_id', '=', '1')->where('school_id', Auth::user()->school_id)->get();
            $route_lists = SmRoute::where('active_status', '=', '1')->where('school_id', Auth::user()->school_id)->get();
            $vehicles = SmVehicle::where('active_status', '=', '1')->where('school_id', Auth::user()->school_id)->get();
            $driver_lists = SmStaff::where([['active_status', '=', '1'], ['role_id', 9]])->where('school_id', Auth::user()->school_id)->get();
            $dormitory_lists = SmDormitoryList::where('active_status', '=', '1')->where('school_id', Auth::user()->school_id)->get();
            $categories = SmStudentCategory::where('school_id', Auth::user()->school_id)->get();
            $groups = SmStudentGroup::where('school_id', Auth::user()->school_id)->get();
            $sessions = SmAcademicYear::where('active_status', '=', '1')->where('school_id', Auth::user()->school_id)->get();

            $custom_fields = SmCustomField::where('form_name', 'student_registration')->get();

            return view('backEnd.studentInformation.student_admission', ['classes' => $classes, 'religions' => $religions, 'blood_groups' => $blood_groups, 'genders' => $genders, 'route_lists' => $route_lists, 'vehicles' => $vehicles, 'dormitory_lists' => $dormitory_lists, 'categories' => $categories, 'groups' => $groups, 'sessions' => $sessions, 'max_admission_id' => $max_admission_id, 'max_roll_id' => $max_roll_id, 'driver_lists' => $driver_lists, 'custom_fields' => $custom_fields]);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function ajaxSectionStudent(Request $request)
    {
        try {
            if (teacherAccess()) {
                $sectionIds = SmAssignSubject::where('class_id', '=', $request->id)
                    ->where('teacher_id', Auth::user()->staff->id)
                    ->where('school_id', Auth::user()->school_id)
                    ->get();
            } else {
                $sectionIds = SmClassSection::where('class_id', '=', $request->id)
                    ->where('school_id', Auth::user()->school_id)
                    ->get();
            }

            $sections = [];
            foreach ($sectionIds as $sectionId) {
                $sections[] = SmSection::where('id', $sectionId->section_id)->select('id', 'section_name')->first();
            }

            return response()->json([$sections]);
        } catch (Exception $exception) {
            return response()->json('', 404);
        }
    }


    public function ajaxSubjectClass(Request $request)
    {
        try {
            if (teacherAccess()) {
                $subjectIds = SmAssignSubject::where('class_id', '=', $request->id)
                    ->where('teacher_id', Auth::user()->staff->id)
                    ->where('school_id', Auth::user()->school_id)
                    ->distinct('subject_id')
                    ->get();
            } else {
                $subjectIds = SmAssignSubject::where('class_id', '=', $request->id)
                    ->where('school_id', Auth::user()->school_id)
                    ->distinct('subject_id')
                    ->get();
            }

            $subjects = [];
            foreach ($subjectIds as $subjectId) {
                $subjects[] = SmSubject::where('id', $subjectId->subject_id)->select('id', 'subject_name')->first();
            }

            return response()->json([$subjects]);
        } catch (Exception $exception) {
            return response()->json('', 404);
        }
    }


    public function studentUpdatePic(Request $request, $id)
    {
        // try {
        $validator = Validator::make($request->all(), [
            'logo_pic' => 'sometimes|required|mimes:jpg,png|max:40000',
            'fathers_photo' => 'sometimes|required|mimes:jpg,png|max:40000',
            'mothers_photo' => 'sometimes|required|mimes:jpg,png|max:40000',
            'guardians_photo' => 'sometimes|required|mimes:jpg,png|max:40000',

        ]);
        if ($validator->fails()) {
            return response()->json(['error' => 'error'], 201);
        }

        try {
            $data = SmStudent::find($id);
            $data_parent = $data->parents;
            if ($request->hasFile('logo_pic')) {

                $file = $request->file('logo_pic');
                $images = Image::make($file)->insert($file);
                $pathImage = 'public/uploads/student/';
                if (! file_exists($pathImage)) {
                    mkdir($pathImage, 0777, true);
                    $name = md5($file->getClientOriginalName().time()).'.'.'png';
                    $images->save('public/uploads/student/'.$name);
                    $imageName = 'public/uploads/student/'.$name;
                    Session::put('student_photo', $imageName);
                } else {
                    $name = md5($file->getClientOriginalName().time()).'.'.'png';
                    if (file_exists(Session::get('student_photo')) || file_exists($data->student_photo)) {
                        File::delete($data->student_photo);
                        File::delete(Session::get('student_photo'));
                    }

                    $images->save('public/uploads/student/'.$name);
                    $imageName = 'public/uploads/student/'.$name;
                    Session::put('student_photo', $imageName);
                }

                $data->student_photo = $imageName;
                $data->save();
            }

            // parent
            if ($request->hasFile('fathers_photo')) {
                $file = $request->file('fathers_photo');
                $images = Image::make($file)->insert($file);
                $pathImage = 'public/uploads/student/';
                if (! file_exists($pathImage)) {
                    mkdir($pathImage, 0777, true);
                    $name = md5($file->getClientOriginalName().time()).'.'.'png';
                    $images->save('public/uploads/student/'.$name);
                    $imageName = 'public/uploads/student/'.$name;
                    // $data->staff_photo =  $imageName;
                    Session::put('fathers_photo', $imageName);
                } else {
                    $name = md5($file->getClientOriginalName().time()).'.'.'png';
                    if (file_exists(Session::get('fathers_photo')) || file_exists($data_parent->fathers_photo)) {
                        File::delete(Session::get('fathers_photo'));
                        File::delete($data_parent->fathers_photo);
                    }

                    $images->save('public/uploads/student/'.$name);
                    $imageName = 'public/uploads/student/'.$name;
                    // $data->fathers_photo =  $imageName;
                    Session::put('fathers_photo', $imageName);
                }

                $data_parent->fathers_photo = session()->get('fathers_photo');
                $data_parent->save();
            }

            // mother
            if ($request->hasFile('mothers_photo')) {
                $file = $request->file('mothers_photo');
                $images = Image::make($file)->insert($file);
                $pathImage = 'public/uploads/student/';
                if (! file_exists($pathImage)) {
                    mkdir($pathImage, 0777, true);
                    $name = md5($file->getClientOriginalName().time()).'.'.'png';
                    $images->save('public/uploads/student/'.$name);
                    $imageName = 'public/uploads/student/'.$name;
                    // $data->staff_photo =  $imageName;
                    Session::put('mothers_photo', $imageName);
                } else {
                    $name = md5($file->getClientOriginalName().time()).'.'.'png';
                    if (file_exists(Session::get('mothers_photo')) || file_exists($data_parent->mothers_photo)) {
                        File::delete(Session::get('mothers_photo'));
                        File::delete($data_parent->mothers_photo);
                    }

                    $images->save('public/uploads/student/'.$name);
                    $imageName = 'public/uploads/student/'.$name;
                    // $data->mothers_photo =  $imageName;
                    Session::put('mothers_photo', $imageName);
                }

                $data_parent->mothers_photo = session()->get('mothers_photo');
                $data_parent->save();
            }

            // guardians_photo
            if ($request->hasFile('guardians_photo')) {
                $file = $request->file('guardians_photo');
                $images = Image::make($file)->insert($file);
                $pathImage = 'public/uploads/student/';
                if (! file_exists($pathImage)) {
                    mkdir($pathImage, 0777, true);
                    $name = md5($file->getClientOriginalName().time()).'.'.'png';
                    $images->save('public/uploads/student/'.$name);
                    $imageName = 'public/uploads/student/'.$name;
                    // $data->staff_photo =  $imageName;
                    Session::put('guardians_photo', $imageName);
                } else {
                    $name = md5($file->getClientOriginalName().time()).'.'.'png';
                    if (file_exists(Session::get('guardians_photo')) || file_exists($data_parent->guardians_photo)) {
                        File::delete(Session::get('guardians_photo'));
                        File::delete($data_parent->guardians_photo);
                    }

                    $images->save('public/uploads/student/'.$name);
                    $imageName = 'public/uploads/student/'.$name;
                    // $data->guardians_photo =  $imageName;
                    Session::put('guardians_photo', $imageName);
                }

                $data_parent->guardians_photo = session()->get('guardians_photo');
                $data_parent->save();
            }

            return response()->json('success', 200);
        } catch (Exception $exception) {
            return response()->json(['error' => 'error'], 201);
        }
    }


    public function academicYearGetClass(Request $request)
    {
        try {
            $academic_year = SmAcademicYear::select('id')->where('school_id', Auth::user()->school_id)->where('id', $request->id)->first();

            $classes = SmClass::where('active_status', '=', '1')
                ->where('academic_id', $academic_year->id)
                ->where('school_id', Auth::user()->school_id)
                ->withoutGlobalScope(StatusAcademicSchoolScope::class)
                ->get(['class_name', 'id']);

            return response()->json($classes);
        } catch (Exception $exception) {
            return response()->json('', 404);
        }
    }


    public function ajaxSectionSibling(Request $request)
    {
        try {
            $sectionIds = SmClassSection::where('class_id', '=', $request->id)->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();

            $sibling_sections = [];
            foreach ($sectionIds as $sectionId) {
                $sibling_sections[] = SmSection::find($sectionId->section_id);
            }

            return response()->json([$sibling_sections]);
        } catch (Exception $exception) {
            return response()->json('', 404);
        }
    }


    public function ajaxSiblingInfo(Request $request)
    {
        try {
            if ($request->id == '') {
                $siblings = SmStudent::where('class_id', '=', $request->class_id)->where('section_id', '=', $request->section_id)->where('active_status', 1)->where('school_id', Auth::user()->school_id)->get();
            } else {
                $siblings = SmStudent::where('class_id', '=', $request->class_id)->where('section_id', '=', $request->section_id)->where('active_status', 1)->where('id', '!=', $request->id)->where('school_id', Auth::user()->school_id)->get();
            }

            return response()->json($siblings);
        } catch (Exception $exception) {
            return response()->json('', 404);
        }
    }


    public function ajaxSiblingInfoDetail(Request $request)
    {
        try {
            $sibling_detail = SmStudent::find($request->id);
            $parent_detail = $sibling_detail->parents;

            return response()->json([$sibling_detail, $parent_detail]);
        } catch (Exception $exception) {
            return response()->json('', 404);
        }
    }


    public function ajaxGetVehicle(Request $request)
    {

        try {
            $vehicle_detail = SmAssignVehicle::where('route_id', $request->id)->first();
            $vehicles = explode(',', $vehicle_detail->vehicle_id);
            $vehicle_info = [];
            foreach ($vehicles as $vehicle) {
                $vehicle_info[] = SmVehicle::find($vehicle[0]);
            }

            return response()->json([$vehicle_info]);
        } catch (Exception $exception) {

            return response()->json('', 404);
        }
    }


    public function ajaxVehicleInfo(Request $request)
    {
        try {
            $vehivle_detail = SmVehicle::find($request->id);

            return response()->json([$vehivle_detail]);
        } catch (Exception $exception) {
            return response()->json('', 404);
        }
    }


    public function ajaxRoomDetails(Request $request)
    {
        try {
            $room_details = SmRoomList::where('dormitory_id', '=', $request->id)->where('school_id', Auth::user()->school_id)->get();
            $rest_rooms = [];
            foreach ($room_details as $room_detail) {
                $count_room = SmStudent::where('room_id', $room_detail->id)->count();
                if ($count_room < $room_detail->number_of_bed) {
                    $rest_rooms[] = $room_detail;
                }
            }

            return response()->json([$rest_rooms]);
        } catch (Exception $exception) {
            return response()->json('', 404);
        }
    }


    public function ajaxGetRollId(Request $request)
    {

        try {
            $max_roll = SmStudent::where('class_id', $request->class)
                ->where('section_id', $request->section)
                ->where('school_id', Auth::user()->school_id)
                ->max('roll_no');
            // return $max_roll;
            $max_roll = $max_roll == '' ? 1 : $max_roll + 1;

            return response()->json([$max_roll]);
        } catch (Exception $exception) {
            return response()->json('', 404);
        }
    }


    public function studentStore(Request $request)
    {
        // custom field validation start
        $validator = Validator::make($request->all(), $this->generateValidateRules('student_registration'));
        if ($validator->fails()) {
            $errors = $validator->errors();
            foreach ($errors->all() as $error) {
                Toastr::error(str_replace('custom f.', '', $error), 'Failed');
            }

            return redirect()->back()->withInput();
        }

        $is_duplicate = SmStudent::where('school_id', Auth::user()->school_id)
            ->where('admission_no', $request->admission_number)
            ->first();

        if ($is_duplicate) {
            Toastr::error('Duplicate admission number found!', 'Failed');

            return redirect()->back()->withInput();
        }

        if ($request->guardians_phone ) {
            $is_duplicate = SmParent::where('school_id', Auth::user()->school_id)
                ->where('guardians_mobile', $request->guardians_phone)
                ->first();

            if ($is_duplicate) {

                Toastr::error('Duplicate guardian mobile number found!', 'Failed');

                return redirect()->back()->withInput();
            }
        }

        $document_file_1 = '';
        if ($request->file('document_file_1') ) {
            $maxFileSize = SmGeneralSettings::first('file_size')->file_size;
            $file = $request->file('document_file_1');
            $fileSize = filesize($file);
            $fileSizeKb = ($fileSize / 1000000);
            if ($fileSizeKb >= $maxFileSize) {
                Toastr::error('Max upload file size '.$maxFileSize.' Mb is set in system', 'Failed');

                return redirect()->back();
            }

            $file = $request->file('document_file_1');
            $document_file_1 = fileUpload($file, 'public/uploads/student/document/');
        }

        $document_file_2 = '';
        if ($request->file('document_file_2') ) {
            $maxFileSize = SmGeneralSettings::first('file_size')->file_size;
            $file = $request->file('document_file_2');
            $fileSize = filesize($file);
            $fileSizeKb = ($fileSize / 1000000);
            if ($fileSizeKb >= $maxFileSize) {
                Toastr::error('Max upload file size '.$maxFileSize.' Mb is set in system', 'Failed');

                return redirect()->back();
            }

            $file = $request->file('document_file_2');
            $document_file_2 = fileUpload($file, 'public/uploads/student/document/');
        }

        $document_file_3 = '';
        if ($request->file('document_file_3') ) {
            $maxFileSize = SmGeneralSettings::first('file_size')->file_size;
            $file = $request->file('document_file_3');
            $fileSize = filesize($file);
            $fileSizeKb = ($fileSize / 1000000);
            if ($fileSizeKb >= $maxFileSize) {
                Toastr::error('Max upload file size '.$maxFileSize.' Mb is set in system', 'Failed');

                return redirect()->back();
            }

            $file = $request->file('document_file_3');
            $document_file_3 = fileUpload($file, 'public/uploads/student/document/');
        }

        $document_file_4 = '';
        if ($request->file('document_file_4') ) {
            $maxFileSize = SmGeneralSettings::first('file_size')->file_size;
            $file = $request->file('document_file_4');
            $fileSize = filesize($file);
            $fileSizeKb = ($fileSize / 1000000);
            if ($fileSizeKb >= $maxFileSize) {
                Toastr::error('Max upload file size '.$maxFileSize.' Mb is set in system', 'Failed');

                return redirect()->back();
            }

            $file = $request->file('document_file_4');
            $document_file_4 = fileUpload($file, 'public/uploads/student/document/');
        }

        if ($request->relation == 'Father') {
            $guardians_photo = '';
            if ($request->file('fathers_photo') ) {
                $guardians_photo = Session::get('fathers_photo');
            }
        } elseif ($request->relation == 'Mother') {
            $guardians_photo = '';
            if ($request->file('mothers_photo') ) {
                $guardians_photo = Session::get('mothers_photo');
            }
        } elseif ($request->relation == 'Other') {
            $guardians_photo = '';
            if ($request->file('guardians_photo') ) {
                $guardians_photo = Session::get('guardians_photo');
            }
        }

        // $get_admission_number = SmStudent::where('school_id',Auth::user()->school_id)->max('admission_no') + 1;

        $shcool_details = generalSetting();
        $school_name = explode(' ', $shcool_details->school_name);
        $short_form = '';
        foreach ($school_name as $value) {
            $ch = mb_str_split($value);
            $short_form = $short_form.''.$ch[0];
        }

        DB::beginTransaction();

        try {
            $academic_year = SmAcademicYear::find($request->session);
            $user_stu = new User();
            $user_stu->role_id = 2;
            $user_stu->full_name = $request->first_name.' '.$request->last_name;
            $user_stu->username = $request->admission_number;
            $user_stu->email = $request->email_address;
            $user_stu->password = Hash::make(123456);
            $user_stu->school_id = Auth::user()->school_id;
            $user_stu->created_at = $academic_year->year.'-01-01 12:00:00';
            $user_stu->save();
            $user_stu->toArray();

            try {
                if ($request->parent_id == '') {
                    $user_parent = new User();
                    $user_parent->role_id = 3;
                    $user_parent->full_name = $request->fathers_name;
                    if (! empty($request->guardians_email)) {
                        $data_parent['email'] = $request->guardians_email;
                        $user_parent->username = $request->guardians_email;
                    }

                    $user_parent->email = $request->guardians_email;
                    $user_parent->password = Hash::make(123456);
                    $user_parent->school_id = Auth::user()->school_id;
                    $user_parent->created_at = $academic_year->year.'-01-01 12:00:00';
                    $user_parent->save();
                    $user_parent->toArray();
                }

                try {
                    if ($request->parent_id == '') {
                        $parent = new SmParent();
                        $parent->user_id = $user_parent->id;
                        $parent->fathers_name = $request->fathers_name;
                        $parent->fathers_mobile = $request->fathers_phone;
                        $parent->fathers_occupation = $request->fathers_occupation;
                        if (Session::get('fathers_photo') != '') {
                            $parent->fathers_photo = Session::get('fathers_photo');
                        }

                        $parent->mothers_name = $request->mothers_name;
                        $parent->mothers_mobile = $request->mothers_phone;
                        $parent->mothers_occupation = $request->mothers_occupation;
                        if (Session::get('mothers_photo') != '') {
                            $parent->mothers_photo = Session::get('mothers_photo');
                        }

                        $parent->guardians_name = $request->guardians_name;
                        $parent->guardians_mobile = $request->guardians_phone;
                        $parent->guardians_email = $request->guardians_email;
                        $parent->guardians_occupation = $request->guardians_occupation;
                        $parent->guardians_relation = $request->relation;
                        $parent->relation = $request->relationButton;
                        if ($guardians_photo ) {
                            $parent->guardians_photo = $guardians_photo;
                        }

                        $parent->guardians_address = $request->guardians_address;
                        $parent->is_guardian = $request->is_guardian;
                        $parent->school_id = Auth::user()->school_id;
                        $parent->academic_id = $request->session;
                        $parent->created_at = $academic_year->year.'-01-01 12:00:00';
                        $parent->save();
                        $parent->toArray();
                    }

                    try {
                        $smStudent = new SmStudent();
                        // $student->siblings_id = $request->sibling_id;
                        $smStudent->class_id = $request->class;
                        $smStudent->section_id = $request->section;
                        $smStudent->session_id = $request->session;
                        $smStudent->user_id = $user_stu->id;
                        $smStudent->parent_id = empty($request->parent_id) ?  $parent->id : $request->parent_id;
                        $smStudent->role_id = 2;
                        $smStudent->admission_no = $request->admission_number;
                        $smStudent->roll_no = $request->roll_number;
                        $smStudent->first_name = $request->first_name;
                        $smStudent->last_name = $request->last_name;
                        $smStudent->full_name = $request->first_name.' '.$request->last_name;
                        $smStudent->gender_id = $request->gender;
                        $smStudent->date_of_birth = date('Y-m-d', strtotime($request->date_of_birth));
                        $smStudent->caste = $request->caste;
                        $smStudent->email = $request->email_address;
                        $smStudent->mobile = $request->phone_number;
                        $smStudent->admission_date = date('Y-m-d', strtotime($request->admission_date));
                        if (Session::get('student_photo') ) {
                            $smStudent->student_photo = Session::get('student_photo');
                        }

                        if (@$request->blood_group ) {
                            $smStudent->bloodgroup_id = $request->blood_group;
                        }

                        if (@$request->religion ) {
                            $smStudent->religion_id = $request->religion;
                        }

                        $smStudent->height = $request->height;
                        $smStudent->weight = $request->weight;
                        $smStudent->current_address = $request->current_address;
                        $smStudent->permanent_address = $request->permanent_address;
                        if (@$request->route ) {
                            $smStudent->route_list_id = $request->route;
                        }

                        if (@$request->dormitory_name ) {
                            $smStudent->dormitory_id = $request->dormitory_name;
                        }

                        if (@$request->room_number ) {
                            $smStudent->room_id = $request->room_number;
                        }

                        // $driver_id=SmVehicle::where('id','=',$request->vehicle)->first();
                        if (! empty($request->vehicle)) {
                            $driver = SmVehicle::where('id', '=', $request->vehicle)
                                ->select('driver_id')
                                ->first();
                            if (! empty($driver)) {
                                $smStudent->vechile_id = $request->vehicle;
                                $smStudent->driver_id = $driver->driver_id;
                            }
                        }

                        // $student->driver_name = $request->driver_name;
                        // $student->driver_phone_no = $request->driver_phone;
                        $smStudent->national_id_no = $request->national_id_number;
                        $smStudent->local_id_no = $request->local_id_number;
                        $smStudent->bank_account_no = $request->bank_account_number;
                        $smStudent->bank_name = $request->bank_name;
                        $smStudent->previous_school_details = $request->previous_school_details;
                        $smStudent->aditional_notes = $request->additional_notes;
                        $smStudent->ifsc_code = $request->ifsc_code;
                        $smStudent->document_title_1 = $request->document_title_1;
                        $smStudent->document_file_1 = $document_file_1;
                        $smStudent->document_title_2 = $request->document_title_2;
                        $smStudent->document_file_2 = $document_file_2;
                        $smStudent->document_title_3 = $request->document_title_3;
                        $smStudent->document_file_3 = $document_file_3;
                        $smStudent->document_title_4 = $request->document_title_4;
                        $smStudent->document_file_4 = $document_file_4;
                        $smStudent->school_id = Auth::user()->school_id;
                        $smStudent->academic_id = $request->session;
                        $smStudent->student_category_id = $request->student_category_id;
                        $smStudent->student_group_id = $request->student_group_id;
                        $smStudent->created_at = $academic_year->year.'-01-01 12:00:00';

                        // Custom Field Start
                        if ($request->customF) {
                            $dataImage = $request->customF;
                            foreach ($dataImage as $label => $field) {
                                if (is_object($field)) {
                                    $key = '';
                                    $maxFileSize = SmGeneralSettings::first('file_size')->file_size;
                                    $file = $field;
                                    $fileSize = filesize($file);
                                    $fileSizeKb = ($fileSize / 1000000);
                                    if ($fileSizeKb >= $maxFileSize) {
                                        Toastr::error('Max upload file size '.$maxFileSize.' Mb is set in system', 'Failed');

                                        return redirect()->back();
                                    }

                                    $file = $field;
                                    $dataImage[$label] = fileUpload($file, 'public/uploads/customFields/');
                                }
                            }

                            $smStudent->custom_field_form_name = 'student_registration';
                            $smStudent->custom_field = json_encode($dataImage, true);
                        }

                        $smStudent->save();
                        $smStudent->toArray();

                        if ($smStudent) {
                            $compact['user_email'] = $request->email_address;
                            $compact['slug'] = 'student';
                            $compact['id'] = $smStudent->id;
                            @send_mail($request->email_address, $request->first_name.' '.$request->last_name, 'student_login_credentials', $compact);
                            @send_sms($request->phone_number, 'student_admission', $compact);
                        }

                        if ($request->parent_id ) {
                            $parent = SmParent::find($request->parent_id);
                        }

                        $user_info = [];
                        $emailTemplete = SmsTemplate::where('school_id', auth()->user()->school_id)->first();
                        if ($smStudent) {
                            $user_info[] = ['email' => $request->email_address, 'name' => $smStudent->full_name, 'id' => $smStudent->id, 'slug' => 'student'];
                        }

                        if ($parent) {
                            $compact['user_email'] = $parent->guardians_email;
                            $compact['slug'] = 'parent';
                            $compact['id'] = $parent->id;
                            @send_mail($parent->guardians_email, $request->fathers_name, 'parent_login_credentials', $compact);
                            @send_sms($request->guardians_phone, 'student_admission_for_parent', $compact);
                        }

                        DB::commit();
                        // session null
                        Session::put('student_photo', '');
                        Session::put('fathers_photo', '');
                        Session::put('mothers_photo', '');
                        Session::put('guardians_photo', '');

                        try {
                            $systemSetting = SmGeneralSettings::select('school_name', 'email')
                                ->where('school_id', Auth::user()->school_id)->first();
                            $systemEmail = SmEmailSetting::where('school_id', Auth::user()->school_id)->first();
                            $system_email = $systemEmail->from_email;
                            $school_name = $systemSetting->school_name;
                            $sender['system_email'] = $system_email;
                            $sender['school_name'] = $school_name;
                            try {
                                foreach ($user_info as $info) {
                                    $compact['data'] = $info;

                                    send_mail($info['email'], $info['name'], 'Login Details', 'backEnd.studentInformation.user_credential');
                                }
                            } catch (Exception $e) {

                                Log::info($e->getMessage());
                            }
                        } catch (Exception $e) {

                            Toastr::success('Operation successful', 'Success');

                            return redirect('student-list');
                        }

                        Toastr::success('Operation successful', 'Success');

                        return redirect()->back();
                    } catch (Exception $e) {

                        DB::rollback();
                        Toastr::error('Operation Failed', 'Failed');

                        return redirect()->back();
                    }
                } catch (Exception $e) {

                    DB::rollback();
                    Toastr::error('Operation Failed', 'Failed');

                    return redirect()->back();
                }
            } catch (Exception $e) {

                DB::rollback();
                Toastr::error('Operation Failed', 'Failed');

                return redirect()->back();
            }
        } catch (Exception $exception) {

            DB::rollback();
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function admissionPic(Request $request)
    {
        try {
            $validator = Validator::make($request->all(), [
                'logo_pic' => 'sometimes|required|mimes:jpg,png|max:40000',
            ]);
            if ($validator->fails()) {
                return response()->json(['error' => 'error'], 201);
            }

            $smStudent = new SmStudent();
            $smParent = new SmParent();
            if ($request->hasFile('logo_pic')) {
                $file = $request->file('logo_pic');
                $images = Image::make($file)->insert($file);
                $pathImage = 'public/uploads/student/';
                if (! file_exists($pathImage)) {
                    mkdir($pathImage, 0777, true);
                    $name = md5($file->getClientOriginalName().time()).'.'.'png';
                    $images->save('public/uploads/student/'.$name);
                    $imageName = 'public/uploads/student/'.$name;
                    // $data->staff_photo =  $imageName;
                    Session::put('student_photo', $imageName);
                } else {
                    $name = md5($file->getClientOriginalName().time()).'.'.'png';
                    if (file_exists(Session::get('student_photo'))) {
                        File::delete(Session::get('student_photo'));
                    }

                    $images->save('public/uploads/student/'.$name);
                    $imageName = 'public/uploads/student/'.$name;
                    // $data->student_photo =  $imageName;
                    Session::put('student_photo', $imageName);
                }
            }

            // parent
            if ($request->hasFile('fathers_photo')) {
                $file = $request->file('fathers_photo');
                $images = Image::make($file)->insert($file);
                $pathImage = 'public/uploads/student/';
                if (! file_exists($pathImage)) {
                    mkdir($pathImage, 0777, true);
                    $name = md5($file->getClientOriginalName().time()).'.'.'png';
                    $images->save('public/uploads/student/'.$name);
                    $imageName = 'public/uploads/student/'.$name;
                    // $data->staff_photo =  $imageName;
                    Session::put('fathers_photo', $imageName);
                } else {
                    $name = md5($file->getClientOriginalName().time()).'.'.'png';
                    if (file_exists(Session::get('fathers_photo'))) {
                        File::delete(Session::get('fathers_photo'));
                    }

                    $images->save('public/uploads/student/'.$name);
                    $imageName = 'public/uploads/student/'.$name;
                    // $data->fathers_photo =  $imageName;
                    Session::put('fathers_photo', $imageName);
                }
            }

            // mother
            if ($request->hasFile('mothers_photo')) {
                $file = $request->file('mothers_photo');
                $images = Image::make($file)->insert($file);
                $pathImage = 'public/uploads/student/';
                if (! file_exists($pathImage)) {
                    mkdir($pathImage, 0777, true);
                    $name = md5($file->getClientOriginalName().time()).'.'.'png';
                    $images->save('public/uploads/student/'.$name);
                    $imageName = 'public/uploads/student/'.$name;
                    // $data->staff_photo =  $imageName;
                    Session::put('mothers_photo', $imageName);
                } else {
                    $name = md5($file->getClientOriginalName().time()).'.'.'png';
                    if (file_exists(Session::get('mothers_photo'))) {
                        File::delete(Session::get('mothers_photo'));
                    }

                    $images->save('public/uploads/student/'.$name);
                    $imageName = 'public/uploads/student/'.$name;
                    // $data->mothers_photo =  $imageName;
                    Session::put('mothers_photo', $imageName);
                }
            }

            // guardians_photo
            if ($request->hasFile('guardians_photo')) {
                $file = $request->file('guardians_photo');
                $images = Image::make($file)->insert($file);
                $pathImage = 'public/uploads/student/';
                if (! file_exists($pathImage)) {
                    mkdir($pathImage, 0777, true);
                    $name = md5($file->getClientOriginalName().time()).'.'.'png';
                    $images->save('public/uploads/student/'.$name);
                    $imageName = 'public/uploads/student/'.$name;
                    // $data->staff_photo =  $imageName;
                    Session::put('guardians_photo', $imageName);
                } else {
                    $name = md5($file->getClientOriginalName().time()).'.'.'png';
                    if (file_exists(Session::get('guardians_photo'))) {
                        File::delete(Session::get('guardians_photo'));
                    }

                    $images->save('public/uploads/student/'.$name);
                    $imageName = 'public/uploads/student/'.$name;
                    // $data->guardians_photo =  $imageName;
                    Session::put('guardians_photo', $imageName);
                }
            }

            return response()->json('success', 200);
        } catch (Exception $exception) {
            return response()->json(['error' => 'error'], 201);
        }
    }


    public function getClassBySchool($schoolId)
    {
        return $classes = SmClass::active()
            ->where('academic_id', getAcademicId())
            ->where('school_id', $schoolId)
            ->pluck('class_name', 'id');
    }


    public function studentDetailsSearch(Request $request)
    {
        $request->validate([
            'class' => 'required',
            'academic_year' => 'required',
        ]);
        try {
            $students = SmStudent::query();
            $students->where('active_status', 1);
            if ($request->class ) {
                $students->where('class_id', $request->class);
            }

            if ($request->section ) {
                $students->where('section_id', $request->section);
            }

            if ($request->academic_year ) {
                $students->where('academic_id', $request->academic_year);
            }

            if ($request->name ) {
                $students->where('full_name', 'like', '%'.$request->name.'%');
            }

            if ($request->roll_no ) {
                $students->where('roll_no', 'like', '%'.$request->roll_no.'%');
            }

            $students = $students->with('class', 'section', 'parents', 'section', 'gender', 'category')
                ->where('school_id', Auth::user()->school_id)
                ->paginate(12);

            $classes = SmClass::active()
                ->where('academic_id', getAcademicId())
                ->where('school_id', Auth::user()->school_id)
                ->get();

            $sessions = SmAcademicYear::where('school_id', Auth::user()->school_id)->get();

            $sections = '';

            if ($request->class) {
                $sections = SmClassSection::with('sectionName')
                    ->where('class_id', $request->class)
                    ->where('active_status', 1)
                    ->where('academic_id', getAcademicId())
                    ->where('school_id', Auth::user()->school_id)
                    ->get();
            }

            $class_id = $request->class;
            $name = $request->name;
            $roll_no = $request->roll_no;
            $academic = $request->academic_year;
            $section_id = $request->section;

            return view('backEnd.studentInformation.student_details', ['students' => $students, 'all_students' => $students, 'sections' => $sections, 'academic' => $academic, 'section_id' => $section_id, 'classes' => $classes, 'class_id' => $class_id, 'name' => $name, 'roll_no' => $roll_no, 'sessions' => $sessions]);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed '.$exception->getMessage(), 'Failed');

            return redirect()->back();
        }
    }


    public function studentView(Request $request, $id)
    {

        try {
            if (checkAdmin() == true) {
                $student_detail = SmStudent::find($id);
            } else {
                $student_detail = SmStudent::where('id', $id)->where('school_id', Auth::user()->school_id)->first();
            }

            $siblings = SmStudent::where('parent_id', $student_detail->parent_id)
                ->where('active_status', 1)
                ->where('academic_id', getAcademicId())
                ->where('id', '!=', $student_detail->id)
                ->where('school_id', Auth::user()->school_id)->get();

            $optional_subject_setup = SmClassOptionalSubject::where('class_id', '=', $student_detail->class_id)->first();
            $student_optional_subject = SmOptionalSubjectAssign::where('student_id', $student_detail->id)->where('session_id', '=', $student_detail->session_id)->first();

            $vehicle = DB::table('sm_vehicles')->where('id', $student_detail->vehicle_id)->first();
            // return $vehicle;
            $fees_assigneds = SmFeesAssign::where('student_id', $id)->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();
            //  return $fees_assigneds;
            $fees_discounts = SmFeesAssignDiscount::where('student_id', $id)->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();
            // $documents = SmStudentDocument::where('student_staff_id', $id)->where('type', 'stu')->where('academic_id', getAcademicId())->where('school_id',Auth::user()->school_id)->get();
            $documents = SmStudentDocument::where('student_staff_id', $id)->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();

            $timelines = SmStudentTimeline::where('staff_student_id', $id)->where('type', 'stu')->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();

            $exams = SmExamSchedule::where('class_id', $student_detail->class_id)->where('section_id', $student_detail->section_id)->where('school_id', Auth::user()->school_id)->get();

            $academic_year = SmAcademicYear::where('id', $student_detail->session_id)->first();

            $siblings = SmStudent::where('parent_id', $student_detail->parent_id)
                ->where('active_status', 1)
                ->where('academic_id', getAcademicId())
                ->where('id', '!=', $student_detail->id)
                ->where('school_id', Auth::user()->school_id)
                ->get();

            $optional_subject_setup = SmClassOptionalSubject::where('class_id', '=', $student_detail->class_id)->first();

            $student_optional_subject = SmOptionalSubjectAssign::where('student_id', $student_detail->id)
                ->where('session_id', '=', $student_detail->session_id)
                ->first();

            $vehicle = DB::table('sm_vehicles')
                ->where('id', $student_detail->vehicle_id)
                ->first();

            $fees_assigneds = SmFeesAssign::where('student_id', $id)
                ->where('academic_id', getAcademicId())
                ->where('school_id', Auth::user()->school_id)
                ->get();

            $fees_discounts = SmFeesAssignDiscount::where('student_id', $id)
                ->where('academic_id', getAcademicId())
                ->where('school_id', Auth::user()->school_id)
                ->get();

            $documents = SmStudentDocument::where('student_staff_id', $id)
                ->where('academic_id', getAcademicId())
                ->where('school_id', Auth::user()->school_id)
                ->get();

            $timelines = SmStudentTimeline::where('staff_student_id', $id)
                ->where('type', 'stu')->where('academic_id', getAcademicId())
                ->where('school_id', Auth::user()->school_id)
                ->get();

            $exams = SmExamSchedule::where('class_id', $student_detail->class_id)
                ->where('section_id', $student_detail->section_id)
                ->where('school_id', Auth::user()->school_id)
                ->get();

            $academic_year = SmAcademicYear::where('id', $student_detail->session_id)
                ->first();

            $grades = SmMarksGrade::where('active_status', 1)
                ->where('academic_id', getAcademicId())
                ->where('school_id', Auth::user()->school_id)
                ->get();

            $maxgpa = SmMarksGrade::where('active_status', 1)
                ->where('academic_id', getAcademicId())
                ->where('school_id', Auth::user()->school_id)
                ->max('gpa');

            $failgpa = SmMarksGrade::where('active_status', 1)
                ->where('academic_id', getAcademicId())
                ->where('school_id', Auth::user()->school_id)
                ->min('gpa');

            $failgpaname = SmMarksGrade::where('active_status', 1)
                ->where('academic_id', getAcademicId())
                ->where('school_id', Auth::user()->school_id)
                ->where('gpa', $failgpa)
                ->first();

            if (! empty($student_detail->vechile_id)) {
                $driver_id = SmVehicle::where('id', '=', $student_detail->vechile_id)->first();
                $driver_info = SmStaff::where('id', '=', $driver_id->driver_id)->first();
            } else {
                $driver_id = '';
                $driver_info = '';
            }

            $exam_terms = SmExamType::where('school_id', Auth::user()->school_id)
                ->where('academic_id', getAcademicId())
                ->get();

            $leave_details = SmLeaveRequest::where('staff_id', $student_detail->user_id)
                ->where('role_id', 2)
                ->where('active_status', 1)
                ->where('academic_id', getAcademicId())
                ->where('school_id', Auth::user()->school_id)
                ->get();

            $custom_field_data = $student_detail->custom_field;

            $custom_field_values = is_null($custom_field_data) ? null : json_decode($custom_field_data);

            return view('backEnd.studentInformation.student_view', ['student_detail' => $student_detail, 'driver_info' => $driver_info, 'fees_assigneds' => $fees_assigneds, 'fees_discounts' => $fees_discounts, 'exams' => $exams, 'documents' => $documents, 'timelines' => $timelines, 'siblings' => $siblings, 'grades' => $grades, 'academic_year' => $academic_year, 'exam_terms' => $exam_terms, 'leave_details' => $leave_details, 'optional_subject_setup' => $optional_subject_setup, 'student_optional_subject' => $student_optional_subject, 'maxgpa' => $maxgpa, 'failgpaname' => $failgpaname, 'custom_field_values' => $custom_field_values, 'academic_history' => $academic_history, 'transections' => $transections]);
        } catch (Exception $exception) {

            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function uploadDocument(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($input, [
            'photo' => 'sometimes|nullable|mimes:pdf,doc,docx,jpg,jpeg,png',
        ]);

        if ($validator->fails()) {
            Toastr::error('Invalid Upload File', 'Failed');

            return redirect()->back()->with(['studentDocuments' => 'active']);
        }

        if (empty($request->title) || empty($request->file('photo'))) {
            Toastr::error('Invalid Data', 'Failed');

            return redirect()->back()->with(['studentDocuments' => 'active']);
        }

        try {
            if ($request->file('photo')  && $request->title ) {

                $document_photo = '';
                if ($request->file('photo') ) {
                    $maxFileSize = SmGeneralSettings::first('file_size')->file_size;
                    $file = $request->file('photo');
                    $fileSize = filesize($file);
                    $fileSizeKb = ($fileSize / 1000000);
                    if ($fileSizeKb >= $maxFileSize) {
                        Toastr::error('Max upload file size '.$maxFileSize.' Mb is set in system', 'Failed');

                        return redirect()->back();
                    }

                    $file = $request->file('photo');
                    $document_photo = fileUpload($file, 'public/uploads/student/document/');
                }

                $smStudentDocument = new SmStudentDocument();
                $smStudentDocument->title = $request->title;
                $smStudentDocument->student_staff_id = $request->student_id;
                $smStudentDocument->type = 'stu';
                $smStudentDocument->file = $document_photo;
                $smStudentDocument->school_id = Auth::user()->school_id;
                $smStudentDocument->academic_id = getAcademicId();
                $smStudentDocument->save();
            }

            Toastr::success('Document uploaded successfully', 'Success');

            return redirect()->back()->with(['studentDocuments' => 'active']);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back()->with(['studentDocuments' => 'active']);
        }
    }


    public function deleteDocument($id)
    {
        try {
            // $document = SmStudentDocument::find($id);
            if (checkAdmin() == true) {
                $document = SmStudentDocument::find($id);
            } else {
                $document = SmStudentDocument::where('id', $id)->where('school_id', Auth::user()->school_id)->first();
            }

            if ($document->file ) {
                unlink($document->file);
            }

            $result = SmStudentDocument::destroy($id);
            Toastr::success('Operation successful', 'Success');

            return redirect()->back()->with(['studentDocuments' => 'active']);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back()->with(['studentDocuments' => 'active']);
        }
    }


    public function deleteStudentDocument(Request $request)
    {

        try {
            $student_detail = SmStudent::where('id', $request->student_id)->first();

            if ($request->doc_id == 1) {
                if ($student_detail->document_file_1 ) {
                    unlink($student_detail->document_file_1);
                }

                $student_detail->document_title_1 = null;
                $student_detail->document_file_1 = null;
            } elseif ($request->doc_id == 2) {
                if ($student_detail->document_file_2 ) {
                    unlink($student_detail->document_file_2);
                }

                $student_detail->document_title_2 = null;
                $student_detail->document_file_2 = null;
            } elseif ($request->doc_id == 3) {
                if ($student_detail->document_file_3 ) {
                    unlink($student_detail->document_file_3);
                }

                $student_detail->document_title_3 = null;
                $student_detail->document_file_3 = null;
            } elseif ($request->doc_id == 4) {
                if ($student_detail->document_file_4 ) {
                    unlink($student_detail->document_file_4);
                }

                $student_detail->document_title_4 = null;
                $student_detail->document_file_4 = null;
            }

            $student_detail->save();
            Toastr::success('Operation successful', 'Success');

            return redirect()->back()->with(['studentDocuments' => 'active']);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back()->with(['studentDocuments' => 'active']);
        }
    }


    public function studentUploadDocument(Request $request)
    {
        try {
            $request->validate([
                'title' => 'required',
                'photo' => 'required|mimes:pdf,doc,docx,jpg,jpeg,png,txt',
            ]);
            if ($request->file('photo')  && $request->title ) {
                $document_photo = '';
                if ($request->file('photo') ) {
                    $maxFileSize = SmGeneralSettings::first('file_size')->file_size;
                    $file = $request->file('photo');
                    $fileSize = filesize($file);
                    $fileSizeKb = ($fileSize / 1000000);
                    if ($fileSizeKb >= $maxFileSize) {
                        Toastr::error('Max upload file size '.$maxFileSize.' Mb is set in system', 'Failed');

                        return redirect()->back();
                    }

                    $file = $request->file('photo');
                    $document_photo = fileUpload($file, 'public/uploads/student/document/');
                }

                $smStudentDocument = new SmStudentDocument();
                $smStudentDocument->title = $request->title;
                $smStudentDocument->student_staff_id = $request->student_id;
                $smStudentDocument->type = 'stu';
                $smStudentDocument->file = $document_photo;
                $smStudentDocument->school_id = Auth::user()->school_id;
                $smStudentDocument->academic_id = getAcademicId();
                $smStudentDocument->save();
            }
        } catch (Exception $exception) {
            Toastr::error('Input Fields Were Empty', 'Failed');

            return redirect()->back()->with(['studentDocuments' => 'active']);
        }

        Toastr::success('Operation successful', 'Success');

        return redirect()->back()->with(['studentDocuments' => 'active']);
    }


    public function studentTimelineStore(Request $request)
    {
        $request->validate([
            'document_file_4' => 'sometimes|nullable|mimes:pdf,doc,docx,jpg,jpeg,png,txt',
        ]);
        if (! $request->title) {
            Toastr::warning('Title Required', 'Warning');

            return redirect()->back()->with(['studentTimeline' => 'active']);
        }

        try {
            if ($request->title ) {

                $document_photo = '';
                if ($request->file('document_file_4') ) {
                    $maxFileSize = SmGeneralSettings::first('file_size')->file_size;
                    $file = $request->file('document_file_4');
                    $fileSize = filesize($file);
                    $fileSizeKb = ($fileSize / 1000000);
                    if ($fileSizeKb >= $maxFileSize) {
                        Toastr::error('Max upload file size '.$maxFileSize.' Mb is set in system', 'Failed');

                        return redirect()->back();
                    }

                    $file = $request->file('document_file_4');
                    $document_photo = fileUpload($file, 'public/uploads/student/timeline/');
                }

                $smStudentTimeline = new SmStudentTimeline();
                $smStudentTimeline->staff_student_id = $request->student_id;
                $smStudentTimeline->type = 'stu';
                $smStudentTimeline->title = $request->title;
                $smStudentTimeline->date = date('Y-m-d', strtotime($request->date));
                $smStudentTimeline->description = $request->description;
                if (property_exists($request, 'visible_to_student') && $request->visible_to_student !== null) {
                    $smStudentTimeline->visible_to_student = $request->visible_to_student;
                }

                $smStudentTimeline->file = $document_photo;
                $smStudentTimeline->school_id = Auth::user()->school_id;
                $smStudentTimeline->academic_id = getAcademicId();
                $smStudentTimeline->save();
            }

            $data['studentTimeline'] = 'active';
            $data['type'] = 'studentTimeline';
            Toastr::success('Operation successful', 'Success');

            return redirect()->back()->with($data);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back()->with(['studentTimeline' => 'active']);
        }
    }


    public function deleteTimeline($id)
    {
        try {
            $document = SmStudentTimeline::find($id);
            if ($document->file ) {
                unlink($document->file);
            }

            $staff_student_id = $document->staff_student_id;
            $result = SmStudentTimeline::destroy($id);

            return redirect()->back()->with(['studentTimeline' => 'active']);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function studentDelete(Request $request)
    {

        try {
            $tables = \App\Support\tableList::getTableList('student_id', $request->id);
            try {
                $student_detail = SmStudent::find($request->id);
                $siblings = SmStudent::where('parent_id', $student_detail->parent_id)
                    ->where('school_id', Auth::user()->school_id)
                    ->get();

                DB::beginTransaction();
                $student = SmStudent::find($request->id);
                $student->active_status = 0;
                $student->save();

                $student_user = User::find($student_detail->user_id);
                $student_user->active_status = 0;
                $student_user->save();
                $compact['slug'] = 'student';
                $compact['user_email'] = $student_detail->email;

                @send_sms($student_detail->phone_number, 'user_login_permission', $compact);

                $library_member = SmLibraryMember::where('student_staff_id', @$student_user->id)->first();

                if ($library_member) {
                    $library_member->active_status = 0;
                    $library_member->save();
                }
                $parent = SmParent::find($student_detail->parent_id);
                $isStaff = staffByUserId($parent->user_id);

                if (count($siblings) == 1) {
                    $parent->active_status = 0;
                    $parent->save();
                    $compact['slug'] = 'parent';
                    $compact['user_email'] = @$parent->guardians_email;
                    @send_sms($parent->guardians_mobile, 'user_login_permission', $compact);
                }

                $student_user = User::find($student_detail->user_id);
                $student_user->active_status = 0;
                $student_user->save();

                if (count($siblings) == 1) {
                    $parent_user = User::find($student_detail->parents->user_id);
                    if (empty($isStaff) && !empty($parent_user)) {
                        $parent_user->active_status = 0;
                        $parent_user->save();
                    }
                }

                if($student_detail->studentRecord){
                    $class_teacher = SmClassTeacher::whereHas('teacherClass', function ($q) use ($student_detail): void {
                        $q->where('active_status', 1)
                            ->where('class_id', $student_detail->studentRecord->class_id)
                            ->where('section_id', $student_detail->studentRecord->section_id);
                    })
                        ->where('academic_id', getAcademicId())
                        ->where('school_id', auth()->user()->school_id)
                        ->first();
                }else{
                    $class_teacher=null;
                }

                $data['class_id'] = $request->class;
                $data['section_id'] = $request->section;
                if ($class_teacher !== null && $class_teacher->teacher) {
                    $data['teacher_name'] = $class_teacher->teacher->full_name;
                    $this->sent_notifications('Enable/Disable_Student', [$class_teacher->teacher->user_id], $data, ['Teacher']);
                }

                $this->sent_notifications('Enable/Disable_Student', [$student_detail->user_id], $data, ['Student', 'Parent']);

                DB::commit();
                if ($student_detail) {
                    Toastr::success('Operation successful', 'Success');

                    return redirect()->back();
                }
                Toastr::error('Operation Failed', 'Failed');
                return redirect()->back();

            } catch (\Illuminate\Database\QueryException $e) {
                $msg = 'This data already used in  : '.$tables.' Please remove those data first';
                Toastr::error($msg, 'Failed');
                return redirect()->back();
            } catch (Exception $e) {
                DB::rollback();
                Toastr::error('Operation Failed', 'Failed');
                return redirect()->back();
            }
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function SearchMultipleSection(Request $request)
    {
        $sectionIds = SmClassSection::where('class_id', '=', $request->id)->where('school_id', Auth::user()->school_id)->get();

        return response()->json([$sectionIds]);
    }


    public function studentPromoteCustomStore(Request $request)
    {

        $input = $request->all();
        $validator = Validator::make($input, [
            'promote_session' => 'required',
            'promote_class' => 'required',
            'promote_section' => 'required',
        ]);
        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $current_session = $request->current_session;
            $current_class = $request->current_class;
            $UpYear = SmAcademicYear::find($current_session);

            $exams = SmExamType::where('active_status', 1)
                ->where('id', getAcademicId())
                ->where('school_id', Auth::user()->school_id)
                ->get();
            $Upsessions = SmAcademicYear::active()->whereYear('created_at', '>', date('Y', strtotime($UpYear->year)).' 00:00:00')
                ->where('school_id', Auth::user()->school_id)->get();
            $sessions = SmAcademicYear::active()->where('id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();
            $classes = SmClass::active()->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();
            $promot_year = SmAcademicYear::find($request->promote_session);

            if ($request->promote_class == '' || $request->promote_session == '') {
                $students = SmStudent::where('class_id', '=', $request->promote_class)->where('session_id', '=', $request->promote_session)
                    ->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();

                Session::flash('message-danger', 'Something went wrong, please try again');

                return view('backEnd.studentInformation.student_promote_custom', ['exams' => $exams, 'Upsessions' => $Upsessions, 'sessions' => $sessions, 'classes' => $classes, 'students' => $students, 'current_session' => $current_session, 'current_class' => $current_class]);
            }

            DB::beginTransaction();
            try {
                $std_info = [];
                $student = SmStudent::findOrFail($request->id[0]);
                event(new StudentPromotionGroupDisable($student->section_id, $request->current_class));
                foreach ($request->id as $student_id) {
                    $student_details = SmStudent::findOrFail($student_id);

                    $new_section = $request->promote_section;

                    $roll = null;
                    $merit_list = null;

                    $student_promote = new SmStudentPromotion();
                    $student_promote->student_id = $student_id;
                    $student_promote->previous_class_id = $request->current_class;
                    $student_promote->current_class_id = $request->promote_class;
                    $student_promote->previous_session_id = $request->current_session;
                    $student_promote->current_session_id = $request->promote_session;

                    $student_promote->previous_section_id = $student_details->section_id;
                    $student_promote->current_section_id = $new_section;

                    $student_promote->admission_number = $student_details->admission_no;
                    $student_promote->student_info = $student_details->toJson();
                    $student_promote->merit_student_info = ($merit_list !== null ? $merit_list->toJson() : $student_details->toJson());

                    $student_promote->previous_roll_number = $student_details->roll_no;
                    $student_promote->current_roll_number = $roll;

                    $student_promote->result_status = $request->result[$student_id];
                    $student_promote->save();

                    $student = SmStudent::find($student_id);
                    $student->class_id = $request->promote_class;
                    $student->session_id = $request->promote_session;
                    $student->academic_id = $request->promote_session;
                    $student->section_id = $new_section;
                    $student->roll_no = $roll;
                    $student->created_at = $promot_year->starting_date.' 12:00:00';
                    $student->save();
                    event(new StudentPromotion($student_promote, $student));
                }

                DB::commit();
//                $students = SmStudent::where('class_id', '=', $request->promote_class)->where('session_id', '=', $request->promote_session)
//                    ->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();
                Toastr::success('Operation successful', 'Success');

                return redirect('student-promote');
            } catch (Exception $e) {
                DB::rollback();
                $students = SmStudent::where('class_id', '=', $request->current_class)->where('session_id', '=', $request->current_session)
                    ->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();

                Session::flash('message-danger-table', 'Something went wrong, please try again');
                Toastr::error('Operation Failed', 'Failed');

                return view('backEnd.studentInformation.student_promote_custom', ['exams' => $exams, 'Upsessions' => $Upsessions, 'sessions' => $sessions, 'classes' => $classes, 'students' => $students, 'current_session' => $current_session, 'current_class' => $current_class]);
            }

        } catch (Exception $exception) {
            Toastr::error($exception->getMessage());

            return redirect()->back();
        }
    }


    public function studentReport(Request $request)
    {
        try {
            $classes = SmClass::active()->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();
            $types = SmStudentCategory::where('school_id', Auth::user()->school_id)->get();
            $genders = SmBaseSetup::where('active_status', '=', '1')->where('base_group_id', '=', '1')->where('school_id', Auth::user()->school_id)->get();

            return view('backEnd.studentInformation.student_report', ['classes' => $classes, 'types' => $types, 'genders' => $genders]);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function studentReportSearch(Request $request)
    {
        $request->validate([
            'class' => 'required',
        ]);
        try {
            $students = SmStudent::query();

            $students->where('academic_id', getAcademicId())->where('active_status', 1);

            // if no class is selected
            if ($request->class ) {
                $students->where('class_id', $request->class);
            }

            // if no section is selected
            if ($request->section ) {
                $students->where('section_id', $request->section);
            }

            // if no student is category selected
            if ($request->type ) {
                $students->where('student_category_id', $request->type);
            }

            // if no gender is selected
            if ($request->gender ) {
                $students->where('gender_id', $request->gender);
            }

            $students = $students->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();

            $classes = SmClass::active()->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();
            $types = SmStudentCategory::where('school_id', Auth::user()->school_id)->get();
            $genders = SmBaseSetup::where('active_status', '=', '1')->where('base_group_id', '=', '1')->where('school_id', Auth::user()->school_id)->get();

            $class_id = $request->class;
            $type_id = $request->type;
            $gender_id = $request->gender;
            $clas = SmClass::find($request->class);

            return view('backEnd.studentInformation.student_report', ['students' => $students, 'classes' => $classes, 'types' => $types, 'genders' => $genders, 'class_id' => $class_id, 'type_id' => $type_id, 'gender_id' => $gender_id, 'clas' => $clas]);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function studentAttendanceReport(Request $request)
    {
        try {
            if (teacherAccess()) {
                $teacher_info = SmStaff::where('user_id', Auth::user()->id)->first();
                $classes = SmAssignSubject::where('teacher_id', $teacher_info->id)->join('sm_classes', 'sm_classes.id', 'sm_assign_subjects.class_id')
                    ->where('sm_assign_subjects.academic_id', getAcademicId())
                    ->where('sm_assign_subjects.active_status', 1)
                    ->where('sm_assign_subjects.school_id', Auth::user()->school_id)
                    ->select('sm_classes.id', 'class_name')
                    ->distinct('sm_classes.id')
                    ->get();
            } else {
                $classes = SmClass::active()
                    ->where('academic_id', getAcademicId())
                    ->where('school_id', Auth::user()->school_id)
                    ->get();
            }

            $types = SmStudentCategory::where('school_id', Auth::user()->school_id)->get();
            $genders = SmBaseSetup::where('active_status', '=', '1')->where('base_group_id', '=', '1')->where('school_id', Auth::user()->school_id)->get();

            return view('backEnd.studentInformation.student_attendance_report', ['classes' => $classes, 'types' => $types, 'genders' => $genders]);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function studentAttendanceReportSearch(Request $request)
    {

        $input = $request->all();
        $validator = Validator::make($input, [
            'class' => 'required',
            'section' => 'required',
            'month' => 'required',
            'year' => 'required',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $year = $request->year;
            $month = $request->month;
            $class_id = $request->class;
            $section_id = $request->section;
            $current_day = date('d');
            $clas = SmClass::findOrFail($request->class);
            $sec = SmSection::findOrFail($request->section);
            $days = cal_days_in_month(CAL_GREGORIAN, $request->month, $request->year);
            if (teacherAccess()) {
                $teacher_info = SmStaff::where('user_id', Auth::user()->id)->first();
                $classes = SmAssignSubject::where('teacher_id', $teacher_info->id)->join('sm_classes', 'sm_classes.id', 'sm_assign_subjects.class_id')
                    ->where('sm_assign_subjects.academic_id', getAcademicId())
                    ->where('sm_assign_subjects.active_status', 1)
                    ->where('sm_assign_subjects.school_id', Auth::user()->school_id)
                    ->select('sm_classes.id', 'class_name')
                    ->distinct('sm_classes.id')
                    ->get();
            } else {
                $classes = SmClass::active()
                    ->where('academic_id', getAcademicId())
                    ->where('school_id', Auth::user()->school_id)
                    ->get();
            }

            $students = SmStudent::where('class_id', $request->class)->where('section_id', $request->section)->where('active_status', 1)->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();

            $attendanceRows = SmStudentAttendance::with('studentInfo')
                ->whereIn('student_id', $students->pluck('id'))
                ->where('attendance_date', 'like', $request->year.'-'.$request->month.'%')
                ->where('academic_id', getAcademicId())
                ->where('school_id', Auth::user()->school_id)
                ->get();

            $attendanceByStudent = $attendanceRows->groupBy('student_id');
            $attendances = [];
            foreach ($students as $student) {
                $attendance = $attendanceByStudent->get($student->id);
                if ($attendance && count($attendance) !== 0) {
                    $attendances[] = $attendance;
                }
            }

            return view('backEnd.studentInformation.student_attendance_report', ['classes' => $classes, 'attendances' => $attendances, 'students' => $students, 'days' => $days, 'year' => $year, 'month' => $month, 'current_day' => $current_day, 'class_id' => $class_id, 'section_id' => $section_id, 'clas' => $clas, 'sec' => $sec]);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function studentAttendanceReportPrint($class_id, $section_id, string $month, string $year)
    {
        set_time_limit(2700);
        try {
            $current_day = date('d');
            $days = cal_days_in_month(CAL_GREGORIAN, $month, $year);

            $students = DB::table('sm_students')
                ->where('class_id', $class_id)
                ->where('section_id', $section_id)
                ->where('active_status', 1)
                ->where('school_id', Auth::user()->school_id)
                ->get();

            $attendanceRows = SmStudentAttendance::with('studentInfo')
                ->whereIn('student_id', collect($students)->pluck('id'))
                ->where('attendance_date', 'like', $year.'-'.$month.'%')
                ->where('school_id', Auth::user()->school_id)
                ->get();

            $attendanceByStudent = $attendanceRows->groupBy('student_id');
            $attendances = [];
            foreach ($students as $student) {
                $attendances[] = $attendanceByStudent->get($student->id) ?? collect();
            }

            // $pdf = Pdf::loadView(
            //     'backEnd.studentInformation.student_attendance_print',
            //     [
            //         'attendances' => $attendances,
            //         'days' => $days,
            //         'year' => $year,
            //         'month' => $month,
            //         'class_id' => $class_id,
            //         'section_id' => $section_id,
            //         'class' => SmClass::find($class_id),
            //         'section' => SmSection::find($section_id),
            //     ]
            // )->setPaper('A4', 'landscape');
            // return $pdf->stream('student_attendance.pdf');

            $class = SmClass::find($class_id);
            $section = SmSection::find($section_id);

            return view('backEnd.studentInformation.student_attendance_print', ['class' => $class, 'section' => $section, 'attendances' => $attendances, 'days' => $days, 'year' => $year, 'month' => $month, 'current_day' => $current_day, 'class_id' => $class_id, 'section_id' => $section_id]);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function downloadStudentFile()
    {
        try {
            $studentsArray = ['admission_number', 'roll_no', 'first_name', 'last_name', 'date_of_birth', 'religion', 'gender', 'caste', 'mobile', 'email', 'admission_date', 'blood_group', 'height', 'weight', 'father_name', 'father_phone', 'father_occupation', 'mother_name', 'mother_phone', 'mother_occupation', 'guardian_name', 'guardian_relation', 'guardian_email', 'guardian_phone', 'guardian_occupation', 'guardian_address', 'current_address', 'permanent_address', 'bank_account_no', 'bank_name', 'national_identification_no', 'local_identification_no', 'previous_school_details', 'note'];

            return Excel::create('students', function ($excel) use ($studentsArray): void {
                $excel->sheet('students', function ($sheet) use ($studentsArray): void {
                    $sheet->fromArray($studentsArray);
                });
            })->download('xlsx');
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function guardianReport(Request $request)
    {
        try {
            $students = SmStudent::where('active_status', 1)->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();
            $classes = SmClass::active()->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();

            return view('backEnd.studentInformation.guardian_report', ['classes' => $classes]);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function guardianReportSearch(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($input, [
            'class' => 'required',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $students = SmStudent::query();
            $students->where('academic_id', getAcademicId())->where('active_status', 1);
            $students->where('class_id', $request->class);
            if ($request->section ) {
                $students->where('section_id', $request->section);
            }

            $students = $students->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();

            $classes = SmClass::active()->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();

            $class_id = $request->class;
            $clas = SmClass::find($request->class);

            return view('backEnd.studentInformation.guardian_report', ['students' => $students, 'classes' => $classes, 'class_id' => $class_id, 'clas' => $clas]);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function studentLoginReport(Request $request)
    {
        try {
            $students = SmStudent::where('school_id', Auth::user()->school_id)->get();
            $classes = SmClass::active()->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();

            return view('backEnd.studentInformation.login_info', ['classes' => $classes]);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function studentLoginSearch(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($input, [
            'class' => 'required',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $students = SmStudent::query();
            $students->where('academic_id', getAcademicId())->where('active_status', 1);
            $students->where('class_id', $request->class);
            if ($request->section ) {
                $students->where('section_id', $request->section);
            }

            $students = $students->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();

            $classes = SmClass::active()->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();
            $class_id = $request->class;
            $clas = SmClass::find($request->class);

            return view('backEnd.studentInformation.login_info', ['students' => $students, 'classes' => $classes, 'class_id' => $class_id, 'clas' => $clas]);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function disabledStudent(Request $request)
    {
        try {

            $pt = trans('student.disabled_student');
            $students = branchWIse(SmStudent::where('active_status', 0)->where('school_id', Auth::user()->school_id)->get());
            $classes = branchWise(SmClass::active()->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get());
            return view('backEnd.studentInformation.disabled_student', ['students' => $students, 'classes' => $classes, 'pt' => $pt]);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function disabledStudentSearch(Request $request)
    {

        try {

            $pt = trans('student.disabled_student');
            $student_ids = StudentRecord::when($request->class_id, function ($query) use ($request): void {
                $query->where('class_id', $request->class_id);
            })
                ->when($request->section_id, function ($query) use ($request): void {
                    $query->where('section_id', $request->section_id);
                })
                ->when($request->shift, function ($query) use ($request) {
                    $query->where('shift_id', $request->shift);
                })
                ->when($request->branch_id, function ($query) use ($request): void {
                    $query->where('branch_id', $request->branch_id);
                })
                ->where('academic_id', getAcademicId())
                ->where('school_id', Auth::user()->school_id)
                ->distinct('student_id')->pluck('student_id')->toArray();

            $students = branchWise(SmStudent::query()->withOutGlobalScope(StatusAcademicSchoolScope::class));
            $students->where('academic_id', getAcademicId())->where('active_status', 0);
            if ($request->name ) {
                $students->where('full_name', 'like', '%'.$request->name.'%');
            }
            if ($request->name ) {
                $students->where('full_name', 'like', '%'.$request->name.'%');
            }

            if ($request->admission_no ) {
                $students->where('admission_no', 'like', '%'.$request->admission_no.'%');
            }

            $students = $students->whereIn('id', $student_ids)->where('school_id', Auth::user()->school_id)->get();

            $classes = branchWise(SmClass::active()->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get());

            $class_id = $request->class_id;
            $section_id = $request->section_id;
            $name = $request->name;
            $shift_id = shiftEnable() ? $request->shift : null;
            $admission_no = $request->admission_no;

            $un_session_id = $request->un_session_id;
            $un_faculty_id = $request->un_faculty_id;
            $un_department_id = $request->un_department_id;
            $un_academic_id = $request->un_academic_id;
            $un_semester_id = $request->un_semester_id;
            $un_semester_label_id = $request->un_semester_label_id;
            $un_section_id = $request->un_section_id;
            $branch_id = $request->branch_id ?? null;

            return view('backEnd.studentInformation.disabled_student', ['classes' => $classes, 'class_id' => $class_id, 'shift_id' => $shift_id, 'section_id' => $section_id, 'name' => $name, 'admission_no' => $admission_no, 'pt' => $pt, 'students'=>$students, 'un_session_id' => $un_session_id, 'un_faculty_id' => $un_faculty_id, 'un_department_id' => $un_department_id, 'un_academic_id' => $un_academic_id, 'un_semester_id' => $un_semester_id, 'un_semester_label_id' => $un_semester_label_id, 'un_section_id' => $un_section_id, 'branch_id' => $branch_id]);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function disabledStudentDelete1(Request $request)
    {
        try {

            $student_detail = SmStudent::find($request->id);
            $parent_user = @$student_detail->parents->user_id;

            $siblings = SmStudent::withOutGlobalScope(StatusAcademicSchoolScope::class)->where('parent_id', $student_detail->parent_id)->where('school_id', Auth::user()->school_id)->get();

            DB::beginTransaction();

            if ($student_detail->student_photo  && file_exists($student_detail->student_photo)) {
                unlink($student_detail->student_photo);
            }

            SmStudent::destroy($request->id);

            if (count($siblings) == 1) {
                $parent = SmParent::find($student_detail->parent_id);

                if ($parent->fathers_photo  && file_exists($parent->fathers_photo)) {
                    unlink($parent->fathers_photo);
                }

                if ($parent->mothers_photo  && file_exists($parent->mothers_photo)) {
                    unlink($parent->mothers_photo);
                }

                if ($parent->guardians_photo  && file_exists($parent->guardians_photo)) {
                    unlink($parent->guardians_photo);
                }

                $parent->delete();
            }

            $student_user = User::find($student_detail->user_id);
            $student_user->delete();

            if (count($siblings) == 1) {

                $parent_user = User::find($parent_user);
                $parent_user->delete();
            }

            DB::commit();
            Toastr::success('Operation successful', 'Success');

            return redirect()->back();
        } catch (Exception $exception) {
            DB::rollback();
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function disabledStudentDelete(Request $request)
    {

        try {
            $tables = \App\Support\tableList::getTableList('student_id', $request->id);
            try {
                $single_data = 0;

                if (checkAdmin() == true) {
                    $student_detail = SmStudent::withOutGlobalScope(StatusAcademicSchoolScope::class)->find($request->id);
                } else {
                    $student_detail = SmStudent::withOutGlobalScope(StatusAcademicSchoolScope::class)->where('id', $request->id)->where('school_id', Auth::user()->school_id)->first();
                }

                $parent_user = @$student_detail->parents->user_id;
                $siblings = SmStudent::withOutGlobalScope(StatusAcademicSchoolScope::class)->where('parent_id', $student_detail->parent_id)->where('school_id', Auth::user()->school_id)->get();
                DB::beginTransaction();
                if ($student_detail->student_photo  && file_exists($student_detail->student_photo)) {
                    unlink($student_detail->student_photo);
                }

                if (count($siblings) == 1) {
                    $parent = SmParent::find($student_detail->parent_id);

                    if ($parent) {
                        if ($parent->fathers_photo  && file_exists($parent->fathers_photo)) {
                            unlink($parent->fathers_photo);
                        }

                        if ($parent->mothers_photo  && file_exists($parent->mothers_photo)) {
                            unlink($parent->mothers_photo);
                        }

                        if ($parent->guardians_photo  && file_exists($parent->guardians_photo)) {
                            unlink($parent->guardians_photo);
                        }

                        $parent->delete();
                    }
                }

                $student_user = User::find($student_detail->user_id);
                $student_user->delete();

                if (count($siblings) == 1) {

                    $parent_user = User::find($parent_user);
                    if ($parent_user) {
                        $parent_user->delete();
                    }
                }

                $table_list = \App\Support\tableList::ONLY_TABLE_LIST('student_id');
                foreach ($table_list as $table) {
                    $table_data = DB::table($table)->where('student_id', $request->id)->get();
                    foreach ($table_data as $data) {
                        DB::table($table)->where('id', $data->id)->delete();
                    }
                }

                foreach ($table_list as $table) {
                    $table_data = DB::table($table)->where('student_id', $request->id)->get();
                    foreach ($table_data as $data) {
                        DB::table($table)->where('id', $data->id)->delete();
                    }
                }

                $student_detail->delete();
                DB::commit();
                Toastr::success('Operation successful', 'Success');

                return redirect()->back();
            } catch (\Illuminate\Database\QueryException $e) {
                DB::rollback();
                $msg = 'This data already used in  : '.$tables.' Please remove those data first';
                Toastr::error($msg, 'Failed');

                return redirect()->back();
            } catch (Exception $e) {
                DB::rollback();
                Toastr::error('Operation Failed', 'Failed');

                return redirect()->back();
            }
        } catch (Exception $exception) {
            DB::rollback();
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function enableStudent(Request $request)
    {
        try {
            if (isSubscriptionEnabled() && auth()->user()->school_id !== 1) {
                $active_student = SmStudent::where('school_id', Auth::user()->school_id)->where('active_status', 1)->count();
                if (\Modules\Saas\Entities\SmPackagePlan::student_limit() <= $active_student) {
                    Toastr::error('Your student limit has been crossed.', 'Failed');

                    return redirect()->back();
                }
            }

            DB::beginTransaction();
            // $student_detail = SmStudent::find($request->id);
            if (checkAdmin() == true) {
                $student_detail = SmStudent::withOutGlobalScope(StatusAcademicSchoolScope::class)->find($request->id);
            } else {
                $student_detail = SmStudent::withOutGlobalScope(StatusAcademicSchoolScope::class)->where('id', $request->id)->where('school_id', Auth::user()->school_id)->first();
            }

            $student_detail->active_status = 1;

            $parent = SmParent::find($student_detail->parent_id);
            if ($parent) {
                $parent->active_status = 1;
                $parent->save();
            }

            $student_user = User::find($student_detail->user_id);
            $student_user->active_status = 1;
            $student_user->save();

            $parent_user = User::find(@$student_detail->parents->user_id);
            if ($parent_user) {
                $parent_user->active_status = 1;
                $parent_user->save();
            }

            $student_detail->save();

            DB::commit();

            $class_teacher = SmClassTeacher::whereHas('teacherClass', function ($q) use ($student_detail): void {
                $q->where('active_status', 1)
                    ->where('class_id', $student_detail->studentRecord->class_id)
                    ->where('section_id', $student_detail->studentRecord->section_id);
            })
                ->where('academic_id', getAcademicId())
                ->where('school_id', auth()->user()->school_id)
                ->first();
            $data['class_id'] = $request->class;
            $data['section_id'] = $request->section;
            if ($class_teacher !== null) {
                $data['teacher_name'] = $class_teacher->teacher->full_name;
                $this->sent_notifications('Enable/Disable_Student', [$class_teacher->teacher->user_id], $data, ['Teacher']);
            }

            $this->sent_notifications('Enable/Disable_Student', [$student_detail->user_id], $data, ['Student', 'Parent']);

            Toastr::success('Operation successful', 'Success');

            return redirect()->back();
        } catch (Exception $exception) {
            DB::rollback();
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function studentHistory(Request $request)
    {
        try {
            $classes = SmClass::active()
                ->where('academic_id', getAcademicId())
                ->where('school_id', Auth::user()->school_id)
                ->get();

            $students = SmStudent::where('active_status', 1)
                ->where('academic_id', getAcademicId())
                ->where('school_id', Auth::user()->school_id)
                ->get();

            $years = SmStudent::select('admission_date')->where('active_status', 1)
                ->where('academic_id', getAcademicId())->get()
                ->distinct(function ($val): string {
                    return Carbon::parse($val->admission_date)->format('Y');
                });

            return view('backEnd.studentInformation.student_history', ['classes' => $classes, 'years' => $years]);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function studentHistorySearch(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($input, [
            'class' => 'required',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $classes = SmClass::active()->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();
            $students = SmStudent::query();
            $students->where('academic_id', getAcademicId())->where('active_status', 1);
            $students->where('class_id', $request->class);
            $students->where('active_status', 1);
            if ($request->admission_year ) {
                $students->where('admission_date', 'like', $request->admission_year.'%');
            }

            $students = $students->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get();

            $years = SmStudent::select('admission_date')->where('active_status', 1)
                ->where('academic_id', getAcademicId())->get()
                ->distinct(function ($val): string {
                    return Carbon::parse($val->admission_date)->format('Y');
                });

            $class_id = $request->class;
            $year = $request->admission_year;
            $clas = SmClass::find($request->class);

            return view('backEnd.studentInformation.student_history', ['students' => $students, 'classes' => $classes, 'years' => $years, 'class_id' => $class_id, 'year' => $year, 'clas' => $clas]);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function view_academic_performance(Request $request, $id)
    {
        return $id;
    }


    public function previousRecord()
    {
        try {
            $academic_years = SmAcademicYear::where('school_id', Auth::user()->school_id)->get();
            $exam_types = branchWise(SmExamType::where('school_id', Auth::user()->school_id)->get());

            $classes = branchWise(SmClass::active()
                ->where('academic_id', getAcademicId())
                ->where('school_id', Auth::user()->school_id)
                ->get());

            return view('backEnd.examination.previous_record', ['classes' => $classes, 'exam_types' => $exam_types, 'academic_years' => $academic_years]);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function previousRecordSearch(Request $request)
    {
        $input = $request->all();
        $validator = Validator::make($input, [
            'promote_session' => 'required',
            'promote_class' => 'required',
            'promote_section' => 'required',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $yearCh = SmAcademicYear::find($request->promote_session);
            $students = branchWise(SmStudentPromotion::where('created_at', 'LIKE', '%'.$yearCh->year.'%'));

            if ($request->promote_class ) {
                $students->where('previous_class_id', $request->promote_class);
            }

            if ($request->promote_section ) {
                $students->where('previous_section_id', $request->promote_section);
            }

            if ($request->shift != "") {
                $students->where('previous_shift_id', $request->shift);
            }

            if ($request->branch_id != "") {
                $students->where('branch_id', $request->branch_id);
            }

            $year = $request->promote_session;
            $students = $students->where('school_id', Auth::user()->school_id)->get();

            $academic_years = SmAcademicYear::where('school_id', Auth::user()->school_id)->get();
            $exam_types = SmExamType::where('school_id', Auth::user()->school_id)->get();
            $classes = SmClass::active()->where('school_id', Auth::user()->school_id)->get();
            $shift = Shift::find($request->shift);
            $class = SmClass::withoutGlobalScope(StatusAcademicSchoolScope::class)->find($request->promote_class);
            $section = SmSection::withoutGlobalScope(StatusAcademicSchoolScope::class)->find($request->promote_section);

            $year = $request->promote_session;
            $class_id = $request->promote_class;
            $section_id = $request->promote_section;
            $shift_id = $request->shift;

            return view('backEnd.examination.previous_record', ['classes' => $classes, 'exam_types' => $exam_types, 'academic_years' => $academic_years, 'students' => $students, 'year' => $year, 'class' => $class, 'section' => $section, 'shift' => $shift, 'shift_id' => $shift_id, 'class_id' => $class_id, 'section_id' => $section_id, 'year' => $year]);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function allStudentExport()
    {
        try {
            return view('backEnd.studentInformation.allStudentExport');
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function allStudentExportExcel()
    {
        try {
            return Excel::download(new AllStudentExport, 'all_student_export.csv');
        } catch (Exception $exception) {

            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function allStudentExportPdf()
    {
        try {
            $academiYear = SmAcademicYear::find(getAcademicId());
            $students = SmStudent::where('school_id', Auth::user()->school_id)
                ->where('academic_id', getAcademicId())
                ->get();

            return view('backEnd.studentInformation.allStudentExportPdfPrint', ['students' => $students, 'academiYear' => $academiYear]);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function unassignedStudent(Request $request)
    {
        try {
            $pt = trans('student.unassigned_student_list');
            $students = branchWise(SmStudent::wheredoesnthave('studentRecords')->where('school_id', Auth::user()->school_id)->where('academic_id', getAcademicId())->get());
            $classes = branchWise(SmClass::active()->where('academic_id', getAcademicId())->where('school_id', Auth::user()->school_id)->get());

            return view('backEnd.studentInformation.unassigned_student', ['students' => $students, 'classes' => $classes, 'pt' => $pt]);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function sortingStudent($class_id)
    {
        try {
            $class = SmClass::find($class_id);
            $pt = trans('student.class').' '.@$class->class_name.' '.trans('student.student_list');

            return view('backEnd.studentInformation.sortingStudent', ['class_id' => $class_id, 'pt' => $pt]);
        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


    public function sortingSectionStudent($class_id, $section_id, $shift_id = null)
    {
        try {
            $class = SmClass::find($class_id);
            $section = SmSection::find($section_id);
            if(shiftEnable()){
                $shift = Shift::find($shift_id);
                $pt = trans('student.class').'-'.@$class->class_name.'('.$section->section_name.')'. '('.$shift->name.') ' .trans('student.student_list');
                return view('backEnd.studentInformation.sortingStudent', ['section_id' => $section_id, 'class_id' => $class_id, 'shift_id' => $shift_id, 'pt' => $pt]);
            }else{
                $shift = '';
                $pt = trans('student.class').'-'.@$class->class_name.'('.$section->section_name.')' .trans('student.student_list');
                return view('backEnd.studentInformation.sortingStudent', ['section_id' => $section_id, 'class_id' => $class_id, 'pt' => $pt]);
            }

        } catch (Exception $exception) {
            Toastr::error('Operation Failed', 'Failed');

            return redirect()->back();
        }
    }


}
