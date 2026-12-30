<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\FrontendExamResult;
use App\Models\SmSchool;
use Illuminate\Support\Facades\Schema;

class Seed_2023_07_25_120800_create_frontend_exam_results_table extends Seeder
{
    public function run(): void
    {
            
                    $schools = SmSchool::all();
                    foreach ($schools as $school) {
                        $new = new FrontendExamResult();
                        $new->title = 'Exam Result';
                        $new->description = 'Lisus consequat sapien metus dis urna, facilisi. Nonummy rutrum eu lacinia platea a, ipsum parturient, orci tristique. Nisi diam natoque.';
                        $new->image = 'public/uploads/about_page/about.jpg';
                        $new->button_text = 'Learn More Exam';
                        $new->button_url = 'exam-result';
                        $new->main_title = 'Under Graduate Education';
                        $new->main_description = 'Megah School has all in one place. You’ll find everything what you are looking into education management system software. We care! User will never bothered in our real eye catchy user friendly UI & UX  Interface design. You know! Smart Idea always comes to well planners. And Our Megah School is Smart for its Well Documentation. Explore in new support world! It’s now faster & quicker. You’ll find us on Support Ticket, Email, Skype, WhatsApp.';
                        $new->main_image = 'public/uploads/about_page/about-img.jpg';
                        $new->school_id = $school->id;
                        $new->save();
                    }
    }
}
