<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmCustomLink;
use Illuminate\Support\Facades\Schema;

class Seed_2019_07_20_151115_create_sm_custom_links_table extends Seeder
{
    public function run(): void
    {
            
            
                    $smCustomLink = new SmCustomLink();
                    $smCustomLink->title1 = 'Departments';
                    $smCustomLink->title2 = 'Health Care';
                    $smCustomLink->title3 = 'About Our System';
                    $smCustomLink->title4 = 'Resources';
            
                    $smCustomLink->link_label1 = 'About Megah School';
                    $smCustomLink->link_href1 = 'http://megahschool.com';
            
                    $smCustomLink->link_label2 = 'Megah School Home';
                    $smCustomLink->link_href2 = 'http://megahschool.com/home';
            
                    $smCustomLink->link_label3 = 'Business';
                    $smCustomLink->link_href3 = 'http://megahschool.com';
            
                    $smCustomLink->link_label4 = 'link_label4';
                    $smCustomLink->link_href4 = 'http://megahschool.com';
            
                    $smCustomLink->link_label5 = 'link_label5';
                    $smCustomLink->link_href5 = 'http://megahschool.com';
            
                    $smCustomLink->link_label6 = 'link_label6';
                    $smCustomLink->link_href6 = 'http://megahschool.com';
            
                    $smCustomLink->link_label7 = 'link_label7';
                    $smCustomLink->link_href7 = 'http://megahschool.com';
            
                    $smCustomLink->link_label8 = 'link_label8';
                    $smCustomLink->link_href8 = 'http://megahschool.com';
            
                    $smCustomLink->link_label9 = 'Home';
                    $smCustomLink->link_href9 = 'http://megahschool.com/home';
            
                    $smCustomLink->link_label10 = 'About';
                    $smCustomLink->link_href10 = 'http://megahschool.com/about';
            
                    $smCustomLink->link_label11 = 'Contact';
                    $smCustomLink->link_href11 = 'http://megahschool.com/contact';
            
                    $smCustomLink->link_label12 = 'link_label12';
                    $smCustomLink->link_href12 = 'http://megahschool.com';
            
                    $smCustomLink->link_label13 = 'link_label13';
                    $smCustomLink->link_href13 = 'http://megahschool.com';
            
                    $smCustomLink->link_label14 = 'link_label14';
                    $smCustomLink->link_href14 = 'http://megahschool.com';
            
                    $smCustomLink->link_label15 = 'link_label15';
                    $smCustomLink->link_href15 = 'http://megahschool.com';
            
                    $smCustomLink->link_label16 = 'link_label16';
                    $smCustomLink->link_href16 = 'http://megahschool.com';
            
                    // $s->facebook_url = 'https://www.facebook.com/SchoolManagementSoftwarePro/';
                    // $s->twitter_url  = 'https://twitter.com/infix_official';
                    // $s->dribble_url  = 'https://dribbble.com/codethemes';
                    // $s->linkedin_url  = 'https://www.linkedin.com/in/infix-edu-875458190/';
                    // $s->behance_url  = '';
                    $smCustomLink->save();
    }
}
