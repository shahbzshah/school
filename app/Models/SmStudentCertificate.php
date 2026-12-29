<?php

namespace App\Models;

use Exception;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Alumni\Entities\Alumni;
use Modules\Lms\Entities\CoursePurchaseLog;
use Modules\Lms\Entities\LessonComplete;

class SmStudentCertificate extends Model
{
    use HasFactory;
    use \App\Models\Concerns\ScopedByTenant;

    public static function certificateBody($body, $role, $student_id, $cer_id = null)
    {
        try {
            $variables = [];

            if ($role === 2 || $role === '2') {
                $student = SmStudent::find($student_id);

                if (! $student) {
                    return $body;
                }

                $studentRecord = StudentRecord::where('student_id', $student->id)
                    ->where('school_id', auth()->user()->school_id)
                    ->first();

                $date_of_birth = dateConvert($student->date_of_birth);

                $variables = [
                    'name' => $student->full_name,
                    'dob' => $date_of_birth,
                    'date_of_birth' => $date_of_birth,
                    'present_address' => $student->current_address,
                    'guardian' => optional($student->parents)->guardians_name,
                    'created_at' => $student->created_at,
                    'admission_no' => $student->admission_no,
                    'roll_no' => optional($studentRecord)->roll_no,
                    'class' => optional(optional($studentRecord)->unSemesterLabel)->name ?? optional(optional($studentRecord)->class)->class_name,
                    'section' => optional(optional($studentRecord)->unSection)->section_name ?? optional(optional($studentRecord)->section)->section_name,
                    'gender' => optional($student->gender)->base_setup_name,
                    'admission_date' => $student->admission_date,
                    'category' => optional($student->category)->category_name,
                    'cast' => $student->caste,
                    'caste' => $student->caste,
                    'father_name' => optional($student->parents)->fathers_name,
                    'mother_name' => optional($student->parents)->mothers_name,
                    'religion' => optional($student->religion)->base_setup_name,
                    'email' => $student->email,
                    'phone' => $student->mobile,
                    'mobile' => $student->mobile,
                    'profile_image' => $student->full_name,
                ];

                if (moduleStatusCheck('University')) {
                    $variables['faculty'] = optional(optional($studentRecord)->unFaculty)->name;
                    $variables['session'] = optional(optional($studentRecord)->unSession)->name;
                    $variables['department'] = optional(optional($studentRecord)->unDepartment)->name;
                    $variables['academic'] = optional(optional($studentRecord)->unAcademic)->name;
                    $variables['semester'] = optional(optional($studentRecord)->unSemester)->name;
                    $variables['semester_label'] = optional(optional($studentRecord)->unSemesterLabel)->name;

                    if (moduleStatusCheck('Alumni') === true) {
                        $alumni = Alumni::where('student_id', $student_id)->first();
                        if ($alumni) {
                            $alumni->certificate_id = $cer_id;
                            $alumni->save();
                            $variables['graduation_date'] = dateConvert($alumni->graduation_date);
                            $variables['arabic_name'] = $alumni->ar_name;
                            if ($alumni->en_name) {
                                $variables['name'] = $alumni->en_name;
                            }
                        }
                    }
                }
            } elseif ($role === 3 || $role === '3') {
                $parent = SmParent::where('user_id', $student_id)->first();

                $variables = [
                    'parent_name' => optional($parent)->guardians_name,
                    'parent_mobile' => optional($parent)->guardians_mobile,
                    'parent_email' => optional($parent)->guardians_email,
                    'parent_occupation' => optional($parent)->guardians_occupation,
                    'parent_address' => optional($parent)->guardians_address,
                    'profile_image' => optional($parent)->guardians_photo,
                ];
            } elseif ($role === 'Lms') {
                if (moduleStatusCheck('Lms') === true) {
                    $purchaseLog = CoursePurchaseLog::where('student_id', $student_id)->first();

                    if ($purchaseLog) {
                        $complete_date = LessonComplete::where('course_id', $purchaseLog->course_id)
                            ->where('student_id', $purchaseLog->student_id)
                            ->latest()
                            ->first();

                        $variables = [
                            'name' => optional($purchaseLog->student)->full_name,
                            'student_name' => optional($purchaseLog->student)->full_name,
                            'course_name' => optional($purchaseLog->course)->course_title,
                            'course_complete_date' => $complete_date ? dateConvert($complete_date->created_at) : null,
                        ];
                    }
                }
            } else {
                $staff = staffByUserId($student_id);

                $variables = [
                    'staff_name' => optional($staff)->full_name,
                    'date_of_birth' => optional($staff)->date_of_birth,
                    'dob' => optional($staff)->date_of_birth,
                    'present_address' => optional($staff)->current_address,
                    'date_of_joining' => optional($staff)->date_of_joining,
                    'email' => optional($staff)->email,
                    'mobile' => optional($staff)->mobile,
                    'qualification' => optional($staff)->qualification,
                    'experience' => optional($staff)->experience,
                    'profile_image' => optional($staff)->staff_photo,
                ];
            }

            return preg_replace_callback('/\[\s*([A-Za-z0-9_]+)\s*\]/', function ($matches) use ($variables) {
                $key = strtolower($matches[1]);

                return array_key_exists($key, $variables) ? (string) $variables[$key] : $matches[0];
            }, $body);
        } catch (Exception $e) {
            return $body;
        }

    }

    public static function certificateNumber($certificate_no, $admission_no = null, $graduate_date = null)
    {
        $value = '';

        if (! empty($certificate) && in_array('admission_no', json_decode($certificate_no))) {
            $value = $value.$admission_no;
        } else {
            $value = $admission_no;
        }
        if (! empty($graduate_date) && in_array('graduate_date', json_decode($certificate_no))) {
            $value = $value.'/'.$graduate_date;
        }

        return $value;

    }

    public function roleName()
    {
        return $this->belongsTo('Modules\RolePermission\Entities\InfixRole', 'role', 'id');
    }

    public function branch()
    {
        return $this->belongsTo('Modules\Branch\Entities\Branch', 'branch_id', 'id')->withDefault();
    }

    protected static function boot()
    {
        parent::boot();

    }
}

