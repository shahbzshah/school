<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2026_06_25_000001_fix_passport_client_grant_types extends Seeder
{
    public function run(): void
    {
        if (! Schema::hasTable('oauth_clients')) {
                    return;
                }

        if (Schema::hasColumn('oauth_clients', 'personal_access_client')) {
                    DB::table('oauth_clients')
                        ->where('personal_access_client', 1)
                        ->update(['grant_types' => json_encode(['personal_access'])]);
                }

        else {
                    DB::table('oauth_clients')
                        ->where('name', 'like', '%Personal Access%')
                        ->update(['grant_types' => json_encode(['personal_access'])]);
                }

        if (Schema::hasColumn('oauth_clients', 'password_client')) {
                    DB::table('oauth_clients')
                        ->where('password_client', 1)
                        ->update(['grant_types' => json_encode(['password', 'refresh_token'])]);
                }

        else {
                    DB::table('oauth_clients')
                        ->where('name', 'like', '%Password Grant%')
                        ->update(['grant_types' => json_encode(['password', 'refresh_token'])]);
                }

    }
}
