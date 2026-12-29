<?php

namespace Database\Seeders\FromMigrations;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Seed_2023_09_28_054606_create_sm_photo_galleries_table extends Seeder
{
    public function run(): void
    {
            
            
                    DB::table('sm_photo_galleries')->insert([
                        [
                            'parent_id' => null,
                            'name' => 'Pre-Primary',
                            'description' => 'Fusce semper, nibh eu sollicitudin imperdiet, dolo',
                            'feature_image' => 'public/uploads/theme/edulia/photo_gallery/gallery-1.jpg',
                            'gallery_image' => null,
                        ],
                        [
                            'parent_id' => null,
                            'name' => 'Kindergarden',
                            'description' => 'Fusce semper, nibh eu sollicitudin imperdiet, dolo',
                            'feature_image' => 'public/uploads/theme/edulia/photo_gallery/gallery-1.jpg',
                            'gallery_image' => null,
                        ],
                        [
                            'parent_id' => null,
                            'name' => 'Celebration',
                            'description' => 'Fusce semper, nibh eu sollicitudin imperdiet, dolo',
                            'feature_image' => 'public/uploads/theme/edulia/photo_gallery/gallery-1.jpg',
                            'gallery_image' => null,
                        ],
                        [
                            'parent_id' => null,
                            'name' => 'Recreation Centre',
                            'description' => 'Fusce semper, nibh eu sollicitudin imperdiet, dolo',
                            'feature_image' => 'public/uploads/theme/edulia/photo_gallery/gallery-1.jpg',
                            'gallery_image' => null,
                        ],
                        [
                            'parent_id' => null,
                            'name' => 'Facilities',
                            'description' => 'Fusce semper, nibh eu sollicitudin imperdiet, dolo',
                            'feature_image' => 'public/uploads/theme/edulia/photo_gallery/gallery-1.jpg',
                            'gallery_image' => null,
                        ],
                        [
                            'parent_id' => null,
                            'name' => 'Activities',
                            'description' => 'Fusce semper, nibh eu sollicitudin imperdiet, dolo',
                            'feature_image' => 'public/uploads/theme/edulia/photo_gallery/gallery-1.jpg',
                            'gallery_image' => null,
                        ],
                    ]);
    }
}
