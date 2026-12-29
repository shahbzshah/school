<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmExamSetting;
use Illuminate\Support\Facades\Schema;

class Seed_2021_01_27_103347_create_sm_exam_settings_table extends Seeder
{
    public function run(): void
    {
            
            
                    $smExamSetting = new SmExamSetting();
                    $smExamSetting->exam_type = 1;
                    $smExamSetting->title = 'Exam Controller';
                    $smExamSetting->publish_date = date('Y-m-d h:i:s');
                    $smExamSetting->start_date = date('Y-m-d h:i:s');
                    $smExamSetting->end_date = date('Y-m-d h:i:s');
                    $smExamSetting->file = 'public/uploads/exam/signature.png';
                    $smExamSetting->save();
    }
}
