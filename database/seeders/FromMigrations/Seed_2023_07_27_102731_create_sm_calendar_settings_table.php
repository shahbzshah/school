<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmCalendarSetting;
use App\Models\SmSchool;
use Illuminate\Support\Facades\Schema;

class Seed_2023_07_27_102731_create_sm_calendar_settings_table extends Seeder
{
    public function run(): void
    {
            
            
                    $menuNames = [
                        '#008000' => 'admission_query',
                        '#000000' => 'lesson_plan',
                        '#FF0000' => 'homework',
                        '#800080' => 'study_material',
                        '#000080' => 'exam',
                        '#808000' => 'online_exam',
                        '#008080' => 'leave',
                        '#00FFFF' => 'notice_board',
                        '#808080' => 'holiday',
                        '#800000' => 'event',
                        '#800009' => 'library',
                    ];
            
                    $schools = SmSchool::get();
                    foreach ($schools as $school) {
                        foreach ($menuNames as $key => $menuName) {
                            $storeData = new SmCalendarSetting();
                            $storeData->menu_name = $menuName;
                            $storeData->status = 1;
                            $storeData->font_color = '#FFFFFF';
                            $storeData->bg_color = $key;
                            $storeData->school_id = $school->id;
                            $storeData->save();
                        }
                    }
    }
}
