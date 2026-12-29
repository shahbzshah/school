<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SchoolModule;
use Illuminate\Support\Facades\Schema;

class Seed_2021_10_23_123651_create_school_modules_table extends Seeder
{
    public function run(): void
    {
            
            
                    if (moduleStatusCheck('Lead')) {
                        $schools = \App\Models\SmSchool::all();
                        foreach ($schools as $school) {
                            $exists = SchoolModule::where('school_id', $school->id)->first();
                            if (! $exists) {
                                $settings = new SchoolModule;
                                $settings->module_name = 'lead';
                                $settings->school_id = $school->id;
                                $settings->active_status = $school->id === 1 ? 1 : 0;
                                $settings->save();
                            }
                        }
                    }
    }
}
