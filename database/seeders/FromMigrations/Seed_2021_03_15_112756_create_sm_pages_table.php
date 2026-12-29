<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmPage;
use Illuminate\Support\Facades\Schema;

class Seed_2021_03_15_112756_create_sm_pages_table extends Seeder
{
    public function run(): void
    {
            
            
                    $store = new SmPage();
                    $store->id = 1;
                    $store->title = 'Home';
                    $store->slug = '/';
                    $store->active_status = 1;
                    $store->is_dynamic = 0;
                    $store->save();
            
                    $store = new SmPage();
                    $store->id = 2;
                    $store->title = 'About';
                    $store->slug = '/about';
                    $store->active_status = 1;
                    $store->is_dynamic = 0;
                    $store->save();
            
                    $store = new SmPage();
                    $store->id = 3;
                    $store->title = 'Course';
                    $store->slug = '/course';
                    $store->active_status = 1;
                    $store->is_dynamic = 0;
                    $store->save();
            
                    $store = new SmPage();
                    $store->id = 4;
                    $store->title = 'News';
                    $store->slug = '/news-page';
                    $store->active_status = 1;
                    $store->is_dynamic = 0;
                    $store->save();
            
                    $store = new SmPage();
                    $store->id = 5;
                    $store->title = 'Contact';
                    $store->slug = '/contact';
                    $store->active_status = 1;
                    $store->is_dynamic = 0;
                    $store->save();
            
                    $store = new SmPage();
                    $store->id = 6;
                    $store->title = 'Login';
                    $store->slug = '/login';
                    $store->active_status = 1;
                    $store->is_dynamic = 0;
                    $store->save();
            
                    $store = new SmPage();
                    $store->id = 7;
                    $store->title = 'Result';
                    $store->slug = '/exam-result';
                    $store->active_status = 1;
                    $store->is_dynamic = 0;
                    $store->save();
            
                    $store = new SmPage();
                    $store->id = 8;
                    $store->title = 'Routine';
                    $store->slug = '/class-exam-routine';
                    $store->active_status = 1;
                    $store->is_dynamic = 0;
                    $store->save();
    }
}
