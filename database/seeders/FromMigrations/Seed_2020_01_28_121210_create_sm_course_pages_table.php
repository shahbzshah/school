<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2020_01_28_121210_create_sm_course_pages_table extends Seeder
{
    public function run(): void
    {
            
                    DB::table('sm_course_pages')->insert([
                        [
                            'title' => 'Course Megah School',
                            'description' => 'Lisus consequat sapien metus dis urna, facilisi. Nonummy rutrum eu lacinia platea a, ipsum parturient, orci tristique. Nisi diam natoque.',
                            'image' => 'public/uploads/about_page/about.jpg',
                            'button_text' => 'Learn More News ',
                            'button_url' => 'news',
                            'main_title' => 'Under Graduate Education',
                            'main_description' => 'Megah School has all in one place. You’ll find everything what you are looking into education management system software. We care! User will never bothered in our real eye catchy user friendly UI & UX  Interface design. You know! Smart Idea always comes to well planners. And Our Megah School is Smart for its Well Documentation. Explore in new support world! It’s now faster & quicker. You’ll find us on Support Ticket, Email, Skype, WhatsApp.',
                            'main_image' => 'public/uploads/about_page/about-img.jpg',
                        ],
                    ]);
                    DB::table('sm_course_pages')->insert([
                        [
                            'title' => 'Course Megah School',
                            'description' => 'Lisus consequat sapien metus dis urna, facilisi. Nonummy rutrum eu lacinia platea a, ipsum parturient, orci tristique. Nisi diam natoque.',
                            'image' => 'public/uploads/about_page/about.jpg',
                            'button_text' => 'Learn More News ',
                            'button_url' => 'news',
                            'is_parent' => 0,
                        ],
                    ]);
    }
}
