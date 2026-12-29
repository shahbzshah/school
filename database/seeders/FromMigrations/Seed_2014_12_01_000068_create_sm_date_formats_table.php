<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmDateFormat;
use Illuminate\Support\Facades\Schema;

class Seed_2014_12_01_000068_create_sm_date_formats_table extends Seeder
{
    public function run(): void
    {
            
            
                    $data = [
            
                        ['jS M, Y', '17th May, 2019'],
            
                        ['Y-m-d', '2019-05-17'],
                        ['Y-d-m', '2019-17-05'],
                        ['d-m-Y', '17-05-2019'],
                        ['m-d-Y', '05-17-2019'],
            
                        ['Y/m/d', '2019/05/17'],
                        ['Y/d/m', '2019/17/05'],
                        ['d/m/Y', '17/05/2019'],
                        ['m/d/Y', '05/17/2019'],
            
                        ['l jS \of F Y', 'Monday 17th of May 2019'],
                        ['jS \of F Y', '17th of May 2019'],
                        ['g:ia \o\n l jS F Y', '12:00am on Monday 17th May 2019'],
                        ['F j, Y, g:i a', 'May 7, 2019, 6:20 pm'],
                        ['F j, Y', 'May 17, 2019'],
                        ['\i\t \i\s \t\h\e jS \d\a\y', 'it is the 17th day'],
                    ];
            
                    foreach ($data as $dateFormate) {
                        $store = new SmDateFormat();
                        $store->format = $dateFormate[0];
                        $store->normal_view = $dateFormate[1];
                        $store->created_at = date('Y-m-d h:i:s');
                        $store->save();
                    }
    }
}
