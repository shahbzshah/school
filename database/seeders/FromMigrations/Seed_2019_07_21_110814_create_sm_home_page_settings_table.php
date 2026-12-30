<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmHomePageSetting;
use Illuminate\Support\Facades\Schema;

class Seed_2019_07_21_110814_create_sm_home_page_settings_table extends Seeder
{
    public function run(): void
    {
            
            
                    $smHomePageSetting = new SmHomePageSetting();
                    $smHomePageSetting->title = 'THE ULTIMATE EDUCATION ERP';
                    $smHomePageSetting->long_title = 'Megah School';
                    $smHomePageSetting->short_description = 'Managing various administrative tasks in one place is now quite easy and time savior with this Megah School and Give your valued time to your institute that will increase next generation productivity for our society.';
                    $smHomePageSetting->link_label = 'Learn More About Us';
                    $smHomePageSetting->link_url = 'http://megahschool.com/about';
                    $smHomePageSetting->image = 'public/backEnd/img/client/home-banner1.jpg';
                    $smHomePageSetting->save();
    }
}
