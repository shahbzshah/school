<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\DirectFeesReminder;
use App\Models\SmSchool;
use Illuminate\Support\Facades\Schema;

class Seed_2022_05_15_072844_create_direct_fees_reminders_table extends Seeder
{
    public function run(): void
    {
            
            
                    $schools = SmSchool::all();
                    foreach ($schools as $school) {
                        $data = new DirectFeesReminder();
                        $data->due_date_before = 5;
                        $data->school_id = $school->id;
                        $data->notification_types = '["system"]';
                        $data->save();
                    }
    }
}
