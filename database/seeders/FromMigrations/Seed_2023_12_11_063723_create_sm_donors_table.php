<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmBaseSetup;
use App\Models\SmDonor;
use Illuminate\Support\Facades\Schema;

class Seed_2023_12_11_063723_create_sm_donors_table extends Seeder
{
    public function run(): void
    {
            
            
                    // Content For Demo Data Start
                    $bloodgroup = SmBaseSetup::where('base_group_id', '=', '3')->where('base_setup_name', 'A+')->first();
                    $religion = SmBaseSetup::where('base_group_id', '=', '2')->where('base_setup_name', 'Islam')->first();
                    $gender = SmBaseSetup::where('base_group_id', '=', '1')->where('base_setup_name', 'Male')->first();
                    $datas = [
                        ['Abdur Rahman', 'Doctor', date('Y-m-d', strtotime('1990-12-12')), 'abdurrahman@megahschool.com', '+881235854', $bloodgroup->id, $religion->id, $gender->id],
                        [' Md Rahim ', 'Farmer', date('Y-m-d', strtotime('1993-08-05')), 'rahim@megahschool.com', '+8855525412', $bloodgroup->id, $religion->id, $gender->id],
                        ['Md Malek', 'Engineer', date('Y-m-d', strtotime('1990-12-12')), 'malek@megahschool.com', '+8852526698', $bloodgroup->id, $religion->id, $gender->id],
                    ];
            
                    foreach ($datas as $key => $data) {
                        $key++;
                        $storeData = new SmDonor();
                        $storeData->full_name = $data[0];
                        $storeData->profession = $data[1];
                        $storeData->date_of_birth = $data[2];
                        $storeData->email = $data[3];
                        $storeData->mobile = $data[4];
                        $storeData->bloodgroup_id = $data[5];
                        $storeData->religion_id = $data[6];
                        $storeData->gender_id = $data[7];
                        $storeData->photo = 'public/uploads/theme/edulia/donor/default_donor.jpg';
                        $storeData->current_address = 'Dhaka, Bangladesh';
                        $storeData->permanent_address = 'Dhaka, Bangladesh';
                        $storeData->school_id = 1;
                        $storeData->save();
                    }
            
                    // Content For Demo Data End
    }
}
