<?php

namespace Modules\ExamPlan\Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Modules\ExamPlan\Entities\SeatPlanSetting;

class Seed_2022_01_11_065552_create_seat_plan_settings_table extends Seeder
{
    public function run(): void
    {
            
            
                    $setting = SeatPlanSetting::first();
                    if (! $setting) {
                        $setting = new SeatPlanSetting();
                        $setting->student_photo = 1;
                        $setting->student_name = 1;
                        $setting->admission_no = 1;
                        $setting->class_section = 1;
                        $setting->exam_name = 1;
                        $setting->academic_year = 1;
                        $setting->roll_no = 1;
                        $setting->school_name = 1;
                        $setting->save();
                    }
    }
}
