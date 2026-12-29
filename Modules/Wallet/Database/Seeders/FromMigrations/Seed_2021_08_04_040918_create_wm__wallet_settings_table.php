<?php

namespace Modules\Wallet\Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmPaymentMethhod;
use Illuminate\Support\Facades\Schema;

class Seed_2021_08_04_040918_create_wm__wallet_settings_table extends Seeder
{
    public function run(): void
    {
        $schools = class_exists(\App\Models\SmSchool::class)
            ? \App\Models\SmSchool::withoutGlobalScopes()->get()
            : collect();

        foreach ($schools as $school) {
                    $payment_method = SmPaymentMethhod::where('method', 'Wallet')->where('school_id', $school->id)->first();
                    if (! $payment_method) {
                        $storePaymentMethod = new SmPaymentMethhod();
                        $storePaymentMethod->method = 'Wallet';
                        $storePaymentMethod->type = 'System';
                        $storePaymentMethod->active_status = 1;
                        $storePaymentMethod->created_by = 1;
                        $storePaymentMethod->updated_by = 1;
                        $storePaymentMethod->school_id = $school->id;
                        $storePaymentMethod->save();
                    }
                }

    }
}
