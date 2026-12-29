<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmAcademicYear;
use Illuminate\Support\Facades\Schema;

class Seed_2014_11_01_000021_create_sm_academic_years_table extends Seeder
{
    public function run(): void
    {
            
            
                    $year = date('Y');
                    $starting_date = $year.'-01-01';
                    $ending_date = $year.'-12-30';
                    $smAcademicYear = new SmAcademicYear();
                    $smAcademicYear->year = $year;
                    $smAcademicYear->title = 'Jan-Dec';
                    $smAcademicYear->starting_date = $starting_date;
                    $smAcademicYear->ending_date = $ending_date;
                    $smAcademicYear->created_at = $year.'-01-01';
                    $smAcademicYear->updated_at = $year.'-01-01';
                    $smAcademicYear->save();
    }
}
