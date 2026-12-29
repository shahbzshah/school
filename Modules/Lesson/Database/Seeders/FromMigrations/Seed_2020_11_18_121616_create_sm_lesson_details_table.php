<?php

namespace Modules\Lesson\Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class Seed_2020_11_18_121616_create_sm_lesson_details_table extends Seeder
{
    public function run(): void
    {
        if (Schema::hasTable('sm_lesson_details')) {
                    return;
                }

    }
}
