<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmLanguage;
use Illuminate\Support\Facades\Schema;

class Seed_2014_12_01_000067_create_sm_languages_table extends Seeder
{
    public function run(): void
    {
            
            
                    $store = new SmLanguage();
                    $store->language_name = 'English';
                    $store->native = 'English';
                    $store->language_universal = 'en';
                    $store->lang_id = 19;
                    $store->active_status = 1;
                    $store->created_at = date('Y-m-d h:i:s');
                    $store->save();
            
                    $store = new SmLanguage();
                    $store->language_name = 'Bengali';
                    $store->native = 'বাংলা';
                    $store->language_universal = 'bn';
                    $store->lang_id = 9;
                    $store->created_at = date('Y-m-d h:i:s');
                    $store->save();
            
                    $store = new SmLanguage();
                    $store->language_name = 'Spanish';
                    $store->native = 'Español';
                    $store->language_universal = 'es';
                    $store->lang_id = 20;
                    $store->created_at = date('Y-m-d h:i:s');
                    $store->save();
            
                    $store->save();
                    $store = new SmLanguage();
                    $store->language_name = 'French';
                    $store->native = 'Français';
                    $store->language_universal = 'fr';
                    $store->lang_id = 28;
                    $store->created_at = date('Y-m-d h:i:s');
                    $store->save();
            
                    $store->save();
                    $store = new SmLanguage();
                    $store->language_name = 'Arabic';
                    $store->native = 'العربية';
                    $store->language_universal = 'ar';
                    $store->lang_id = 3;
                    $store->created_at = date('Y-m-d h:i:s');
                    $store->save();
    }
}
