<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmChartOfAccount;
use Illuminate\Support\Facades\Schema;

class Seed_2014_12_01_000015_create_sm_chart_of_accounts_table extends Seeder
{
    public function run(): void
    {
        if (SmChartOfAccount::whereKey(1)->exists()) {
            return;
        }

        $smChartOfAccount = new SmChartOfAccount();
        $smChartOfAccount->id = 1;
        $smChartOfAccount->head = 'Fees Collection';
        $smChartOfAccount->type = 'I';
        $smChartOfAccount->save();
    }
}
