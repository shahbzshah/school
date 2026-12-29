<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\FeesCarryForwardSettings;
use App\Models\SmSchool;
use Illuminate\Support\Facades\Schema;

class Seed_2023_06_07_113530_create_fees_carry_forward_settings_table extends Seeder
{
    public function run(): void
    {
            
            
                    $schools = SmSchool::get();
                    foreach ($schools as $school) {
                        $storeData = new FeesCarryForwardSettings();
                        $storeData->title = 'Fees Carry Forward';
                        $storeData->fees_due_days = 60;
                        $storeData->payment_gateway = 'Cash';
                        $storeData->school_id = $school->id;
                        $storeData->save();
                    }
    }
}
