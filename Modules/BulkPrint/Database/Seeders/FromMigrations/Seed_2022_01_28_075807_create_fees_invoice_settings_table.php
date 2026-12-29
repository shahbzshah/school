<?php

namespace Modules\BulkPrint\Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Modules\BulkPrint\Entities\FeesInvoiceSetting;

class Seed_2022_01_28_075807_create_fees_invoice_settings_table extends Seeder
{
    public function run(): void
    {
            
            
                    try {
                        $feesInvoiceSetting = new FeesInvoiceSetting();
                        $feesInvoiceSetting->per_th = 2;
                        $feesInvoiceSetting->invoice_type = 'invoice';
                        $feesInvoiceSetting->save();
                    } catch (Throwable $throwable) {
                        Log::info($throwable);
                    }
    }
}
