<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmRolePermission;
use Illuminate\Support\Facades\Schema;

class Seed_2020_11_16_065239_create_sm_role_permissions_table extends Seeder
{
    public function run(): void
    {
        if (app()->environment('testing')) {
                    return;
                }

    }
}
