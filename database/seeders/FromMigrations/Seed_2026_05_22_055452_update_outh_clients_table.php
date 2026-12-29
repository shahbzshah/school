<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Seed_2026_05_22_055452_update_outh_clients_table extends Seeder
{
    public function run(): void
    {
        if (Schema::hasTable('oauth_clients')) {
            return;
        }

        Schema::create('oauth_clients', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->nullableMorphs('owner');
            $table->string('name');
            $table->string('secret')->nullable();
            $table->string('provider')->nullable();
            $table->text('redirect_uris');
            $table->text('grant_types');
            $table->boolean('revoked');
            $table->timestamps();
        });
    }
}
