<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2016_06_01_000005_create_oauth_personal_access_clients_table extends Seeder
{
    public function run(): void
    {
            
            
                    DB::table('oauth_personal_access_clients')->insert(
                        [
                            'client_id' => 1,
                            'created_at' => date('Y-m-d h:i:s'),
                            'updated_at' => date('Y-m-d h:i:s'),
                        ]
                    );
    }
}
