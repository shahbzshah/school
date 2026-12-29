<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmSession;
use Illuminate\Support\Facades\Schema;

class Seed_2014_12_01_000022_create_sm_sessions_table extends Seeder
{
    public function run(): void
    {
            
            
                    $smSession = new SmSession();
                    $smSession->session = '2020-2021';
                    $smSession->school_id = 1;
                    $smSession->created_by = 1;
                    $smSession->updated_by = 1;
                    $smSession->active_status = 1;
                    $smSession->created_at = date('Y-m-d h:i:s');
                    $smSession->save();
    }
}
