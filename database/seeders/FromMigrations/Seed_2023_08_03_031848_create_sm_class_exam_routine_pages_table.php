<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2023_08_03_031848_create_sm_class_exam_routine_pages_table extends Seeder
{
    public function run(): void
    {
            
                    DB::table('sm_class_exam_routine_pages')->insert([
                        [
                            'title' => 'Routine',
                            'description' => 'Lisus consequat sapien metus dis urna, facilisi. Nonummy rutrum eu lacinia platea a, ipsum parturient, orci tristique. Nisi diam natoque.',
                            'image' => 'public/uploads/about_page/about.jpg',
                            'button_text' => 'Class/Exam Routine',
                            'button_url' => 'class-exam-routine',
                            'main_title' => 'Class/Exam Routine',
                            'main_description' => 'Megah School has all in one place. You’ll find everything what you are looking into education management system software. We care! User will never bothered in our real eye catchy user friendly UI & UX  Interface design. You know! Smart Idea always comes to well planners. And Our Megah School is Smart for its Well Documentation. Explore in new support world! It’s now faster & quicker. You’ll find us on Support Ticket, Email, Skype, WhatsApp.',
                            'main_image' => 'public/uploads/about_page/about-img.jpg',
                        ],
                    ]);
    }
}
