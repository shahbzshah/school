<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2014_12_01_000017_create_sm_payment_gateway_settings_table extends Seeder
{
    public function run(): void
    {
            
            
                    DB::table('sm_payment_gateway_settings')->insert([
                        [
                            'gateway_name' => 'PayPal',
                            'gateway_username' => 'demo@paypal.com',
                            'gateway_password' => '12334589',
                            'gateway_client_id' => 'AaCPtpoUHZEXCa3v006nbYhYfD0HIX-dlgYWlsb0fdoFqpVToATuUbT43VuUE6pAxgvSbPTspKBqAF0x',
                            'gateway_secret_key' => 'EJ6q4h8w0OanYO1WKtNbo9o8suDg6PKUkHNKv-T6F4APDiq2e19OZf7DfpL5uOlEzJ_AMgeE0L2PtTEj',
                            'created_at' => date('Y-m-d h:i:s'),
            
                        ],
                    ]);
            
                    DB::table('sm_payment_gateway_settings')->insert([
                        [
                            'gateway_name' => 'Stripe',
                            'gateway_username' => 'demo@strip.com',
                            'gateway_password' => '12334589',
                            'gateway_client_id' => '',
                            'gateway_secret_key' => 'AVZdghanegaOjiL6DPXd0XwjMGEQ2aXc58z1-isWmBFnw1h2j',
                            'gateway_secret_word' => 'AVZdghanegaOjiL6DPXd0XwjMGEQ2aXc58z1',
                            'created_at' => date('Y-m-d h:i:s'),
            
                        ],
            
                    ]);
            
                    DB::table('sm_payment_gateway_settings')->insert([
                        [
                            'gateway_name' => 'Paystack',
                            'gateway_username' => 'demo@gmail.com',
                            'gateway_password' => '12334589',
                            'gateway_client_id' => '',
                            'gateway_secret_key' => '',
                            'gateway_publisher_key' => '',
                            'created_at' => date('Y-m-d h:i:s'),
            
                        ],
                    ]);
            
                    DB::table('sm_payment_gateway_settings')->insert([
                        [
                            'gateway_name' => 'Bank',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
            
                    ]);
            
                    DB::table('sm_payment_gateway_settings')->insert([
                        [
                            'gateway_name' => 'Cheque',
                            'created_at' => date('Y-m-d h:i:s'),
                        ],
            
                    ]);
    }
}
