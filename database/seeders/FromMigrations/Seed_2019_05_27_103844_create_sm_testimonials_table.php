<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2019_05_27_103844_create_sm_testimonials_table extends Seeder
{
    public function run(): void
    {
            
                    DB::table('sm_testimonials')->insert([
                        [
                            'name' => 'Tristique euhen',
                            'designation' => 'CEO',
                            'institution_name' => 'Google',
                            'image' => 'public/uploads/staff/demo/staff.jpg',
                            'description' => 'Highly recommend Megah School for their outstanding school management system. Efficient, customizable, and excellent support. Reliable partner for any educational institution.',
                            'star_rating' => 5,
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'name' => 'Malala euhen',
                            'designation' => 'Chairman',
                            'institution_name' => 'Linkdin',
                            'image' => 'public/uploads/staff/demo/staff.jpg',
                            'description' => 'I strongly endorse Megah School for their exceptional school management system—efficient, customizable, with excellent support. A reliable partner for any educational institution.',
                            'star_rating' => 4,
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                    ]);
    }
}
