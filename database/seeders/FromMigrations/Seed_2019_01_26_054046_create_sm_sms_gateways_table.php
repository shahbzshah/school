<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmSmsGateway;
use Illuminate\Support\Facades\Schema;

class Seed_2019_01_26_054046_create_sm_sms_gateways_table extends Seeder
{
    public function run(): void
    {
            
            
                    $gateway = new SmSmsGateway();
                    $gateway->gateway_name = 'Twilio';
                    $gateway->save();
            
                    $gateway = new SmSmsGateway();
                    $gateway->gateway_name = 'Msg91';
                    $gateway->save();
            
                    $gateway = new SmSmsGateway();
                    $gateway->gateway_name = 'TextLocal';
                    $gateway->textlocal_sender = 'TXTLCL';
                    $gateway->save();
            
                    $gateway = new SmSmsGateway();
                    $gateway->gateway_name = 'AfricaTalking';
                    $gateway->africatalking_username = 'sandbox';
                    $gateway->save();
            
                    $gateway = new SmSmsGateway();
                    $gateway->gateway_name = 'Mobile SMS';
                    $gateway->save();
    }
}
