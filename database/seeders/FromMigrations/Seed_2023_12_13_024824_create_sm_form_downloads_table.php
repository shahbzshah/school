<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2023_12_13_024824_create_sm_form_downloads_table extends Seeder
{
    public function run(): void
    {
            
            
                    $datas = [
                        ['Exam Routine', 'Exam Routine'],
                        ['Class Routine', 'Class Routine'],
                        ['Open An Bank Account Routine', 'Open An Bank Account Routine'],
                    ];
                    foreach ($datas as $key => $data) {
                        $key++;
                        DB::table('sm_form_downloads')->insert([
                            'title' => $data[0],
                            'short_description' => $data[1],
                            'publish_date' => date('Y-m-d'),
                            'file' => sprintf('public/uploads/theme/edulia/form_download/file-%s.pdf', $key),
                            'school_id' => 1,
                        ]);
                    }
    }
}
