<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2023_12_04_083919_create_speech_sliders_table extends Seeder
{
    public function run(): void
    {
            
                    $datas = [
                        "Principal's Speech",
                        "Vice Principal's Speech",
                        "Founder's Speech",
                    ];
                    foreach ($datas as $key => $data) {
                        $key++;
                        DB::table('speech_sliders')->insert([
                            [
                                'name' => fake()->name,
                                'title' => 'Speech From '.$data,
                                'designation' => $data,
                                'speech' => 'Megah School is a traditional and reputed school, the students use their talents to develop creative spirit in creating skilled citizens, and the light of education has shown people the way of life.',
                                'image' => sprintf('public/uploads/theme/edulia/speech_slider/speech-%s.jpg', $key),
                                'school_id' => 1,
                            ],
                        ]);
                    }
    }
}
