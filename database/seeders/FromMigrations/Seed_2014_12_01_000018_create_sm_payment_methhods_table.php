<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2014_12_01_000018_create_sm_payment_methhods_table extends Seeder
{
    public function run(): void
    {
            
            
                    DB::table('sm_payment_methhods')->insert([
                        [
                            'method' => 'Cash',
                            'type' => 'System',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'method' => 'Cheque',
                            'type' => 'System',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'method' => 'Bank',
                            'type' => 'System',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'method' => 'PayPal',
                            'type' => 'System',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
            
                        [
                            'method' => 'Stripe',
                            'type' => 'System',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                        [
                            'method' => 'Paystack',
                            'type' => 'System',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
                    ]);
    }
}
