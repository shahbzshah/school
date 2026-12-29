<?php

namespace Modules\Lesson\Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class Seed_2020_11_20_045211_create_sm_lesson_topic_details_table extends Seeder
{
    public function run(): void
    {
        if (Schema::hasTable('sm_lesson_topic_details')) {
                    return;
                }

    }
}
