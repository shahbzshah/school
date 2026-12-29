<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmSchool;
use App\Models\SmStaffRegistrationField;
use Illuminate\Support\Facades\Schema;

class Seed_2022_01_26_044752_create_sm_staff_registration_fields_table extends Seeder
{
    public function run(): void
    {
            
            
                    $request_fields = [
                        'staff_no',
                        'role',
                        'department',
                        'designation',
                        'first_name',
                        'last_name',
                        'fathers_name',
                        'mothers_name',
                        'email',
                        'gender',
                        'date_of_birth',
                        'date_of_joining',
                        'mobile',
                        'marital_status',
                        'emergency_mobile',
                        'driving_license',
                        'current_address',
                        'permanent_address',
                        'qualification',
                        'experience',
                        'epf_no',
                        'basic_salary',
                        'contract_type',
                        'location',
                        'bank_account_name',
                        'bank_account_no',
                        'bank_name',
                        'bank_brach',
                        'facebook',
                        'twitter',
                        'linkedin',
                        'instagram',
                        'staff_photo',
                        'resume',
                        'joining_letter',
                        'other_document',
                        'custom_fields',
                    ];
            
                    $all_schools = SmSchool::get();
                    foreach ($all_schools as $all_school) {
                        foreach ($request_fields as $key => $value) {
                            $exit = SmStaffRegistrationField::where('school_id', $all_school->id)->where('field_name', $value)->first();
                            if (! $exit) {
                                $field = new SmStaffRegistrationField;
                                $field->position = $key + 1;
                                $field->field_name = $value;
                                $field->label_name = $value;
                                $field->school_id = $all_school->id;
                                $field->save();
                            }
                        }
            
                        $required_fields = ['staff_no', 'role', 'first_name', 'email'];
                        $staff_edit =
                        [
                            'first_name',
                            'last_name',
                            'fathers_name',
                            'mothers_name',
                            'gender',
                            'date_of_birth',
                            'mobile',
                            'current_address',
                            'permanent_address',
                            'facebook',
                            'twitter',
                            'linkedin',
                            'instagram',
                            'staff_photo',
            
                        ];
            
                        $staff_edit = array_values(array_unique(array_merge($staff_edit, $required_fields)));

                        SmStaffRegistrationField::where('school_id', $all_school->id)->whereIn('field_name', $required_fields)->update(['is_required' => 1]);
            
                        SmStaffRegistrationField::where('school_id', $all_school->id)->whereIn('field_name', $staff_edit)->update(['staff_edit' => 1]);

                        SmStaffRegistrationField::where('school_id', $all_school->id)->where('is_required', 1)->update(['staff_edit' => 1]);

                    }
    }
}
