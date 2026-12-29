<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2018_12_04_050352_create_sm_notice_boards_table extends Seeder
{
    public function run(): void
    {
            
            
                    DB::table('sm_notice_boards')->insert([
                        [
                            'notice_title' => 'This is a sample notice 1',
                            'notice_message' => 'This a demo notice',
                            'notice_date' => date('Y-m-d'),
                            'publish_on' => date('Y-m-d'),
                            'inform_to' => '[1]',
                            'is_published' => 1,
                        ],
                        [
                            'notice_title' => 'This is another sample notice 2',
                            'notice_message' => 'This a demo notice',
                            'notice_date' => date('Y-m-d'),
                            'publish_on' => date('Y-m-d'),
                            'inform_to' => '[1]',
                            'is_published' => 1,
                        ],
                        [
                            'notice_title' => 'This is another sample notice 3',
                            'notice_message' => 'This a demo notice',
                            'notice_date' => date('Y-m-d'),
                            'publish_on' => date('Y-m-d'),
                            'inform_to' => '[1]',
                            'is_published' => 1,
                        ],
                        [
                            'notice_title' => 'This is another sample notice 4',
                            'notice_message' => 'This a demo notice',
                            'notice_date' => date('Y-m-d'),
                            'publish_on' => date('Y-m-d'),
                            'inform_to' => '[1]',
                            'is_published' => 1,
                        ],
                        [
                            'notice_title' => 'This is another sample notice 5',
                            'notice_message' => 'This a demo notice',
                            'notice_date' => date('Y-m-d'),
                            'publish_on' => date('Y-m-d'),
                            'inform_to' => '[1]',
                            'is_published' => 1,
                        ],
                    ]);
    }
}
