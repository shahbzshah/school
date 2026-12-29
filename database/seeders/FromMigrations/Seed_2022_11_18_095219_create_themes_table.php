<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use App\Models\SmSchool;
use App\Models\Theme;
use Illuminate\Support\Facades\Schema;

class Seed_2022_11_18_095219_create_themes_table extends Seeder
{
    public function run(): void
    {
            
            
                    $schools = SmSchool::all();
                    $default_themes = ['Default'];
                    foreach ($schools as $school) {
                        foreach ($default_themes as $key => $item) {
                            $theme = Theme::updateOrCreate([
                                'title' => $item,
                                'school_id' => $school->id,
                            ]);
                            $theme->path_main_style = 'style.css';
                            $theme->path_infix_style = 'infix.css';
                            $theme->is_default = $key === 0 ? 1 : 0;
                            $theme->color_mode = 'gradient';
                            $theme->background_type = 'color';
                            // $theme->background_image = 'public/backEnd/img/body-bg.jpg';
                            $theme->background_color = '#FAFAFA';
                            $theme->is_system = true;
                            $theme->created_by = 1;
                            $theme->school_id = $school->id;
                            $theme->save();
                        }
            
                    }
    }
}
