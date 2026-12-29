<?php

namespace Modules\Lesson\Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class Seed_2020_11_18_113808_create_sm_lessons_table extends Seeder
{
    public function run(): void
    {
        if (Schema::hasTable('sm_lessons')) {
                    return;
                }

    }
}
