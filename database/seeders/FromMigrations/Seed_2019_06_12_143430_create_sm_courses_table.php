<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmCourse;
use Illuminate\Support\Facades\Schema;

class Seed_2019_06_12_143430_create_sm_courses_table extends Seeder
{
    public function run(): void
    {
            
            
                    for ($i = 1; $i <= 5; $i++) {
                        $new = new SmCourse();
                        $new->title = fake()->text(50);
                        $new->image = 'public/uploads/theme/edulia/course/academic1.jpg';
                        $new->overview = fake()->text(2000);
                        $new->outline = fake()->text(2000);
                        $new->prerequisites = fake()->text(2000);
                        $new->resources = fake()->text(2000);
                        $new->stats = fake()->text(2000);
                        $new->active_status = 1;
                        $new->created_at = date('Y-m-d h:i:s');
                        $new->save();
                    }
    }
}
