<?php

namespace Database\Seeders;

use App\Services\Cbc\CbcService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CbcStructureSeeder extends Seeder
{
    public function run(): void
    {
        $service = app(CbcService::class);

        foreach (DB::table('sm_schools')->orderBy('id')->pluck('id') as $schoolId) {
            $service->seedStructure((int) $schoolId);
        }
    }
}
