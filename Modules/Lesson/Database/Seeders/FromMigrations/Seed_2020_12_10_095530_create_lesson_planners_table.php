<?php

namespace Modules\Lesson\Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class Seed_2020_12_10_095530_create_lesson_planners_table extends Seeder
{
    public function run(): void
    {
        if (Schema::hasTable('lesson_planners')) {
                    return;
                }

    }
}
