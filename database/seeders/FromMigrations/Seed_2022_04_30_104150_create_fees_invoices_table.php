<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\FeesInvoice;
use App\Models\SmSchool;
use Illuminate\Support\Facades\Schema;

class Seed_2022_04_30_104150_create_fees_invoices_table extends Seeder
{
    public function run(): void
    {
            
            
                    $schools = SmSchool::all();
                    foreach ($schools as $school) {
                        $store = new FeesInvoice();
                        $store->prefix = 'Megah School';
                        $store->start_form = 101 + $school->id;
                        $store->school_id = $school->id;
                        $store->save();
                    }
    }
}
