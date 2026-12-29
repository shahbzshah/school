<?php

namespace Modules\MenuManage\Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class Seed_2023_03_22_131748_create_sidebars_table extends Seeder
{
    public function run(): void
    {
        Schema::dropIfExists('sidebars');

    }
}
