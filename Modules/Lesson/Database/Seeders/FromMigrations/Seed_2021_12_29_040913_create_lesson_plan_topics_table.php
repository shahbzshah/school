<?php

namespace Modules\Lesson\Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class Seed_2021_12_29_040913_create_lesson_plan_topics_table extends Seeder
{
    public function run(): void
    {
        if (Schema::hasTable('lesson_plan_topics')) {
                    return;
                }

    }
}
